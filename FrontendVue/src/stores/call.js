import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'
import { useAuthStore } from './auth'

export const useCallStore = defineStore('call', () => {
  const authStore = useAuthStore()
  
  // Call State
  const isCalling = ref(false)
  const isIncoming = ref(false)
  const isOngoing = ref(false)
  const callType = ref('video') // 'audio' or 'video'
  const activeConversationId = ref(null)
  const remoteUser = ref(null)
  
  // WebRTC
  const peerConnection = ref(null)
  const localStream = ref(null)
  const remoteStream = ref(null)
  
  // Configuration
  const rtcConfig = {
    iceServers: [
      { urls: 'stun:stun.l.google.com:19302' },
      { urls: 'stun:stun1.l.google.com:19302' },
      { urls: 'stun:stun2.l.google.com:19302' },
    ]
  }

  // Actions
  const init = () => {
    if (!window.Echo || !authStore.user) return

    const channel = window.Echo.private(`user.${authStore.user.id}`)
    
    channel.listen('CallRequested', (data) => {
      receiveCall(data)
    })

    channel.listen('CallResponse', (data) => {
      if (data.status === 'accepted') {
        initPeerConnection(data.receiver.id)
      } else {
        endCall()
      }
    })

    channel.listen('CallSignal', (data) => {
      handleSignal(data.data)
    })
  }

  const startCall = async (user, conversationId, type = 'video') => {
    remoteUser.value = user
    activeConversationId.value = conversationId
    callType.value = type
    isCalling.value = true
    
    try {
      // Get local stream
      localStream.value = await navigator.mediaDevices.getUserMedia({
        video: type === 'video',
        audio: true
      })
      
      // Request call to backend
      await api.post('/chat/call/request', {
        receiver_id: user?.id || null,
        conversation_id: conversationId,
        type: type
      })
      
      if (user) {
        initPeerConnection(user.id)
      }
    } catch (error) {
      console.error('Failed to start call:', error)
      endCall()
    }
  }

  const receiveCall = (data) => {
    remoteUser.value = data.caller
    activeConversationId.value = data.conversationId
    callType.value = data.type
    isIncoming.value = true
  }

  const acceptCall = async () => {
    isIncoming.value = false
    isOngoing.value = true
    
    try {
      localStream.value = await navigator.mediaDevices.getUserMedia({
        video: callType.value === 'video',
        audio: true
      })
      
      await api.post('/chat/call/respond', {
        caller_id: remoteUser.value.id,
        status: 'accepted',
        conversation_id: activeConversationId.value
      })
      
      initPeerConnection(remoteUser.value.id)
    } catch (error) {
      console.error('Failed to accept call:', error)
      endCall()
    }
  }

  const declineCall = async () => {
    await api.post('/chat/call/respond', {
      caller_id: remoteUser.value.id,
      status: 'declined',
      conversation_id: activeConversationId.value
    })
    endCall()
  }

  const initPeerConnection = (targetUserId) => {
    peerConnection.value = new RTCPeerConnection(rtcConfig)
    
    // Add local tracks
    localStream.value.getTracks().forEach(track => {
      peerConnection.value.addTrack(track, localStream.value)
    })
    
    // Handle remote track
    peerConnection.value.ontrack = (event) => {
      remoteStream.value = event.streams[0]
    }
    
    // Handle ICE candidates
    peerConnection.value.onicecandidate = (event) => {
      if (event.candidate) {
        sendSignal(targetUserId, { candidate: event.candidate })
      }
    }
    
    // If we are the caller, create offer
    if (isCalling.value) {
      createOffer(targetUserId)
    }
  }

  const createOffer = async (targetUserId) => {
    const offer = await peerConnection.value.createOffer()
    await peerConnection.value.setLocalDescription(offer)
    sendSignal(targetUserId, { offer: offer })
  }

  const sendSignal = (toId, data) => {
    api.post('/chat/call/signal', {
      to_id: toId,
      data: data
    })
  }

  const handleSignal = async (data) => {
    if (!peerConnection.value) return

    if (data.offer) {
      await peerConnection.value.setRemoteDescription(new RTCSessionDescription(data.offer))
      const answer = await peerConnection.value.createAnswer()
      await peerConnection.value.setLocalDescription(answer)
      sendSignal(remoteUser.value.id, { answer: answer })
      isOngoing.value = true
    } else if (data.answer) {
      await peerConnection.value.setRemoteDescription(new RTCSessionDescription(data.answer))
      isOngoing.value = true
      isCalling.value = false
    } else if (data.candidate) {
      try {
        await peerConnection.value.addIceCandidate(new RTCIceCandidate(data.candidate))
      } catch (e) {
        console.error('Error adding ice candidate', e)
      }
    }
  }

  const endCall = () => {
    if (localStream.value) {
      localStream.value.getTracks().forEach(track => track.stop())
    }
    if (peerConnection.value) {
      peerConnection.value.close()
    }
    
    isCalling.value = false
    isIncoming.value = false
    isOngoing.value = false
    remoteUser.value = null
    localStream.value = null
    remoteStream.value = null
    peerConnection.value = null
  }

  return {
    isCalling,
    isIncoming,
    isOngoing,
    callType,
    remoteUser,
    localStream,
    remoteStream,
    init,
    startCall,
    receiveCall,
    acceptCall,
    declineCall,
    endCall,
    handleSignal
  }
})
