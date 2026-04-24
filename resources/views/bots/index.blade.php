@extends('layouts.master')

@section('title', 'إدارة البوتات')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="fas fa-robot"></i> إدارة البوتات</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#botModal">
                <i class="fas fa-plus"></i> بوت جديد
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="botsTable">
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>الرابط</th>
                            <th>اللغة</th>
                            <th>الردود</th>
                            <th>المحادثات</th>
                            <th>الحالة</th>
                            <th>تاريخ الإنشاء</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="botsTableBody">
                        <tr><td colspan="8" class="text-center">جاري التحميل...</td></tr>
                    </tbody>
                </table>
            </div>
            <div id="pagination"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="botModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">بوت جديد</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="botForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">اسم البوت</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الرابط المختصر</label>
                        <input type="text" class="form-control" name="slug" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوصف</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">اللغة</label>
                            <select class="form-select" name="default_language">
                                <option value="ar">العربية</option>
                                <option value="en">English</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">المنطقة الزمنية</label>
                            <select class="form-select" name="timezone">
                                <option value="Asia/Riyadh">الرياض</option>
                                <option value="Africa/Cairo">القاهرة</option>
                                <option value="Asia/Dubai">دبي</option>
                            </select>
                        </div>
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

async function loadBots(page = 1) {
    try {
        const response = await apiCall(`/bots?page=${page}`);
        const bots = response.data || [];
        
        document.getElementById('botsTableBody').innerHTML = bots.map(bot => `
            <tr>
                <td><strong>${bot.name}</strong></td>
                <td><code>${bot.slug}</code></td>
                <td>${bot.default_language === 'ar' ? 'العربية' : 'English'}</td>
                <td><span class="badge bg-info">${bot.intents_count || 0}</span></td>
                <td><span class="badge bg-primary">${bot.chats_count || 0}</span></td>
                <td>
                    <span class="badge bg-${bot.is_active ? 'success' : 'secondary'}">
                        ${bot.is_active ? 'نشط' : 'غير نشط'}
                    </span>
                </td>
                <td>${new Date(bot.created_at).toLocaleDateString('ar')}</td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="viewBot(${bot.id})" title="عرض">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-warning" onclick="editBot(${bot.id})" title="تعديل">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteBot(${bot.id})" title="حذف">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('') || '<tr><td colspan="8" class="text-center">لا توجد بوتات</td></tr>';

    } catch (error) {
        console.error(error);
    }
}

document.getElementById('botForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;

    try {
        const response = await apiCall('/bots', 'POST', {
            name: formData.get('name'),
            slug: formData.get('slug'),
            description: formData.get('description'),
            default_language: formData.get('default_language'),
            timezone: formData.get('timezone')
        });

        if (response.id) {
            Swal.fire('تم', 'تم حفظ البوت بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('botModal')).hide();
            this.reset();
            loadBots();
        }
    } catch (error) {
        Swal.fire('خطأ', 'فشل حفظ البوت', 'error');
    }

    btn.disabled = false;
});

async function deleteBot(id) {
    const result = await Swal.fire({
        title: 'حذف البوت',
        text: 'هل أنت متأكد من حذف هذا البوت؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'حذف',
        cancelButtonText: 'إلغاء'
    });

    if (result.isConfirmed) {
        try {
            await apiCall(`/bots/${id}`, 'DELETE');
            Swal.fire('تم', 'تم حذف البوت', 'success');
            loadBots();
        } catch (error) {
            Swal.fire('خطأ', 'فشل حذف البوت', 'error');
        }
    }
}

loadBots();
</script>
@endpush