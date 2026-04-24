<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::when($request->role, fn($q, $role) => $q->where('role', $role))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->is_active))
            ->when($request->search, fn($q, $search) => $q->where('full_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'full_name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'role' => 'nullable|in:admin,user,agent',
        ]);

        $user = User::create([
            'username' => $request->username,
            'email' => $request->email,
            'password_hash' => Hash::make($request->password),
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'role' => $request->role ?? 'user',
        ]);

        return response()->json(['message' => 'User created', 'user' => $user], 201);
    }

    public function show(int $id): JsonResponse
    {
        $user = User::with(['bots', 'chats', 'assignedChats'])->findOrFail($id);
        return response()->json($user);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $request->validate([
            'username' => 'sometimes|string|max:50|unique:users,username,' . $id,
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'full_name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'role' => 'sometimes|in:admin,user,agent',
            'is_active' => 'sometimes|boolean',
            'avatar_url' => 'nullable|string|max:500',
        ]);

        $user->update($request->only(['username', 'email', 'full_name', 'phone', 'role', 'is_active', 'avatar_url']));

        return response()->json(['message' => 'User updated', 'user' => $user]);
    }

    public function updatePassword(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $user = User::findOrFail($id);

        if (!Hash::check($request->current_password, $user->password_hash)) {
            return response()->json(['error' => 'Current password is incorrect'], 422);
        }

        $user->update(['password_hash' => Hash::make($request->password)]);

        return response()->json(['message' => 'Password updated successfully']);
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        
        if ($user->id === auth()->id()) {
            return response()->json(['error' => 'Cannot delete your own account'], 422);
        }

        $user->delete();
        return response()->json(['message' => 'User deleted']);
    }

    public function toggleActive(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => !$user->is_active]);
        return response()->json(['message' => 'User status toggled', 'is_active' => $user->is_active]);
    }

    public function stats(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json([
            'total_chats' => $user->chats()->count(),
            'assigned_chats' => $user->assignedChats()->count(),
            'created_bots' => $user->bots()->count(),
            'recent_chats' => $user->chats()->with('bot')->orderBy('last_message_at', 'desc')->limit(10)->get(),
        ]);
    }
}