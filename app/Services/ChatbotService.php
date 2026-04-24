<?php

namespace App\Services;

use App\Models\Bot;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Intent;
use App\Models\Entity;
use App\Models\ConversationContext;
use App\Models\Analytic;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ChatbotService
{
    public function startChat(Bot $bot, ?int $userId = null, string $channel = 'web'): Chat
    {
        $sessionId = $this->generateSessionId();

        return Chat::create([
            'bot_id' => $bot->id,
            'user_id' => $userId,
            'session_id' => $sessionId,
            'status' => 'active',
            'channel' => $channel,
            'started_at' => now(),
            'last_message_at' => now(),
        ]);
    }

    public function processMessage(Chat $chat, string $content, string $messageType = 'text'): Message
    {
        $userMessage = $this->saveUserMessage($chat, $content, $messageType);
        
        $this->extractEntities($chat, $userMessage);
        
        $response = $this->generateResponse($chat, $content);
        
        $botMessage = $this->saveBotMessage($chat, $response);
        
        $this->incrementMetric($chat->bot_id, 'messages_count');
        
        return $botMessage;
    }

    protected function saveUserMessage(Chat $chat, string $content, string $messageType): Message
    {
        return Message::create([
            'chat_id' => $chat->id,
            'sender_type' => 'user',
            'sender_id' => $chat->user_id,
            'message_type' => $messageType,
            'content' => $content,
            'created_at' => now(),
        ]);
    }

    protected function saveBotMessage(Chat $chat, string $content): Message
    {
        return Message::create([
            'chat_id' => $chat->id,
            'sender_type' => 'bot',
            'message_type' => 'text',
            'content' => $content,
            'created_at' => now(),
        ]);
    }

    protected function generateResponse(Chat $chat, string $userInput): string
    {
        $intent = $this->matchIntent($chat->bot, $userInput, $chat);
        
        if ($intent) {
            $this->saveIntentToMessage($chat->messages()->latest()->first(), $intent);
            return $this->generateIntentResponse($intent, $chat);
        }
        
        return $this->getFallbackResponse($chat->bot);
    }

    protected function matchIntent(Bot $bot, string $input, Chat $chat): ?Intent
    {
        $intents = $bot->activeIntents()
            ->orderBy('priority', 'desc')
            ->get();
        
        $input = mb_strtolower(trim($input));
        
        foreach ($intents as $intent) {
            if ($intent->matchTrainingPhrase($input)) {
                if ($intent->requires_context) {
                    $context = $this->getContext($chat, 'last_intent');
                    if (!$context) {
                        continue;
                    }
                }
                return $intent;
            }
        }
        
        return null;
    }

    protected function generateIntentResponse(Intent $intent, Chat $chat): string
    {
        $response = $intent->response_template;
        
        $context = $this->getAllContext($chat);
        
        foreach ($context as $key => $value) {
            $response = str_replace("{{{$key}}}", $value, $response);
        }
        
        return $response;
    }

    protected function getFallbackResponse(Bot $bot): string
    {
        $fallbackIntent = $bot->intents()
            ->where('slug', 'fallback')
            ->first();
        
        return $fallbackIntent?->response_template 
            ?? 'أعتذر، لم أفهم رسالتك. هل يمكنك إعادة صياغتها؟';
    }

    protected function extractEntities(Chat $chat, Message $message): void
    {
        $entities = $chat->bot->entities()
            ->where('is_active', true)
            ->get();
        
        foreach ($entities as $entity) {
            $value = $entity->extract($message->content);
            if ($value) {
                EntityExtraction::create([
                    'message_id' => $message->id,
                    'entity_id' => $entity->id,
                    'value' => $value,
                    'confidence_score' => 0.95,
                    'created_at' => now(),
                ]);
                
                $this->setContext($chat, $entity->slug, $value);
            }
        }
    }

    public function setContext(Chat $chat, string $key, $value, int $ttlMinutes = 30): void
    {
        ConversationContext::updateOrCreate(
            ['chat_id' => $chat->id, 'context_key' => $key],
            [
                'context_value' => $value,
                'expires_at' => now()->addMinutes($ttlMinutes),
            ]
        );
    }

    public function getContext(Chat $chat, string $key): ?string
    {
        $context = ConversationContext::where('chat_id', $chat->id)
            ->where('context_key', $key)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();
        
        return $context?->context_value;
    }

    public function getAllContext(Chat $chat): array
    {
        $contexts = ConversationContext::where('chat_id', $chat->id)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->get();
        
        $result = [];
        foreach ($contexts as $context) {
            $result[$context->context_key] = $context->context_value;
        }
        
        return $result;
    }

    protected function saveIntentToMessage(Message $message, Intent $intent): void
    {
        $message->update([
            'intent_id' => $intent->id,
            'confidence_score' => 1.0,
        ]);
    }

    protected function generateSessionId(): string
    {
        return 'chat_' . Str::random(32);
    }

    protected function incrementMetric(int $botId, string $metricType, int $value = 1): void
    {
        $today = now()->toDateString();
        $hour = now()->hour;
        
        Analytic::updateOrCreate(
            [
                'bot_id' => $botId,
                'date' => $today,
                'hour' => $hour,
                'metric_type' => $metricType,
            ],
            [
                'metric_value' => \DB::raw("metric_value + {$value}"),
            ]
        );
    }

    public function closeChat(Chat $chat): void
    {
        $chat->close();
        $this->incrementMetric($chat->bot_id, 'chats_closed');
    }

    public function escalateChat(Chat $chat, ?int $agentId = null): void
    {
        $chat->update([
            'status' => 'escalated',
            'assigned_to' => $agentId,
        ]);
        $this->incrementMetric($chat->bot_id, 'escalations');
    }

    public function rateChat(Chat $chat, int $rating, ?string $comment = null): void
    {
        $chat->update([
            'rating' => $rating,
            'rating_comment' => $comment,
        ]);
    }
}