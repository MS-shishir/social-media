<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\MessageSeen;
use App\Events\UserTyping;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Jobs\SendMessageJob;
use App\Jobs\UpdateMessageStatusJob;
use App\Events\MessageDelivered;
use Illuminate\Support\Str;
use App\Events\GroupUpdated;

class ChatController extends Controller
{
    // List Conversations
    public function index()
    {
        $user = Auth::user();

        // Fetch conversations with unread count using a subquery for performance
        $conversations = Conversation::whereHas('users', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
            ->with(['lastMessage', 'users'])
            ->withCount(['messages as unread_count' => function ($query) use ($user) {
                $query->where('sender_id', '!=', $user->id)
                    ->whereRaw('created_at > (
                      SELECT last_seen_at 
                      FROM conversation_user 
                      WHERE conversation_id = messages.conversation_id 
                      AND user_id = ? 
                      LIMIT 1
                  )', [$user->id]);
            }])
            ->get();

        return response()->json($conversations);
    }

    // Get Messages
    public function show(Request $request, Conversation $conversation)
    {
        // Authorization check
        if (!$conversation->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = $conversation->messages()->with('sender');

        if ($request->has('after_id')) {
            $query->where('id', '>', $request->query('after_id'));
        }

        $messages = $query->orderBy('id', 'asc')->get();
        return response()->json($messages);
    }

    // Send Message
    public function store(Request $request)
    {
        try {
            // Manual Validator to capture errors
            $validator = \Validator::make($request->all(), [
                'conversation_id' => 'nullable|exists:conversations,id',
                'receiver_id' => 'nullable|required_without:conversation_id|exists:users,id',
                'content' => 'nullable|string',
                'files' => 'nullable|array',
                'files.*' => 'file',
                'attachment' => 'nullable|file',
                'file' => 'nullable|file',
                'uuid' => 'nullable|string',     // Single UUID
                'uuids' => 'nullable|array',     // Multiple UUIDs
                'type' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $sender = Auth::user();
            $conversationId = $request->conversation_id;

            // Get or Create Conversation
            if (!$conversationId) {
                $receiverId = (int) $request->receiver_id;
                $conversation = Conversation::where('type', 'private')
                    ->whereHas('users', function ($q) use ($sender) {
                        $q->where('user_id', $sender->id);
                    })
                    ->whereHas('users', function ($q) use ($receiverId) {
                        $q->where('user_id', $receiverId);
                    })
                    ->first();

                if (!$conversation) {
                    $conversation = Conversation::create(['type' => 'private']);
                    $conversation->users()->attach([$sender->id, $receiverId]);
                }
                $conversationId = $conversation->id;
            } else {
                $conversation = Conversation::find($conversationId);
                if ($conversation && $conversation->type === 'group' && $conversation->is_locked) {
                    $membership = $conversation->users()->where('user_id', $sender->id)->first();
                    if (!$membership || !$membership->pivot->is_admin) {
                        return response()->json(['message' => 'Only admins can send messages in this group'], 403);
                    }
                }
            }

            // Collect all files (single or multiple)
            $allFiles = [];
            if ($request->hasFile('files')) {
                $allFiles = $request->file('files');
            } elseif ($request->hasFile('file')) {
                $allFiles[] = $request->file('file');
            } elseif ($request->hasFile('attachment')) {
                $allFiles[] = $request->file('attachment');
            }

            $messages = [];

            // If no files, just create standard text message
            if (empty($allFiles)) {
                $messageData = [
                    'conversation_id' => $conversationId,
                    'sender_id' => $sender->id,
                    'content' => $request->input('content'),
                    'type' => 'text',
                    'uuid' => $request->input('uuid') ?? Str::uuid()->toString(),
                    'status' => 'sent',
                    'created_at' => now()->toDateTimeString(),
                ];
                $message = Message::create($messageData);
                $message->load('sender');
                broadcast(new MessageSent($message))->toOthers();
                return response()->json($message);
            }

            // Handle content with the FIRST file, or as separate message if preferred.
            $content = $request->input('content');
            $baseUuid = $request->input('uuid');
            $uuids = $request->input('uuids') ?? []; // Array of UUIDs from frontend

            foreach ($allFiles as $index => $file) {
                $path = $file->store('chat_attachments', 'public');

                // Auto-detect type
                $type = 'file';
                $mime = $file->getMimeType();
                if (str_starts_with($mime, 'image/')) $type = 'image';
                else if (str_starts_with($mime, 'audio/')) $type = 'audio';
                else if (str_starts_with($mime, 'video/')) $type = 'video';

                // Determine UUID: Try uuids array first, then baseUuid (for first), then generate
                if (isset($uuids[$index])) {
                    $uuid = $uuids[$index];
                } elseif ($index === 0 && $baseUuid) {
                    $uuid = $baseUuid;
                } else {
                    $uuid = Str::uuid()->toString();
                }

                $messageData = [
                    'conversation_id' => $conversationId,
                    'sender_id' => $sender->id,
                    'content' => ($index === 0) ? $content : null, // Only put caption on first image
                    'type' => $type,
                    'attachment' => $path,
                    'uuid' => $uuid,
                    'status' => 'sent',
                    'created_at' => now()->toDateTimeString(),
                ];

                $message = Message::create($messageData);
                $message->load('sender');
                $messages[] = $message;

                broadcast(new MessageSent($message))->toOthers();
            }

            // Return the first message as the primary response
            return response()->json($messages[0]);
        } catch (\Exception $e) {
            \Log::error('Chat Upload Error: ' . $e->getMessage());
            return response()->json(['message' => 'Server Error: ' . $e->getMessage()], 500);
        }
    }

    // Mark message as delivered
    public function markAsDelivered(Request $request, $uuid)
    {
        UpdateMessageStatusJob::dispatch($uuid, 'delivered');

        // Broadcast delivery confirmation immediately using request data
        // This avoids waiting for SendMessageJob to finish persisting to DB
        $conversationId = $request->input('conversation_id');
        if ($conversationId) {
            broadcast(new MessageDelivered([
                'uuid' => $uuid,
                'status' => 'delivered',
                'conversation_id' => $conversationId
            ]))->toOthers();
        }

        return response()->json(['success' => true]);
    }

    // Mark conversation as seen
    public function markAsSeen(Conversation $conversation)
    {
        $user = Auth::user();
        $conversation->markAsRead($user->id);

        // Update unread messages status to 'seen' for this user
        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->where('status', '!=', 'seen')
            ->update(['status' => 'seen', 'read_at' => now()]);

        // Optional: Broadcast "seen" event back to sender
        broadcast(new MessageSeen($conversation, $user))->toOthers();

        return response()->json(['success' => true]);
    }

    // Typing Indicator
    public function typing(Request $request, Conversation $conversation)
    {
        $request->validate(['is_typing' => 'required|boolean']);
        $user = Auth::user();

        // Store typing state in Redis with TTL (3 seconds)
        // Note: Using cache or events
        $cacheKey = "user_typing:{$conversation->id}:{$user->id}";

        // Broadcast typing event for realtime UI
        broadcast(new UserTyping($conversation, $user, $request->is_typing))->toOthers();

        return response()->json(['success' => true]);
    }

    // Create Group Conversation
    public function storeGroup(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'users' => 'required|array|min:2',
            'users.*' => 'exists:users,id',
            'avatar' => 'nullable|image|max:2048',
        ]);

        $admin = Auth::user();

        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('group_avatars', 'public');
        }

        $conversation = Conversation::create([
            'type' => 'group',
            'name' => $request->name,
            'avatar' => $avatarPath,
        ]);

        // Attach Admin
        $conversation->users()->attach($admin->id, ['is_admin' => true]);

        // Attach Members
        $conversation->users()->attach($request->users, ['is_admin' => false]);

        // Return complete conversation structure
        $conversation->load(['users', 'lastMessage']);
        $conversation->unread_count = 0; // New group has 0 unread

        return response()->json($conversation);
    }

    // Add Members to Group
    public function addMembers(Request $request, Conversation $conversation)
    {
        $request->validate([
            'users' => 'required|array',
            'users.*' => 'exists:users,id',
        ]);

        if ($conversation->type !== 'group') {
            return response()->json(['message' => 'Not a group chat'], 400);
        }

        // Check if auth user is admin
        $membership = $conversation->users()->where('user_id', Auth::id())->first();
        if (!$membership || !$membership->pivot->is_admin) {
            return response()->json(['message' => 'Only admins can add members'], 403);
        }

        // Attach new users (ignore duplicates)
        $conversation->users()->syncWithoutDetaching($request->users);

        // Broadcast update
        broadcast(new GroupUpdated($conversation))->toOthers();

        return response()->json($conversation->load('users'));
    }

    // Remove Member from Group
    public function removeMember(Request $request, Conversation $conversation)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        if ($conversation->type !== 'group') {
            return response()->json(['message' => 'Not a group chat'], 400);
        }

        // Check if auth user is admin
        $membership = $conversation->users()->where('user_id', Auth::id())->first();
        if (!$membership || !$membership->pivot->is_admin) {
            return response()->json(['message' => 'Only admins can remove members'], 403);
        }

        $conversation->users()->detach($request->user_id);

        // Broadcast update
        broadcast(new GroupUpdated($conversation))->toOthers();

        return response()->json(['success' => true]);
    }

