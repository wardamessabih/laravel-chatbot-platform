@extends('layouts.master')

@section('title', 'التحليلات')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="fas fa-chart-bar"></i> التحليلات والتقارير</h2>
        </div>
        <div class="col-md-6">
            <select class="form-select" id="botSelect" onchange="loadAnalytics()">
                <option value="">اختر بوت</option>
            </select>
        </div>
    </div>

    <div class="row mb-4" id="statsCards">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6>إجمالي الرسائل</h6>
                    <h2 id="totalMessages">0</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6>المحادثات</h6>
                    <h2 id="totalChats">0</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6>التقييم المتوسط</h6>
                    <h2 id="avgRating">-</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h6>نسبة الردود</h6>
                    <h2 id="responseRate">0%</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-pie"></i> المحادثات حسب الحالة</h5>
                </div>
                <div class="card-body">
                    <canvas id="statusChart"></canvas>
                    <div id="statusBreakdown" class="mt-3"></div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-line"></i> أفضل الـ Intents</h5>
                </div>
                <div class="card-body">
                    <div id="topIntents"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="fas fa-download"></i> تصدير البيانات</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <input type="date" class="form-control" id="startDate" value="{{ now()->subDays(30)->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-4">
                            <input type="date" class="form-control" id="endDate" value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-primary w-100" onclick="exportData()">
                                <i class="fas fa-download"></i> تصدير
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let statusChart = null;

async function loadBots() {
    try {
        const response = await apiCall('/bots');
        const bots = response.data || [];
        
        document.getElementById('botSelect').innerHTML = '<option value="">اختر بوت</option>' + 
            bots.map(bot => `<option value="${bot.id}">${bot.name}</option>`).join('');
        
        if (bots.length > 0) {
            document.getElementById('botSelect').value = bots[0].id;
            loadAnalytics();
        }
    } catch (error) {
        console.error(error);
    }
}

async function loadAnalytics() {
    const botId = document.getElementById('botSelect').value;
    if (!botId) return;

    try {
        const [overview, chats, intents] = await Promise.all([
            apiCall(`/bots/${botId}/analytics`),
            apiCall(`/bots/${botId}/analytics/chats`),
            apiCall(`/bots/${botId}/analytics/intents`)
        ]);

        document.getElementById('totalMessages').textContent = overview.metrics?.messages_count || 0;
        document.getElementById('totalChats').textContent = overview.metrics?.chats_started || 0;
        document.getElementById('avgRating').textContent = chats.average_rating || '-';
        
        const total = overview.metrics?.chats_started || 0;
        const responded = overview.metrics?.chats_started - (overview.metrics?.escalations || 0);
        document.getElementById('responseRate').textContent = total > 0 ? Math.round((responded / total) * 100) + '%' : '0%';

        document.getElementById('statusBreakdown').innerHTML = Object.entries(chats.by_status || {})
            .map(([status, count]) => `<span class="badge bg-secondary me-2">${status}: ${count}</span>`).join('');

        document.getElementById('topIntents').innerHTML = (intents.top_intents || []).map((item, i) => `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>${i + 1}. ${item.intent?.name || 'غير معروف'}</span>
                <span class="badge bg-primary">${item.count}</span>
            </div>
        `).join('') || '<p class="text-muted">لا توجد بيانات</p>';

    } catch (error) {
        console.error(error);
    }
}

async function exportData() {
    const botId = document.getElementById('botSelect').value;
    if (!botId) return;

    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;

    try {
        const response = await apiCall(`/bots/${botId}/analytics/export?start_date=${startDate}&end_date=${endDate}`);
        
        const blob = new Blob([JSON.stringify(response, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `chatbot-export-${startDate}-${endDate}.json`;
        a.click();
        
        Swal.fire('تم', 'تم تصدير البيانات بنجاح', 'success');
    } catch (error) {
        Swal.fire('خطأ', 'فشل تصدير البيانات', 'error');
    }
}

loadBots();
</script>
@endpush