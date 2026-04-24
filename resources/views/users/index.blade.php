@extends('layouts.master')

@section('title', 'إدارة المستخدمين')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="fas fa-users"></i> إدارة المستخدمين</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal">
                <i class="fas fa-user-plus"></i> مستخدم جديد
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" placeholder="بحث..." id="searchInput" oninput="searchUsers()">
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="roleFilter" onchange="loadUsers()">
                        <option value="">كل الأدوار</option>
                        <option value="admin">أدمن</option>
                        <option value="agent">وكيل</option>
                        <option value="user">مستخدم</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover" id="usersTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>اسم المستخدم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الاسم الكامل</th>
                            <th>الدور</th>
                            <th>الحالة</th>
                            <th>آخر تسجيل</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <tr><td colspan="8" class="text-center">جاري التحميل...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">مستخدم جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="userForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">اسم المستخدم</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الاسم الكامل</label>
                        <input type="text" class="form-control" name="full_name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الدور</label>
                        <select class="form-select" name="role">
                            <option value="user">مستخدم</option>
                            <option value="agent">وكيل دعم</option>
                            <option value="admin">أدمن</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">كلمة المرور</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">تأكيد كلمة المرور</label>
                        <input type="password" class="form-control" name="password_confirmation" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentPage = 1;
let searchTimeout = null;

async function loadUsers(page = 1) {
    const search = document.getElementById('searchInput').value;
    const role = document.getElementById('roleFilter').value;
    
    let query = `/users?page=${page}`;
    if (search) query += `&search=${search}`;
    if (role) query += `&role=${role}`;

    try {
        const response = await apiCall(query);
        const users = response.data || [];
        
        document.getElementById('usersTableBody').innerHTML = users.map((user, index) => `
            <tr>
                <td>${(page - 1) * 20 + index + 1}</td>
                <td><strong>${user.username}</strong></td>
                <td>${user.email}</td>
                <td>${user.full_name || '-'}</td>
                <td>
                    <span class="badge bg-${user.role === 'admin' ? 'danger' : user.role === 'agent' ? 'warning' : 'info'}">
                        ${user.role === 'admin' ? 'أدمن' : user.role === 'agent' ? 'وكيل' : 'مستخدم'}
                    </span>
                </td>
                <td>
                    <span class="badge bg-${user.is_active ? 'success' : 'secondary'}">
                        ${user.is_active ? 'نشط' : 'غير نشط'}
                    </span>
                </td>
                <td>${user.last_login_at ? new Date(user.last_login_at).toLocaleString('ar') : '-'}</td>
                <td>
                    <button class="btn btn-sm btn-${user.is_active ? 'warning' : 'success'}" 
                            onclick="toggleUser(${user.id})" title="${user.is_active ? 'إلغاء تفعيل' : 'تفعيل'}">
                        <i class="fas fa-${user.is_active ? 'ban' : 'check'}"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteUser(${user.id})" title="حذف">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('') || '<tr><td colspan="8" class="text-center">لا توجد مستخدمين</td></tr>';

    } catch (error) {
        console.error(error);
    }
}

function searchUsers() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadUsers(1), 300);
}

document.getElementById('userForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;

    try {
        const response = await apiCall('/users', 'POST', {
            username: formData.get('username'),
            email: formData.get('email'),
            full_name: formData.get('full_name'),
            phone: formData.get('phone'),
            role: formData.get('role'),
            password: formData.get('password'),
            password_confirmation: formData.get('password_confirmation')
        });

        if (response.user?.id) {
            Swal.fire('تم', 'تم إضافة المستخدم بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
            this.reset();
            loadUsers();
        }
    } catch (error) {
        Swal.fire('خطأ', error.message || 'فشل إضافة المستخدم', 'error');
    }

    btn.disabled = false;
});

async function toggleUser(id) {
    try {
        await apiCall(`/users/${id}/toggle-active`, 'POST');
        Swal.fire('تم', 'تم تغيير الحالة', 'success');
        loadUsers();
    } catch (error) {
        Swal.fire('خطأ', 'فشل تغيير الحالة', 'error');
    }
}

async function deleteUser(id) {
    const result = await Swal.fire({
        title: 'حذف المستخدم',
        text: 'هل أنت متأكد من حذف هذا المستخدم؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'حذف',
        cancelButtonText: 'إلغاء'
    });

    if (result.isConfirmed) {
        try {
            await apiCall(`/users/${id}`, 'DELETE');
            Swal.fire('تم', 'تم حذف المستخدم', 'success');
            loadUsers();
        } catch (error) {
            Swal.fire('خطأ', 'فشل حذف المستخدم', 'error');
        }
    }
}

loadUsers();
</script>
@endpush