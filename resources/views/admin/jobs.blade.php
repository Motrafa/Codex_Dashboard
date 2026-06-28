@extends('layouts.admin')

@section('content')
@php
    $token = session('admin_token');
@endphp

<div class="card">
    <div class="card-header">
        <h3>📢 قائمة الإعلانات</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" id="searchInput" placeholder="🔍 بحث بالعنوان..." style="padding: 8px 15px; border: 1px solid #ddd; border-radius: 8px; width: 250px;">
            <button class="btn btn-primary" onclick="searchJobs()">🔍 بحث</button>
        </div>
    </div>
    <div id="jobsList">
        <div class="loading">⏳ جاري التحميل...</div>
    </div>
    <div id="pagination" style="margin-top: 20px; text-align: center;"></div>
</div>

<!-- Toast -->
<div id="toast" style="position:fixed; bottom:20px; right:20px; background:#333; color:white; padding:12px 20px; border-radius:8px; display:none; z-index:2000;"></div>

<!-- Modal تعديل إعلان -->
<div id="editJobModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; padding:25px; border-radius:20px; width:90%; max-width:550px;">
        <h3 style="margin-bottom:20px;">✏️ تعديل الإعلان</h3>
        <form id="editJobForm">
            <input type="hidden" id="editId">
            <div class="form-group"><label>عنوان الإعلان</label><input type="text" id="editTitle" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>الوصف</label><textarea id="editDescription" rows="3" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></textarea></div>
            <div class="form-group"><label>اسم الشركة</label><input type="text" id="editCompany" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>الموقع</label><input type="text" id="editLocation" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>نوع الوظيفة</label>
                <select id="editType" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                    <option value="full_time">دوام كامل</option>
                    <option value="part_time">دوام جزئي</option>
                    <option value="remote">عن بعد</option>
                    <option value="freelance">حر</option>
                    <option value="internship">تدريب</option>
                </select>
            </div>
            <div class="form-group"><label>الحالة</label>
                <select id="editStatus" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                    <option value="open">منشور</option>
                    <option value="closed">مغلق</option>
                    <option value="cancelled">ملغي</option>
                </select>
            </div>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
                <button type="button" class="btn btn-danger" onclick="closeEditModal()">❌ إلغاء</button>
            </div>
        </form>
    </div>
</div>

<script>
const API_URL = 'http://127.0.0.1:8000/api';
let TOKEN = '{{ $token }}';
let currentPage = 1;
let currentSearch = '';
let totalPages = 1;
let jobsData = [];

function showToast(msg, type='success') {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.style.backgroundColor = type === 'success' ? '#16a34a' : '#dc2626';
    toast.style.display = 'block';
    setTimeout(() => toast.style.display = 'none', 3000);
}

