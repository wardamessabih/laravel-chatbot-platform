@extends('layouts.master')

@section('title', 'لوحة التحكم')

@section('content')
<div class="dashboard-container">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="dashboard-title"><i class="fas fa-tachometer-alt"></i> لوحة التحكم</h1>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card stat-card-primary">
                <div class="stat-icon">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="stat-info">
                    <h6>إجمالي البوتات</h6>
                    <h2 id="totalBots">0</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card stat-card-success">
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-info">
                    <h6>المحادثات النشطة</h6>
                    <h2 id="activeChats">0</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card stat-card-info">
                <div class="stat-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-info">
                    <h6>إجمالي الرسائل</h6>
                    <h2 id="totalMessages">0</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card stat-card-warning">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h6>المستخدمين</h6>
                    <h2 id="totalUsers">0</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="modern-card">
                <div class="card-header-modern">
                    <h5><i class="fas fa-robot"></i> البوتات الأخيرة</h5>
                </div>
                <div class="card-body-modern">
                    <div id="recentBots" class="list-modern"></div>
                </div>
                <div class="card-footer-modern text-center">
                    <a href="/bots" class="btn btn-modern">عرض الكل</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="modern-card">
                <div class="card-header-modern">
                    <h5><i class="fas fa-comments"></i> المحادثات الأخيرة</h5>
                </div>
                <div class="card-body-modern">
                    <div id="recentChats" class="list-modern"></div>
                </div>
                <div class="card-footer-modern text-center">
                    <a href="/chats" class="btn btn-modern">عرض الكل</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="modern-card">
                <div class="card-header-modern d-flex justify-content-between align-items-center">
                    <h5><i class="fas fa-plus-circle"></i> إنشا�� بوت جديد</h5>
                </div>
                <div class="card-body-modern">
                    <form id="createBotForm" class="modern-form">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">اسم البوت</label>
                                <input type="text" class="form-control modern-input" name="name" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">الرابط المختصر (Slug)</label>
                                <input type="text" class="form-control modern-input" name="slug" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">اللغة الافتراضية</label>
                                <select class="form-select modern-input" name="default_language">
                                    <option value="ar">العربية</option>
                                    <option value="en">English</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea class="form-control modern-input" name="description" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success-modern">
                            <i class="fas fa-plus"></i> إنشاء بوت
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dashboard-container {
    padding: 20px;
}

.dashboard-title {
    font-size: 28px;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 20px;
}

.stat-card {
    border-radius: 16px;
    padding: 24px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s;
    position: relative;
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border-radius: 16px;
    opacity: 0.95;
}

.stat-card-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.stat-card-success {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    color: white;
}

.stat-card-info {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
}

.stat-card-warning {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}

.stat-icon {
    font-size: 48px;
    opacity: 0.3;
}

.stat-info h6 {
    font-size: 14px;
    opacity: 0.9;
    margin-bottom: 5px;
}

.stat-info h2 {
    font-size: 32px;
    font-weight: 700;
    margin: 0;
}

.modern-card {
    border-radius: 16px;
    background: white;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
}

.modern-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}

.card-header-modern {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 0;
}

.card-header-modern h5 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.card-header-modern i {
    margin-left: 10px;
}

.card-body-modern {
    padding: 20px;
    min-height: 200px;
}

.list-modern {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.list-modern-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    border-radius: 10px;
    background: #f8f9fa;
    transition: background 0.3s;
}

.list-modern-item:hover {
    background: #e9ecef;
}

.card-footer-modern {
    padding: 15px;
    background: #f8f9fa;
    border-top: 1px solid #eee;
}

.btn-modern {
    padding: 10px 25px;
    border-radius: 25px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    font-weight: 600;
    transition: transform 0.3s, box-shadow 0.3s;
}

.btn-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
    color: white;
}

.modern-form .form-label {
    font-weight: 600;
    color: #555;
    margin-bottom: 8px;
}

.modern-input {
    border-radius: 10px;
    border: 2px solid #e0e0e0;
    padding: 12px 15px;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.modern-input:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    outline: none;
}

.btn-success-modern {
    padding: 12px 30px;
    border-radius: 25px;
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    color: white;
    border: none;
    font-weight: 600;
    font-size: 16px;
    transition: transform 0.3s, box-shadow 0.3s;
}

.btn-success-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(17, 153, 142, 0.4);
    color: white;
}
</style>
@endsection

@push('scripts')
<script>
async function loadDashboard() {
    try {
        const [botsRes, chatsRes, usersRes] = await Promise.all([
            apiCall('/bots'),
            apiCall('/chats?status=active'),
            apiCall('/users')
        ]);

        document.getElementById('totalBots').textContent = botsRes.meta?.total || botsRes.data?.length || 0;
        document.getElementById('activeChats').textContent = chatsRes.meta?.total || chatsRes.data?.filter(c => c.status === 'active').length || 0;
        document.getElementById('totalUsers').textContent = usersRes.meta?.total || usersRes.data?.length || 0;

        const bots = (botsRes.data || []).slice(0, 5);
        document.getElementById('recentBots').innerHTML = bots.map(bot => `
            <div class="list-modern-item">
                <div>
                    <strong>${bot.name}</strong>
                    <small class="text-muted d-block">${bot.slug}</small>
                </div>
                <span class="badge bg-${bot.is_active ? 'success' : 'secondary'}">${bot.is_active ? 'نشط' : 'غير نشط'}</span>
            </div>
        `).join('') || '<p class="text-muted p-3">لا توجد بوتات</p>';

        const chats = (chatsRes.data || []).slice(0, 5);
        document.getElementById('recentChats').innerHTML = chats.map(chat => `
            <div class="list-modern-item">
                <div>
                    <strong>${chat.session_id?.substring(0, 20)}...</strong>
                    <small class="text-muted d-block">${new Date(chat.last_message_at).toLocaleString('ar')}</small>
                </div>
                <span class="badge bg-${chat.status === 'active' ? 'success' : 'warning'}">${chat.status}</span>
            </div>
        `).join('') || '<p class="text-muted p-3">لا توجد محادثات</p>';

    } catch (error) {
        console.error('Dashboard load error:', error);
    }
}

document.getElementById('createBotForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button');
    btn.disabled = true;

    try {
        const response = await apiCall('/bots', 'POST', {
            name: formData.get('name'),
            slug: formData.get('slug'),
            description: formData.get('description'),
            default_language: formData.get('default_language')
        });

        if (response.id) {
            Swal.fire('تم', 'تم إنشاء البوت بنجاح', 'success');
            this.reset();
            loadDashboard();
        }
    } catch (error) {
        Swal.fire('خطأ', 'فشل إنشاء البوت', 'error');
    }

    btn.disabled = false;
});

loadDashboard();
</script>
@endpush