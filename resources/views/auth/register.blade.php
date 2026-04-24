@extends('layouts.master')

@section('title', 'إنشاء حساب - Chatbot System')

@section('content')
<div class="auth-container">
    <div class="auth-card" style="max-width: 500px;">
        <div class="auth-header">
            <i class="fas fa-user-plus fa-3x text-primary"></i>
            <h2>إنشاء حساب جديد</h2>
            <p>انضم إلى نظام الشات بوت</p>
        </div>

        <form id="registerForm">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">اسم المستخدم</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">الاسم الكامل</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                        <input type="text" class="form-control" name="full_name">
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">البريد الإلكتروني</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" name="email" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">رقم الهاتف</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                    <input type="text" class="form-control" name="phone">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">كلمة المرور</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">تأكيد كلمة المرور</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" name="password_confirmation" required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 btn-lg">
                <i class="fas fa-user-plus"></i> إنشاء حساب
            </button>
        </form>

        <div class="auth-footer">
            <p>لديك حساب بالفعل؟ <a href="/login">تسجيل دخول</a></p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const btn = this.querySelector('button');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري إنشاء الحساب...';

    try {
        const response = await fetch(`${API_BASE}/auth/register`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                username: formData.get('username'),
                email: formData.get('email'),
                full_name: formData.get('full_name'),
                phone: formData.get('phone'),
                password: formData.get('password'),
                password_confirmation: formData.get('password_confirmation')
            })
        });

        const data = await response.json();

        if (response.ok) {
            setToken(data.token);
            Swal.fire('تم', 'تم إنشاء حسابك بنجاح', 'success')
                .then(() => window.location.href = '/dashboard');
        } else {
            let errorMsg = 'فشل إنشاء الحساب';
            if (data.errors) {
                errorMsg = Object.values(data.errors).flat().join('<br>');
            }
            Swal.fire('خطأ', errorMsg, 'error');
        }
    } catch (error) {
        Swal.fire('خطأ', 'حدث خطأ في الاتصال بالخادم', 'error');
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-user-plus"></i> إنشاء حساب';
});
</script>
@endpush