@extends('layouts.master')

@section('title', 'الملف الشخصي')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="avatar-circle mx-auto mb-3">
                        <i class="fas fa-user fa-3x text-primary"></i>
                    </div>
                    <h4 id="profileName">...</h4>
                    <p class="text-muted" id="profileEmail">...</p>
                    <span class="badge bg-primary" id="profileRole">...</span>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-chart-line"></i> إحصائيات</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>البوتات</span>
                        <strong id="statBots">0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>المحادثات</span>
                        <strong id="statChats">0</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>آخر تسجيل دخول</span>
                        <small id="statLastLogin">-</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#info">
                                <i class="fas fa-user-cog"></i> البيانات الشخصية
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#password">
                                <i class="fas fa-lock"></i> كلمة المرور
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="info">
                            <form id="profileForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">اسم المستخدم</label>
                                        <input type="text" class="form-control" name="username" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">البريد الإلكتروني</label>
                                        <input type="email" class="form-control" name="email" readonly>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">الاسم الكامل</label>
                                        <input type="text" class="form-control" name="full_name">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">رقم الهاتف</label>
                                        <input type="text" class="form-control" name="phone">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> حفظ التغييرات
                                </button>
                            </form>
                        </div>

                        <div class="tab-pane fade" id="password">
                            <form id="passwordForm">
                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور الحالية</label>
                                    <input type="password" class="form-control" name="current_password" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">كلمة المرور الجديدة</label>
                                    <input type="password" class="form-control" name="password" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">تأكيد كلمة المرور</label>
                                    <input type="password" class="form-control" name="password_confirmation" required>
                                </div>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-key"></i> تغيير كلمة المرور
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
@endsection

@push('scripts')
<script>
async function loadProfile() {
    try {
        const response = await apiCall('/profile');
        const user = response;
        
        document.getElementById('profileName').textContent = user.full_name || user.username;
        document.getElementById('profileEmail').textContent = user.email;
        document.getElementById('profileRole').textContent = user.role === 'admin' ? 'أدمن' : user.role === 'agent' ? 'وكيل' : 'مستخدم';
        
        document.querySelector('input[name="username"]').value = user.username;
        document.querySelector('input[name="email"]').value = user.email;
        document.querySelector('input[name="full_name"]').value = user.full_name || '';
        document.querySelector('input[name="phone"]').value = user.phone || '';
        
        document.getElementById('statBots').textContent = user.bots?.length || 0;
        document.getElementById('statChats').textContent = user.chats?.length || 0;
        document.getElementById('statLastLogin').textContent = user.last_login_at ? new Date(user.last_login_at).toLocaleString('ar') : '-';

    } catch (error) {
        console.error(error);
    }
}

document.getElementById('profileForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button');
    btn.disabled = true;

    try {
        await apiCall('/profile', 'PUT', {
            full_name: formData.get('full_name'),
            phone: formData.get('phone')
        });
        Swal.fire('تم', 'تم حفظ التغييرات', 'success');
    } catch (error) {
        Swal.fire('خطأ', 'فشل حفظ التغييرات', 'error');
    }

    btn.disabled = false;
});

document.getElementById('passwordForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button');
    btn.disabled = true;

    try {
        await apiCall('/profile/password', 'PUT', {
            current_password: formData.get('current_password'),
            password: formData.get('password'),
            password_confirmation: formData.get('password_confirmation')
        });
        Swal.fire('تم', 'تم تغيير كلمة المرور', 'success');
        this.reset();
    } catch (error) {
        Swal.fire('خطأ', error.error || 'فشل تغيير كلمة المرور', 'error');
    }

    btn.disabled = false;
});

loadProfile();
</script>
@endpush