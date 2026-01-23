<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FriendshipController extends Controller
{
    // Send a friend request
    public function sendRequest(User $user)
    {
        $currentUser = Auth::user();

        if ($currentUser->id === $user->id) {
            return response()->json(['message' => 'You cannot send a friend request to yourself.'], 400);
        }

        // Check if a request already exists
        $existing = Friendship::where(function ($query) use ($currentUser, $user) {
            $query->where('sender_id', $currentUser->id)
                ->where('receiver_id', $user->id);
        })->orWhere(function ($query) use ($currentUser, $user) {
            $query->where('sender_id', $user->id)
                ->where('receiver_id', $currentUser->id);
        })->first();

        if ($existing) {
            if ($existing->status === 'accepted') {
                return response()->json(['message' => 'You are already friends.'], 400);
            }
            if ($existing->status === 'pending') {
                return response()->json(['message' => 'A friend request is already pending.'], 400);
            }
        }

        $friendship = Friendship::create([
            'sender_id' => $currentUser->id,
            'receiver_id' => $user->id,
            'status' => 'pending'
        ]);

        event(new \App\Events\FriendRequestSent($friendship));

        // Create Notification for the receiver
        $notification = \App\Models\Notification::create([
            'user_id' => $user->id, // The receiver gets the notification
            'type' => 'friend_request',
            'actor_ids' => [$currentUser->id],
            'content' => "<strong>{$currentUser->name}</strong> sent you a friend request.",
            'read_status' => false
        ]);

        // Broadcast the notification event
        broadcast(new \App\Events\NotificationEvent($notification));

        return response()->json(['message' => 'Friend request sent.']);
    }

    // Accept a friend request
    public function acceptRequest(User $user)
    {
        $currentUser = Auth::user();

        // Find the specific request where the *other* user is the sender and *current* user is receiver
        $friendship = Friendship::where('sender_id', $user->id)
            ->where('receiver_id', $currentUser->id)
            ->where('status', 'pending')
            ->first();

        if (!$friendship) {
            return response()->json(['message' => 'Friend request not found.'], 404);
        }

        $friendship->update(['status' => 'accepted']);

        event(new \App\Events\FriendRequestAccepted($friendship));

        // Create Notification for the sender (who sent the request)
        $notification = \App\Models\Notification::create([
            'user_id' => $user->id, // The original sender gets the "accepted" notification
            'type' => 'friend_request_accepted',
            'actor_ids' => [$currentUser->id],
            'content' => "<strong>{$currentUser->name}</strong> accepted your friend request.",
            'read_status' => false
        ]);

        // Broadcast the notification event
        broadcast(new \App\Events\NotificationEvent($notification));

        return response()->json(['message' => 'Friend request accepted.']);
    }

    // Reject API request
    public function rejectRequest(User $user)
    {
        $currentUser = Auth::user();

        $friendship = Friendship::where('sender_id', $user->id)
            ->where('receiver_id', $currentUser->id)
            ->where('status', 'pending')
            ->first();

        if ($friendship) {
            $friendship->delete();
        }

        return response()->json(['message' => 'Friend request rejected.']);
    }

    // Unfriend or Cancel Request
    public function destroy(User $user)
    {
        $currentUser = Auth::user();

        $friendship = Friendship::where(function ($query) use ($currentUser, $user) {
            $query->where('sender_id', $currentUser->id)
                ->where('receiver_id', $user->id);
        })->orWhere(function ($query) use ($currentUser, $user) {
            $query->where('sender_id', $user->id)
                ->where('receiver_id', $currentUser->id);
        })->first();

        if ($friendship) {
            $friendship->delete();
            return response()->json(['message' => 'Removed successfully.']);
        }

        return response()->json(['message' => 'Relationship not found.'], 404);
    }

    // Get list of friends with mutual count
    public function index()
    {
        $currentUser = Auth::user();
        $friendIds = $currentUser->getFriendIds();

        $friends = User::whereIn('id', $friendIds)->get()->map(function ($friend) use ($currentUser) {
            $friend->mutual_friends_count = $this->getMutualFriendsCount($currentUser, $friend);
            return $friend;
        });

        return response()->json($friends);
    }

    // Incoming friend requests
    public function requests()
    {
        $user = Auth::user();

        $requests = Friendship::where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->with('sender')
            ->get()
            ->map(function ($friendship) use ($user) {
                $sender = $friendship->sender;
                $sender->mutual_friends_count = $this->getMutualFriendsCount($user, $sender);
                $friendship->setRelation('sender', $sender);
                return $friendship;
            });

        return response()->json($requests);
    }

    // Sent friend requests
    public function sent()
    {
        $user = Auth::user();

        $sent = Friendship::where('sender_id', $user->id)
            ->where('status', 'pending')
            ->with('receiver')
            ->get();

        return response()->json($sent);
    }

    // Check status with a specific user
    public function checkStatus(User $user)
    {
        $currentUser = Auth::user();

        $friendship = Friendship::where(function ($query) use ($currentUser, $user) {
            $query->where('sender_id', $currentUser->id)
                ->where('receiver_id', $user->id);
        })->orWhere(function ($query) use ($currentUser, $user) {
            $query->where('sender_id', $user->id)
                ->where('receiver_id', $currentUser->id);
        })->first();

        if (!$friendship) {
            return response()->json(['status' => 'none']);
        }

        if ($friendship->status === 'accepted') {
            return response()->json(['status' => 'friends']);
        }

        if ($friendship->sender_id === $currentUser->id) {
            return response()->json(['status' => 'sent']);
        }

        return response()->json(['status' => 'received']);
    }

    private function getMutualFriendsCount($user1, $user2)
    {
        $friends1 = $user1->getFriendIds();
        $friends2 = $user2->getFriendIds();

        return $friends1->intersect($friends2)->count();
    }
}
