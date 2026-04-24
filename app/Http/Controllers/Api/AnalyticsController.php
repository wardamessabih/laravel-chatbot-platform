<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Analytic;
use App\Models\Bot;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function overview(Request $request, int $botId): JsonResponse
    {
        $bot = Bot::findOrFail($botId);

        $startDate = $request->get('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $metrics = Analytic::where('bot_id', $botId)
            ->whereBetween('date', [$startDate, $endDate])
            ->select('metric_type', DB::raw('SUM(metric_value) as total'))
            ->groupBy('metric_type')
            ->pluck('total', 'metric_type')
            ->toArray();

        $dailyStats = Analytic::where('bot_id', $botId)
            ->whereBetween('date', [$startDate, $endDate])
            ->select('date', 'metric_type', DB::raw('SUM(metric_value) as value'))
            ->groupBy('date', 'metric_type')
            ->orderBy('date')
            ->get()
            ->groupBy('date');

        return response()->json([
            'bot' => $bot->only(['id', 'name']),
            'period' => ['start' => $startDate, 'end' => $endDate],
            'metrics' => [
                'messages_count' => $metrics['messages_count'] ?? 0,
                'chats_started' => $metrics['chats_started'] ?? 0,
                'chats_closed' => $metrics['chats_closed'] ?? 0,
                'escalations' => $metrics['escalations'] ?? 0,
            ],
            'daily_stats' => $dailyStats,
        ]);
    }

    public function messages(Request $request, int $botId): JsonResponse
    {
        $bot = Bot::findOrFail($botId);

        $data = Analytic::where('bot_id', $botId)
            ->where('metric_type', 'messages_count')
            ->when($request->start_date, fn($q, $d) => $q->where('date', '>=', $d))
            ->when($request->end_date, fn($q, $d) => $q->where('date', '<=', $d))
            ->orderBy('date')
            ->get(['date', 'hour', 'metric_value']);

        return response()->json([
            'bot' => $bot->only(['id', 'name']),
            'messages' => $data,
        ]);
    }

    public function chats(Request $request, int $botId): JsonResponse
    {
        $bot = Bot::findOrFail($botId);

        $statusCounts = \App\Models\Chat::where('bot_id', $botId)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $channelCounts = \App\Models\Chat::where('bot_id', $botId)
            ->select('channel', DB::raw('COUNT(*) as count'))
            ->groupBy('channel')
            ->pluck('count', 'channel')
            ->toArray();

        $avgRating = \App\Models\Chat::where('bot_id', $botId)
            ->whereNotNull('rating')
            ->avg('rating');

        return response()->json([
            'bot' => $bot->only(['id', 'name']),
            'by_status' => $statusCounts,
            'by_channel' => $channelCounts,
            'average_rating' => round($avgRating ?? 0, 1),
        ]);
    }

    public function intents(Request $request, int $botId): JsonResponse
    {
        $bot = Bot::findOrFail($botId);

        $intentStats = \App\Models\Message::whereHas('intent', fn($q) => $q->where('bot_id', $botId))
            ->select('intent_id', DB::raw('COUNT(*) as count'))
            ->groupBy('intent_id')
            ->with('intent:id,name,slug')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        $fallbackCount = \App\Models\Message::whereHas('chat', fn($q) => $q->where('bot_id', $botId))
            ->whereNull('intent_id')
            ->count();

        return response()->json([
            'bot' => $bot->only(['id', 'name']),
            'top_intents' => $intentStats,
            'fallback_count' => $fallbackCount,
        ]);
    }

    public function export(Request $request, int $botId): JsonResponse
    {
        $bot = Bot::findOrFail($botId);

        $startDate = $request->get('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $chats = \App\Models\Chat::where('bot_id', $botId)
            ->whereBetween('started_at', [$startDate, $endDate])
            ->with(['user', 'messages', 'assignedAgent'])
            ->orderBy('started_at', 'desc')
            ->get();

        return response()->json([
            'bot' => $bot->only(['id', 'name']),
            'period' => ['start' => $startDate, 'end' => $endDate],
            'chats' => $chats,
            'total_chats' => $chats->count(),
        ]);
    }
}