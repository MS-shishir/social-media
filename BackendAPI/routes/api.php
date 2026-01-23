<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\NotificationController;

// Auth Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/login', function () {
    return response()->json(['message' => 'Unauthenticated'], 401);
})->name('login');

// OTP routes (public)
Route::post('/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
Route::post('/complete-registration', [AuthController::class, 'completeRegistration']);

Route::post('/forgot-password', [AuthController::class, 'sendResetOtp']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// DEBUG ROUTE
Route::get('/debug-latest-post', function () {
    $post = \App\Models\Post::latest()->first();
    if (!$post) return response()->json(['error' => 'No posts']);

    return $post->load(['comments' => function ($q) {
        $q->with('user')->withReplies();
    }]);
});

Route::middleware(['auth:sanctum', 'prevent-back-history'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/user', [AuthController::class, 'me']);

    // User
    Route::put('/profile', [UserController::class, 'update']);
    Route::get('/search', [UserController::class, 'search']);
    Route::get('/recommendations', [UserController::class, 'recommendations']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::post('/users/{user}/block', [UserController::class, 'blockUser']);
    Route::post('/users/{user}/report', [UserController::class, 'reportUser']);

    // Friends
    Route::get('/friends/requests', [FriendshipController::class, 'requests']);
    Route::get('/friends/sent', [FriendshipController::class, 'sent']);
    Route::get('/friends/check/{user}', [FriendshipController::class, 'checkStatus']);
    Route::get('/friends', [FriendshipController::class, 'index']);
    Route::post('/friends/request/{user}', [FriendshipController::class, 'sendRequest']);
    Route::post('/friends/accept/{user}', [FriendshipController::class, 'acceptRequest']);
    Route::post('/friends/reject/{user}', [FriendshipController::class, 'rejectRequest']);
    Route::delete('/friends/{user}', [FriendshipController::class, 'destroy']);

    // Posts & Feed
    Route::get('/feed', [App\Http\Controllers\FeedController::class, 'index']);
    Route::get('/posts', [PostController::class, 'index']);
    Route::get('/posts/latest', [PostController::class, 'fetchLatest']);
    Route::get('/posts/sync-stats', [PostController::class, 'fetchStats']);
    Route::get('/users/{user}/posts', [PostController::class, 'userPosts']);
    Route::get('/profile-viewers', [UserController::class, 'viewers']);
    Route::post('/posts', [PostController::class, 'store']);
    Route::post('/posts/{post}/like', [PostController::class, 'like']);
    Route::get('/posts/{post}/comments/latest', [PostController::class, 'fetchLatestComments']);
    Route::post('/posts/{post}/comment', [App\Http\Controllers\CommentController::class, 'store']);
    Route::post('/comments/{comment}/like', [App\Http\Controllers\CommentController::class, 'toggleLike']);
    Route::put('/comments/{comment}', [App\Http\Controllers\CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [App\Http\Controllers\CommentController::class, 'destroy']);
    Route::post('/comments/{comment}/hide', [App\Http\Controllers\CommentController::class, 'toggleHide']);
    Route::post('/posts/{post}/repost', [PostController::class, 'repost']);
    Route::post('/posts/{post}/save', [PostController::class, 'toggleSave']);
    Route::post('/posts/{post}/hide', [PostController::class, 'toggleHide']);
    Route::post('/posts/{post}/report', [PostController::class, 'report']);
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);

    Route::get('/users/{user}/reposts', [PostController::class, 'userReposts']);
    Route::get('/users/{user}/saved', [PostController::class, 'userSavedPosts']);
    Route::get('/users/{user}/private', [PostController::class, 'userPrivatePosts']);

    // Stories
    Route::get('/stories', [StoryController::class, 'index']);
    Route::post('/stories', [StoryController::class, 'store']);
    Route::get('/stories/{story}', [StoryController::class, 'show']);
    Route::post('/stories/{story}/view', [StoryController::class, 'recordView']);
    Route::delete('/stories/{story}', [StoryController::class, 'destroy']);

    // Chat
    Route::get('/chat/conversations', [ChatController::class, 'index']);
    Route::get('/chat/{conversation}/messages', [ChatController::class, 'show']);
    Route::post('/chat/group', [ChatController::class, 'storeGroup']);
    Route::post('/chat/message', [ChatController::class, 'store']);
    Route::post('/chat/message/{uuid}/delivered', [ChatController::class, 'markAsDelivered']);
    Route::post('/chat/{conversation}/seen', [ChatController::class, 'markAsSeen']);
    Route::post('/chat/{conversation}/typing', [ChatController::class, 'typing']);
    Route::post('/chat/{conversation}/mute', [ChatController::class, 'toggleMute']);
    Route::get('/chat/{conversation}/media', [ChatController::class, 'getSharedMedia']);

    // Group Management
    Route::post('/chat/{conversation}/members', [ChatController::class, 'addMembers']);
    Route::post('/chat/{conversation}/remove-member', [ChatController::class, 'removeMember']);
    Route::post('/chat/{conversation}/promote', [ChatController::class, 'promoteMember']);
    Route::post('/chat/{conversation}/demote', [ChatController::class, 'demoteMember']);
    Route::post('/chat/{conversation}/update', [ChatController::class, 'updateGroup']);
    Route::post('/chat/{conversation}/leave', [ChatController::class, 'leaveGroup']);

    // Call Signaling
    Route::post('/chat/call/request', [\App\Http\Controllers\CallController::class, 'requestCall']);
    Route::post('/chat/call/respond', [\App\Http\Controllers\CallController::class, 'respondCall']);
    Route::post('/chat/call/signal', [\App\Http\Controllers\CallController::class, 'signalCall']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/mark-read', [NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Broadcasting Authentication
    Broadcast::routes();
});
