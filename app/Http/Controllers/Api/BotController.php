<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bot;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BotController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bots = Bot::when($request->is_active !== null, fn($q) => $q->where('is_active', $request->is_active))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($bots);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:50|unique:bots,slug',
            'description' => 'nullable|string',
            'default_language' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
            'settings' => 'nullable|array',
        ]);

        $bot = Bot::create([
            ...$request->only(['name', 'slug', 'description', 'default_language', 'timezone', 'settings']),
            'created_by' => auth()->id(),
        ]);

        return response()->json(['message' => 'Bot created', 'bot' => $bot], 201);
    }

    public function show(int $id): JsonResponse
    {
        $bot = Bot::with(['creator', 'intents', 'entities'])->findOrFail($id);
        return response()->json($bot);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $bot = Bot::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:100',
            'slug' => 'sometimes|string|max:50|unique:bots,slug,' . $id,
            'description' => 'nullable|string',
            'settings' => 'nullable|array',
            'is_active' => 'sometimes|boolean',
        ]);

        $bot->update($request->only(['name', 'slug', 'description', 'default_language', 'timezone', 'settings', 'is_active']));

        return response()->json(['message' => 'Bot updated', 'bot' => $bot]);
    }

    public function destroy(int $id): JsonResponse
    {
        $bot = Bot::findOrFail($id);
        $bot->delete();
        return response()->json(['message' => 'Bot deleted']);
    }
}