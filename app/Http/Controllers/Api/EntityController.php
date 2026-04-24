<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\Bot;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EntityController extends Controller
{
    public function index(Request $request, int $botId): JsonResponse
    {
        $entities = Entity::where('bot_id', $botId)
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->is_active))
            ->when($request->entity_type, fn($q, $type) => $q->where('entity_type', $type))
            ->orderBy('name')
            ->paginate(20);

        return response()->json($entities);
    }

    public function store(Request $request, int $botId): JsonResponse
    {
        $bot = Bot::findOrFail($botId);

        $request->validate([
            'name' => 'required|string|max:50',
            'slug' => 'required|string|max:50',
            'description' => 'nullable|string',
            'entity_type' => 'nullable|in:system,custom',
            'regex_pattern' => 'nullable|string|max:500',
            'enum_values' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $entity = Entity::create([
            ...$request->only(['name', 'slug', 'description', 'entity_type', 'regex_pattern', 'enum_values', 'is_active']),
            'bot_id' => $bot->id,
        ]);

        return response()->json(['message' => 'Entity created', 'entity' => $entity], 201);
    }

    public function show(int $id): JsonResponse
    {
        $entity = Entity::with('bot')->findOrFail($id);
        return response()->json($entity);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $entity = Entity::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:50',
            'slug' => 'sometimes|string|max:50|unique:entities,slug,' . $id . ',bot_id',
            'description' => 'nullable|string',
            'regex_pattern' => 'nullable|string|max:500',
            'enum_values' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $entity->update($request->only(['name', 'slug', 'description', 'entity_type', 'regex_pattern', 'enum_values', 'is_active']));

        return response()->json(['message' => 'Entity updated', 'entity' => $entity]);
    }

    public function destroy(int $id): JsonResponse
    {
        $entity = Entity::findOrFail($id);
        $entity->delete();
        return response()->json(['message' => 'Entity deleted']);
    }

    public function test(Request $request, int $id): JsonResponse
    {
        $entity = Entity::findOrFail($id);

        $request->validate([
            'text' => 'required|string',
        ]);

        $value = $entity->extract($request->text);

        return response()->json([
            'entity' => $entity->name,
            'text' => $request->text,
            'extracted_value' => $value,
            'found' => $value !== null,
        ]);
    }
}