async function loadJobs() {
    if (!TOKEN) {
        document.getElementById('jobsList').innerHTML = '<div class="alert-error">❌ يرجى تسجيل الدخول</div>';
        return;
    }
    
    document.getElementById('jobsList').innerHTML = '<div class="loading">⏳ جاري التحميل...</div>';
    
    try {
        let url = `${API_URL}/jobs?page=${currentPage}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        
        const response = await fetch(url, {
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            jobsData = data.data?.data || data.data || [];
            const pagination = data.pagination || { current_page: 1, last_page: 1 };
            totalPages = pagination.last_page;
            
            if (jobsData.length === 0) {
                document.getElementById('jobsList').innerHTML = `
                    <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 16px;">
                        <div style="font-size: 64px; margin-bottom: 15px;">📢</div>
                        <h3 style="color: #6B7280;">لا توجد إعلانات</h3>
                        <p style="color: #9CA3AF; margin-top: 10px;">سيتم عرض الإعلانات عند نشرها من قبل الشركات</p>
                    </div>
                `;
                document.getElementById('pagination').innerHTML = '';
                return;
            }
            
            renderJobsTable();
            renderPagination(pagination.current_page);
        } else {
            document.getElementById('jobsList').innerHTML = '<div class="alert-error">⚠️ خطأ في تحميل البيانات</div>';
        }
    } catch(e) {
        console.error('Error:', e);
        document.getElementById('jobsList').innerHTML = '<div class="alert-error">⚠️ خطأ في الاتصال بالخادم</div>';
    }
}

function renderJobsTable() {
    let html = `<div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th><th>العنوان</th><th>الشركة</th><th>الموقع</th><th>النوع</th><th>الحالة</th><th>تاريخ النشر</th><th>إجراءات</th>
                </tr>
            </thead>
            <tbody>`;
    
    jobsData.forEach((job, index) => {
        const statusClass = job.status === 'open' ? 'badge-success' : (job.status === 'closed' ? 'badge-warning' : 'badge-danger');
        const statusText = job.status === 'open' ? 'منشور' : (job.status === 'closed' ? 'مغلق' : 'ملغي');
        
        html += `<tr>
            <td>${(currentPage-1)*20 + index + 1}</td>
            <td><strong>${escapeHtml(job.name_job)}</strong><br><small>${escapeHtml((job.description || '').substring(0, 40))}</small></td>
            <td>${escapeHtml(job.company_name || '-')}</td>
            <td>${escapeHtml(job.location || 'عن بعد')}</td>
            <td><span class="badge badge-info">${job.job_type}</span></td>
            <td><span class="badge ${statusClass}">${statusText}</span></td>
            <td>${new Date(job.created_at).toLocaleDateString('ar-EG')}</td>
            <td>
                <button class="btn btn-warning btn-sm" onclick="openEditModal(${job.id_job})" style="margin-left:5px;">✏️ تعديل</button>
                <button class="btn btn-danger btn-sm" onclick="deleteJob(${job.id_job})">🗑️ حذف</button>
            </td>
        </tr>`;
    });
    
    html += `</tbody>
        </table>
    </div>`;
    document.getElementById('jobsList').innerHTML = html;
}

function renderPagination(current) {
    if (totalPages <= 1) {
        document.getElementById('pagination').innerHTML = '';
        return;
    }
    
    let html = '';
    for (let i = 1; i <= totalPages; i++) {
        html += `<button onclick="goToPage(${i})" style="padding: 6px 12px; margin: 0 3px; background: ${i === current ? '#5DB1DF' : '#e5e7eb'}; color: ${i === current ? 'white' : '#333'}; border: none; border-radius: 6px; cursor: pointer;">${i}</button>`;
    }
    document.getElementById('pagination').innerHTML = html;
}

function goToPage(page) {
    currentPage = page;
    loadJobs();
}

function searchJobs() {
    currentSearch = document.getElementById('searchInput').value;
    currentPage = 1;
    loadJobs();
}

// ========== تعديل إعلان ==========
function openEditModal(id) {
    const job = jobsData.find(j => j.id_job === id);
    if (!job) return;
    
    document.getElementById('editId').value = job.id_job;
    document.getElementById('editTitle').value = job.name_job;
    document.getElementById('editDescription').value = job.description || '';
    document.getElementById('editCompany').value = job.company_name || '';
    document.getElementById('editLocation').value = job.location || '';
    document.getElementById('editType').value = job.job_type || 'full_time';
    document.getElementById('editStatus').value = job.status || 'open';
    
    document.getElementById('editJobModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editJobModal').style.display = 'none';
}

document.getElementById('editJobForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const id = document.getElementById('editId').value;
    const data = {
        name_job: document.getElementById('editTitle').value,
        description: document.getElementById('editDescription').value,
        company_name: document.getElementById('editCompany').value,
        location: document.getElementById('editLocation').value,
        job_type: document.getElementById('editType').value,
        status: document.getElementById('editStatus').value
    };
    
    try {
        const response = await fetch(`${API_URL}/jobs/${id}`, {
            method: 'PUT',
            headers: {
                'Authorization': `Bearer ${TOKEN}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('✅ تم تحديث الإعلان بنجاح');
            closeEditModal();
            loadJobs();
        } else {
            showToast('❌ فشل التحديث: ' + (result.message || 'خطأ غير معروف'), 'error');
        }
    } catch(e) {
        console.error('Update error:', e);
        showToast('❌ حدث خطأ في الاتصال', 'error');
    }
});

// ========== حذف إعلان ==========
async function deleteJob(id) {
    if (!confirm('⚠️ هل أنت متأكد من حذف هذا الإعلان؟')) return;
    
    try {
        const response = await fetch(`${API_URL}/jobs/${id}`, {
            method: 'DELETE',
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            showToast('✅ تم الحذف بنجاح');
            loadJobs();
        } else {
            showToast('❌ فشل الحذف: ' + (data.message || 'خطأ غير معروف'), 'error');
        }
    } catch(e) {
        console.error('Delete error:', e);
        showToast('❌ حدث خطأ في الاتصال', 'error');
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchJobs();
});

loadJobs();
</script>
@endsection