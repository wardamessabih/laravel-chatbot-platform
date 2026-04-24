<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Intent;
use App\Models\Bot;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class IntentController extends Controller
{
    public function index(Request $request, int $botId): JsonResponse
    {
        $intents = Intent::where('bot_id', $botId)
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->is_active))
            ->orderBy('priority', 'desc')
            ->paginate(20);

        return response()->json($intents);
    }

    public function store(Request $request, int $botId): JsonResponse
    {
        $bot = Bot::findOrFail($botId);

        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:100',
            'description' => 'nullable|string',
            'training_phrases' => 'required|array|min:1',
            'response_template' => 'required|string',
            'response_type' => 'nullable|in:text,buttons,carousel,image,file,custom',
            'response_data' => 'nullable|array',
            'priority' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'requires_context' => 'nullable|boolean',
            'fallback_intent_id' => 'nullable|exists:intents,id',
        ]);

        $intent = Intent::create([
            ...$request->only([
                'name', 'slug', 'description', 'training_phrases', 'response_template',
                'response_type', 'response_data', 'priority', 'is_active', 'requires_context', 'fallback_intent_id'
            ]),
            'bot_id' => $bot->id,
        ]);

        return response()->json(['message' => 'Intent created', 'intent' => $intent], 201);
    }

    public function show(int $id): JsonResponse
    {
        $intent = Intent::with(['bot', 'parent', 'fallbackIntent', 'messages'])->findOrFail($id);
        return response()->json($intent);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $intent = Intent::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:100',
            'slug' => 'sometimes|string|max:100|unique:intents,slug,' . $id . ',bot_id',
            'training_phrases' => 'sometimes|array|min:1',
            'response_template' => 'sometimes|string',
            'response_type' => 'nullable|in:text,buttons,carousel,image,file,custom',
            'response_data' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $intent->update($request->only([
            'name', 'slug', 'description', 'training_phrases', 'response_template',
            'response_type', 'response_data', 'priority', 'is_active', 'requires_context', 'fallback_intent_id'
        ]));

        return response()->json(['message' => 'Intent updated', 'intent' => $intent]);
    }

    public function destroy(int $id): JsonResponse
    {
        $intent = Intent::findOrFail($id);
        $intent->delete();
        return response()->json(['message' => 'Intent deleted']);
    }
}