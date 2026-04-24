@extends('layouts.master')

@section('title', 'إدارة الردود الذكية')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="fas fa-magic"></i> إدارة الردود الذكية</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#intentModal">
                <i class="fas fa-plus"></i> رد جديد
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>الكلمات المفتاحية</th>
                            <th>الرد</th>
                            <th>الأولوية</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="intentsTableBody">
                        <tr><td colspan="6" class="text-center">جاري التحميل...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="intentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة رد ذكي</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="intentForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">اسم الرد</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الرابط المختصر</label>
                            <input type="text" class="form-control" name="slug" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الوصف</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">كلمات التدريب (كلمة أو جملة لكل سطر)</label>
                        <textarea class="form-control" name="training_phrases" rows="4" placeholder="مرحباً&#10;أهلاً&#10;السلام عليكم" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الرد</label>
                        <textarea class="form-control" name="response_template" rows="3" placeholder="أهلاً بك! كيف يمكنني مساعدتك؟" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">نوع الرد</label>
                            <select class="form-select" name="response_type">
                                <option value="text">نص</option>
                                <option value="buttons">أزرار</option>
                                <option value="carousel">كاروسيل</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الأولوية</label>
                            <input type="number" class="form-control" name="priority" value="0" min="0">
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
const botId = {{ $botId }};

async function loadIntents() {
    try {
        const response = await apiCall(`/bots/${botId}/intents`);
        const intents = response.data || [];
        
        document.getElementById('intentsTableBody').innerHTML = intents.map(intent => `
            <tr>
                <td><strong>${intent.name}</strong></td>
                <td><small>${(intent.training_phrases || []).slice(0, 2).join(', ')}...</small></td>
                <td>${intent.response_template?.substring(0, 50)}...</td>
                <td><span class="badge bg-info">${intent.priority}</span></td>
                <td>
                    <span class="badge bg-${intent.is_active ? 'success' : 'secondary'}">
                        ${intent.is_active ? 'نشط' : 'معطل'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-warning" onclick="editIntent(${intent.id})" title="تعديل">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteIntent(${intent.id})" title="حذف">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('') || '<tr><td colspan="6" class="text-center">لا توجد ردود</td></tr>';

    } catch (error) {
        console.error(error);
    }
}

document.getElementById('intentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button[type="submit"]');
    btn.disabled = true;

    const trainingPhrases = formData.get('training_phrases')
        .split('\n')
        .map(p => p.trim())
        .filter(p => p);

    try {
        const response = await apiCall(`/bots/${botId}/intents`, 'POST', {
            name: formData.get('name'),
            slug: formData.get('slug'),
            description: formData.get('description'),
            training_phrases: trainingPhrases,
            response_template: formData.get('response_template'),
            response_type: formData.get('response_type'),
            priority: parseInt(formData.get('priority'))
        });

        if (response.id) {
            Swal.fire('تم', 'تم حفظ الرد بنجاح', 'success');
            bootstrap.Modal.getInstance(document.getElementById('intentModal')).hide();
            this.reset();
            loadIntents();
        }
    } catch (error) {
        Swal.fire('خطأ', 'فشل حفظ الرد', 'error');
    }

    btn.disabled = false;
});

async function deleteIntent(id) {
    const result = await Swal.fire({
        title: 'حذف الرد',
        text: 'هل أنت متأكد من حذف هذا الرد؟',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'حذف',
        cancelButtonText: 'إلغاء'
    });

    if (result.isConfirmed) {
        try {
            await apiCall(`/intents/${id}`, 'DELETE');
            Swal.fire('تم', 'تم حذف الرد', 'success');
            loadIntents();
        } catch (error) {
            Swal.fire('خطأ', 'فشل حذف الرد', 'error');
        }
    }
}

loadIntents();
</script>
@endpush