<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user()->load(['bots', 'chats', 'assignedChats']));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'full_name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'avatar_url' => 'nullable|string|max:500',
        ]);

        $user->update($request->only(['full_name', 'phone', 'avatar_url']));

        return response()->json(['message' => 'Profile updated', 'user' => $user]);
    }

    public function updateEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update(['email' => $request->email]);

        return response()->json(['message' => 'Email updated', 'user' => $user]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        if (!Hash::check($request->current_password, $user->password_hash)) {
            return response()->json(['error' => 'Current password is incorrect'], 422);
        }

        $user->update(['password_hash' => Hash::make($request->password)]);

        return response()->json(['message' => 'Password updated successfully']);
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $request->validate([
            'password' => 'required',
        ]);

        $user = $request->user();

        if (!Hash::check($request->password, $user->password_hash)) {
            return response()->json(['error' => 'Password is incorrect'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Account deleted successfully']);
    }

    public function myChats(Request $request): JsonResponse
    {
        $chats = $request->user()
            ->chats()
            ->with('bot')
            ->orderBy('last_message_at', 'desc')
            ->paginate(20);

        return response()->json($chats);
    }

    public function myBots(Request $request): JsonResponse
    {
        $bots = $request->user()
            ->bots()
            ->withCount(['intents', 'chats'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($bots);
    }

    public function activity(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'total_chats' => $user->chats()->count(),
            'total_bots' => $user->bots()->count(),
            'last_login' => $user->last_login_at,
            'created_at' => $user->created_at,
            'recent_activity' => $user->chats()
                ->orderBy('last_message_at', 'desc')
                ->limit(10)
                ->get(['id', 'bot_id', 'status', 'last_message_at', 'created_at']),
        ]);
    }
}