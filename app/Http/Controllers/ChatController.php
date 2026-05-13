<?php

namespace App\Http\Controllers;

use App\Models\G5ChatMessage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    public function index($userId = null)
    {
        $userId = $userId ?? Auth::id();
        return view('chat', [
            'messages'          => G5ChatMessage::latest()->with('user')->limit(10)->get(),
            'unreadMessageCount'=> G5ChatMessage::where('is_read', false)->count(),
            'userId'            => $userId,
            'users'             => User::where('id', '!=', $userId)->get(),
            'name'              => Auth::user()->fullname ?? '',
            'department'        => Auth::user()->department ?? '',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'message'     => 'required|string',
            'receiver_id' => 'required|integer|exists:users,id',
        ]);

        try {
            $message = G5ChatMessage::create([
                'message'     => $request->message,
                'user_id'     => Auth::id(),
                'receiver_id' => $request->receiver_id,
            ]);
            return response()->json(['message' => 'Sent.', 'newMessage' => $message, 'user' => Auth::user()]);
        } catch (\Exception $e) {
            Log::error('ChatController@store: '.$e->getMessage());
            return response()->json(['error' => 'Failed to send.'], 500);
        }
    }

    public function messages($userId)
    {
        $messages = G5ChatMessage::where(fn($q) => $q->where('user_id', Auth::id())->where('receiver_id', $userId))
            ->orWhere(fn($q) => $q->where('user_id', $userId)->where('receiver_id', Auth::id()))
            ->orderByDesc('created_at')->with('user', 'receiver')->limit(10)->get()
            ->transform(fn($m) => tap($m, fn($m) => $m->created_at_formatted = Carbon::parse($m->created_at)->format('M d, Y H:i A')));

        return response()->json(['messages' => $messages, 'user' => Auth::user()]);
    }
}