    // Update Group Info (Name, Avatar)
    public function updateGroup(Request $request, Conversation $conversation)
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
            'avatar' => 'nullable|image|max:2048',
            'is_locked' => 'nullable|boolean'
        ]);

        if ($conversation->type !== 'group') {
            return response()->json(['message' => 'Not a group chat'], 400);
        }

        // Admin check
        $membership = $conversation->users()->where('user_id', Auth::id())->first();
        if (!$membership || !$membership->pivot->is_admin) {
            return response()->json(['message' => 'Only admins can update group settings'], 403);
        }

        if ($request->has('name')) {
            $conversation->name = $request->name;
        }

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('group_avatars', 'public');
            $conversation->avatar = $path;
        }

        if ($request->has('is_locked')) {
            $conversation->is_locked = $request->is_locked;
        }

        $conversation->save();

        // Broadcast update
        broadcast(new GroupUpdated($conversation))->toOthers();

        return response()->json($conversation);
    }

    // Leave Group
    public function leaveGroup(Conversation $conversation)
    {
        if ($conversation->type !== 'group') {
            return response()->json(['message' => 'Not a group chat'], 400);
        }

        $user = Auth::user();
        $conversation->users()->detach($user->id);

        if ($conversation->users()->count() === 0) {
            $conversation->delete();
        } else {
            broadcast(new GroupUpdated($conversation))->toOthers();
        }

        return response()->json(['success' => true]);
    }

    // Role Management
    public function promoteMember(Request $request, Conversation $conversation)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        if ($conversation->type !== 'group') return response()->json(['message' => 'Not a group'], 400);

        // Check if auth user is admin
        $membership = $conversation->users()->where('user_id', Auth::id())->first();
        if (!$membership || !$membership->pivot->is_admin) {
            return response()->json(['message' => 'Only admins can promote users'], 403);
        }

        $conversation->users()->updateExistingPivot($request->user_id, ['is_admin' => true]);

        broadcast(new GroupUpdated($conversation))->toOthers();

        return response()->json(['success' => true]);
    }

    public function demoteMember(Request $request, Conversation $conversation)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        if ($conversation->type !== 'group') return response()->json(['message' => 'Not a group'], 400);

        // Check if auth user is admin
        $membership = $conversation->users()->where('user_id', Auth::id())->first();
        if (!$membership || !$membership->pivot->is_admin) {
            return response()->json(['message' => 'Only admins can demote users'], 403);
        }

        // Prevent demoting yourself if you are the only admin (optional safety, skipping for now)

        $conversation->users()->updateExistingPivot($request->user_id, ['is_admin' => false]);

        broadcast(new GroupUpdated($conversation))->toOthers();

        return response()->json(['success' => true]);
    }

    // Toggle Mute Conversation
    public function toggleMute(Conversation $conversation)
    {
        $user = Auth::user();
        $membership = $conversation->users()->where('user_id', $user->id)->first();

        if (!$membership) {
            return response()->json(['message' => 'Not a member of this conversation'], 403);
        }

        $newStatus = !$membership->pivot->is_muted;
        $conversation->users()->updateExistingPivot($user->id, ['is_muted' => $newStatus]);

        return response()->json(['is_muted' => $newStatus]);
    }

    // Get Shared Media
    public function getSharedMedia(Conversation $conversation)
    {
        // Authorization check
        if (!$conversation->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $media = $conversation->messages()
            ->whereIn('type', ['image', 'video'])
            ->orderByDesc('id')
            ->get();

        return response()->json($media);
    }
}
