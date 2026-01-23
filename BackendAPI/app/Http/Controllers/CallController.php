<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Events\CallRequested;
use App\Events\CallResponse;
use App\Events\CallSignal;
use Illuminate\Support\Facades\Auth;

class CallController extends Controller
{
    public function requestCall(Request $request)
    {
        $request->validate([
            'receiver_id' => 'nullable|exists:users,id',
            'conversation_id' => 'required|exists:conversations,id',
            'type' => 'required|in:audio,video',
        ]);

        $caller = Auth::user();
        $conversation = \App\Models\Conversation::findOrFail($request->conversation_id);

        // Map through conversation users to broadcast call request
        $conversation->users()->where('user_id', '!=', $caller->id)->get()->each(function ($user) use ($caller, $conversation, $request) {
            broadcast(new CallRequested(
                $caller,
                $user->id,
                $conversation->id,
                $request->type
            ))->toOthers();
        });

        return response()->json(['success' => true]);
    }

    public function respondCall(Request $request)
    {
        $request->validate([
            'caller_id' => 'required|exists:users,id',
            'status' => 'required|in:accepted,declined',
            'conversation_id' => 'required|exists:conversations,id',
        ]);

        $receiver = Auth::user();
        broadcast(new CallResponse(
            $receiver,
            $request->caller_id,
            $request->status,
            $request->conversation_id
        ))->toOthers();

        return response()->json(['success' => true]);
    }

    public function signalCall(Request $request)
    {
        $request->validate([
            'to_id' => 'required|exists:users,id',
            'data' => 'required|array',
        ]);

        $fromId = Auth::id();
        broadcast(new CallSignal(
            $fromId,
            $request->to_id,
            $request->data
        ))->toOthers();

        return response()->json(['success' => true]);
    }
}
