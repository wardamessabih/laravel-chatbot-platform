<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\Bot;
use App\Services\ChatbotService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    public function __construct(
        protected ChatbotService $chatbotService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $chats = Chat::with(['bot', 'user', 'assignedAgent'])
            ->when($request->bot_id, fn($q, $id) => $q->where('bot_id', $id))
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->user_id, fn($q, $id) => $q->where('user_id', $id))
            ->orderBy('last_message_at', 'desc')
            ->paginate(20);

        return response()->json($chats);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'bot_id' => 'required|exists:bots,id',
            'user_id' => 'nullable|exists:users,id',
            'channel' => 'nullable|in:web,whatsapp,telegram,facebook,api',
        ]);

        $bot = Bot::findOrFail($request->bot_id);
        $chat = $this->chatbotService->startChat(
            $bot,
            $request->user_id,
            $request->channel ?? 'web'
        );

        return response()->json([
            'message' => 'Chat started successfully',
            'chat' => $chat->load(['bot', 'user']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $chat = Chat::with(['bot', 'user', 'assignedAgent', 'messages'])->findOrFail($id);
        return response()->json($chat);
    }

    public function sendMessage(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'content' => 'required|string',
            'message_type' => 'nullable|in:text,image,file,audio,video,location',
        ]);

        $chat = Chat::findOrFail($id);
        
        if ($chat->status !== 'active') {
            return response()->json(['error' => 'Chat is not active'], 400);
        }

        $botMessage = $this->chatbotService->processMessage(
            $chat,
            $request->content,
            $request->message_type ?? 'text'
        );

        $chat->update(['last_message_at' => now()]);

        return response()->json([
            'message' => $botMessage,
            'user_message' => $chat->messages()->latest()->first(),
        ]);
    }

    public function getMessages(int $id): JsonResponse
    {
        $chat = Chat::findOrFail($id);
        $messages = $chat->messages()->orderBy('created_at', 'asc')->get();
        return response()->json($messages);
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $chat = Chat::findOrFail($id);
        $this->chatbotService->closeChat($chat);
        return response()->json(['message' => 'Chat closed successfully']);
    }

    public function rate(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        $chat = Chat::findOrFail($id);
        $this->chatbotService->rateChat($chat, $request->rating, $request->comment);
        return response()->json(['message' => 'Rating saved successfully']);
    }

    public function escalate(Request $request, int $id): JsonResponse
    {
        $chat = Chat::findOrFail($id);
        $this->chatbotService->escalateChat($chat, $request->agent_id);
        return response()->json(['message' => 'Chat escalated successfully']);
    }
}