import { defineStore } from "pinia";
import { ref, computed } from "vue";
import api from "../services/api";
import { useAuthStore } from "./auth";
import { formatUserAssets } from "../utils/assets";

export const useChatStore = defineStore("chat", () => {
  const authStore = useAuthStore();
  const conversations = ref([]);
  const friends = ref([]);
  const activeConversation = ref(null);
  const messages = ref([]);
  const typingUsers = ref({});
  const loading = ref(false);
  const friendsLoading = ref(false);
  const messagesLoading = ref(false);
  const isFloatingOpen = ref(false);

  const totalUnreadCount = computed(() => {
    return conversations.value.reduce(
      (acc, conv) => acc + (conv.unread_count || 0),
      0
    );
  });

  const init = async () => {
    if (authStore.isAuthenticated) {
      await Promise.all([fetchConversations(), fetchFriends()]);
      
      // Subscribe to all conversations for real-time sidebar/preview updates
      conversations.value.forEach(conv => subscribeToChat(conv.id));
    }
  };

  const logout = () => {
    conversations.value = [];
    activeConversation.value = null;
    messages.value = [];
  };

  const fetchFriends = async () => {
    friendsLoading.value = true;
    try {
      const response = await api.get("/friends");
      friends.value = response.data.map(f => formatUserAssets(f));
    } catch (err) {
      console.error("Failed to fetch friends:", err);
    } finally {
      friendsLoading.value = false;
    }
  };

  const fetchConversations = async () => {
    loading.value = true;
    try {
      const response = await api.get("/chat/conversations");
      conversations.value = response.data.map(conv => ({
        ...conv,
        users: conv.users.map(u => formatUserAssets(u))
      }));
    } catch (err) {
      console.error("Failed to fetch conversations:", err);
    } finally {
      loading.value = false;
    }
  };

  const findConversationByUserId = (userId) => {
    return conversations.value.find(
      (conv) =>
        conv.type === "private" && conv.users.some((u) => u.id === userId)
    );
  };

  const fetchMessages = async (conversationId) => {
    messagesLoading.value = true;
    try {
      const response = await api.get(`/chat/${conversationId}/messages`);
      messages.value = response.data.map(m => ({
        ...m,
        sender: formatUserAssets(m.sender)
      }));

      // Update unread count locally
      const conv = conversations.value.find((c) => c.id === conversationId);
      if (conv) conv.unread_count = 0;

      // Mark as seen on backend
      api.post(`/chat/${conversationId}/seen`);
    } catch (err) {
      console.error("Failed to fetch messages:", err);
    } finally {
      messagesLoading.value = false;
    }
  };

  const sendMessage = async (data) => {
    const uuid = data instanceof FormData ? data.get('uuid') : (data.uuid || crypto.randomUUID());
    
    // Create temp message for optimistic UI
    let tempMessage = {
      uuid,
      id: null,
      sender_id: authStore.user.id,
      status: 'sending',
      created_at: new Date().toISOString()
    };

    if (data instanceof FormData) {
      tempMessage.content = data.get('content') || '';
      tempMessage.type = data.get('type') || 'text';
      
      const file = data.get('file');
      if (file && file instanceof File) {
         tempMessage.attachment = URL.createObjectURL(file);
      } else {
         tempMessage.attachment = null;
      }
    } else {
      tempMessage = { ...tempMessage, ...data };
    }
    
    // Optimistic push
    messages.value.push(tempMessage);
    
    try {
      const sendData = data instanceof FormData ? data : { ...data, uuid };
      
      const config = {};
      if (data instanceof FormData) {
          // Setting Content-Type to undefined forces the browser to set it with the correct boundary
          config.headers = { 'Content-Type': undefined };
      }

      const response = await api.post("/chat/message", sendData, config);
      const newMessage = response.data;

      // Replace temp message with real one
      const index = messages.value.findIndex(m => m.uuid === uuid);
      if (index !== -1) {
        messages.value[index] = newMessage;
      }

      // If this was a new conversation, update activeConversation and subscribe
      if (activeConversation.value && !activeConversation.value.id) {
        activeConversation.value.id = newMessage.conversation_id;
        subscribeToChat(newMessage.conversation_id);
      }

      // Update last message in conversation list
      const conv = conversations.value.find(
        (c) => c.id === newMessage.conversation_id
      );
      if (conv) {
        conv.last_message = newMessage;
      }

      return newMessage;
    } catch (err) {
      // Mark as failed
      const index = messages.value.findIndex(m => m.uuid === uuid);
      if (index !== -1) {
        messages.value[index].status = 'failed';
      }
      console.error("Failed to send message:", err);
      throw err;
    }
  };

  const setTyping = async (conversationId, isTyping) => {
    try {
      await api.post(`/chat/${conversationId}/typing`, { is_typing: isTyping });
    } catch (err) {
      console.error("Failed to send typing indicator:", err);
    }
  };

  const handleIncomingMessage = (payload) => {
    const newMessage = payload.message;
    // Format sender assets
    if (newMessage.sender) {
      newMessage.sender = formatUserAssets(newMessage.sender);
    }

    // Ping delivered endpoint if it's someone else's message
    if (newMessage.sender_id !== authStore.user.id) {
      api.post(`/chat/message/${newMessage.uuid}/delivered`, {
        conversation_id: newMessage.conversation_id
      });
    }

    // Check if message already exists (UUID check)
    const exists = messages.value.find(
      (m) => m.uuid && m.uuid === newMessage.uuid
    );
    if (exists) return;

    // Always update last message in conversation list for real-time preview
    const conv = conversations.value.find(
      (c) => c.id === newMessage.conversation_id
    );
    if (conv) {
      conv.last_message = newMessage;
    }

    // If it's for the active conversation, add it to messages
    if (
      activeConversation.value &&
      activeConversation.value.id === newMessage.conversation_id
    ) {
      // Mark as seen immediately if chat is open
      newMessage.status = 'seen';
      messages.value.push(newMessage);
      api.post(`/chat/${newMessage.conversation_id}/seen`);
    } else {
      // Increment unread count in conversation list if chat is not open
      if (conv) {
        conv.unread_count = (conv.unread_count || 0) + 1;
      } else {
        // Fetch conversations again if it's a new conversation
        fetchConversations();
      }
    }
  };

  const handleMessageSeen = (payload) => {
    if (
      activeConversation.value &&
      activeConversation.value.id === payload.conversation_id
    ) {
      messages.value.forEach((m) => {
        if (m.sender_id === authStore.user.id && m.status !== "seen") {
          m.status = "seen";
        }
      });
    }
  };

  const handleMessageDelivered = (payload) => {
    const msg = messages.value.find(m => m.uuid === payload.uuid);
    if (msg && msg.status === 'sent') {
      msg.status = 'delivered';
    }
  };

  const handleTyping = (payload) => {
    if (!typingUsers.value[payload.conversation_id]) {
      typingUsers.value[payload.conversation_id] = [];
    }

    if (payload.is_typing) {
      if (!typingUsers.value[payload.conversation_id].includes(payload.user_id)) {
        typingUsers.value[payload.conversation_id].push(payload.user_id);
      }
    } else {
      typingUsers.value[payload.conversation_id] = typingUsers.value[payload.conversation_id].filter(id => id !== payload.user_id);
    }
  };

  // No polling logic required when using Pusher

  // Real-time listeners
  const subscribeToChat = (conversationId) => {
    if (typeof window !== 'undefined' && window.Echo) {
        window.Echo.private(`chat.${conversationId}`)
          .listen(".MessageSent", (payload) => handleIncomingMessage(payload))
          .listen(".MessageSeen", (payload) => handleMessageSeen(payload))
          .listen(".MessageDelivered", (payload) => handleMessageDelivered(payload))
          .listen(".UserTyping", (payload) => handleTyping(payload));
    }
  };

  const unsubscribeFromChat = (conversationId) => {
    if (typeof window !== 'undefined' && window.Echo) {
       window.Echo.leave(`chat.${conversationId}`);
    }
  };

  const formatTime = (timestamp) => {
    if (!timestamp) return "";
    const date = new Date(timestamp);
    const now = new Date();
    const diff = now - date;
    const diffInMinutes = Math.floor(diff / 60000);

    if (diffInMinutes < 1) return "Just now";
    if (diffInMinutes < 60) return `${diffInMinutes}m`;

    const diffInHours = Math.floor(diffInMinutes / 60);
    if (diffInHours < 24) return `${diffInHours}h`;

    const diffInDays = Math.floor(diffInHours / 24);
    if (diffInDays < 7) return `${diffInDays}d`;

    return date.toLocaleDateString([], { month: "short", day: "numeric" });
  };

  const selectConversation = async (conv) => {
    activeConversation.value = conv;
    // Mark as read locally
    conv.unread_count = 0;
    
    await fetchMessages(conv.id);
    subscribeToChat(conv.id);
    
    // Also subscribe to presence for this conversation
    if (typeof window !== 'undefined' && window.Echo) {
       // logic handled in component or presence store, but good to ensure subscription
    }
  };

  const createGroup = async (formData) => {
    try {
      const response = await api.post("/chat/group", formData, {
        headers: { "Content-Type": "multipart/form-data" },
      });
      const newGroup = response.data;
      
      // Format users in the new group
      newGroup.users = newGroup.users.map(u => formatUserAssets(u));

      conversations.value.unshift(newGroup);
      await selectConversation(newGroup);
      return newGroup;
    } catch (err) {
      console.error("Failed to create group:", err);
      throw err;
    }
  };

  const toggleMute = async (conversationId) => {
    try {
      const response = await api.post(`/chat/${conversationId}/mute`);
      const isMuted = response.data.is_muted;
      
      const conv = conversations.value.find(c => c.id === conversationId);
      if (conv) {
        const membership = conv.users.find(u => u.id === authStore.user.id);
        if (membership) {
          if (!membership.pivot) membership.pivot = {};
          membership.pivot.is_muted = isMuted;
        }
      }
      return isMuted;
    } catch (err) {
      console.error("Failed to toggle mute:", err);
      throw err;
    }
  };

  return {
    conversations,
    friends,
    activeConversation,
    messages,
    typingUsers,
    loading,
    friendsLoading,
    messagesLoading,
    totalUnreadCount,
    init,
    fetchFriends,
    fetchConversations,
    fetchMessages,
    sendMessage,
    setTyping,
    findConversationByUserId,
    handleTyping,
    subscribeToChat,
    unsubscribeFromChat,
    formatTime,
    selectConversation,
    createGroup,
    isFloatingOpen
  };
});
