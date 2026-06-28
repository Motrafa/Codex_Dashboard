@extends('layouts.admin')

@section('content')
@php
    $token = session('admin_token');
@endphp

<div class="card">
    <div class="card-header">
        <h3>🏢 إدارة الشركات</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" id="searchInput" placeholder="🔍 بحث بالاسم أو البريد أو الهاتف..." style="padding: 8px 15px; border: 1px solid #ddd; border-radius: 8px; width: 280px;">
            <button class="btn btn-primary" onclick="searchCompanies()">🔍 بحث</button>
            <button class="btn btn-primary" onclick="clearSearch()">🗑️ إلغاء البحث</button>
            <button class="btn btn-primary" onclick="openAddModal()">+ إضافة شركة</button>
        </div>
    </div>
    <div id="companiesList">
        <div class="loading">⏳ جاري التحميل...</div>
    </div>
    <div id="pagination" style="margin-top: 20px; text-align: center;"></div>
</div>

<!-- Toast Notifications -->
<div id="toast" style="position: fixed; bottom: 20px; right: 20px; background: #333; color: white; padding: 12px 20px; border-radius: 8px; display: none; z-index: 2000;"></div>

<!-- Modal إضافة شركة -->
<div id="addCompanyModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; padding:25px; border-radius:20px; width:90%; max-width:500px;">
        <h3 style="margin-bottom:20px;">➕ إضافة شركة جديدة</h3>
        <form id="addCompanyForm">
            <div class="form-group"><label>اسم الشركة <span style="color:red;">*</span></label><input type="text" id="addName" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>البريد الإلكتروني <span style="color:red;">*</span></label><input type="email" id="addEmail" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>رقم الهاتف <span style="color:red;">*</span></label><input type="tel" id="addPhone" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>كلمة المرور <span style="color:red;">*</span></label><input type="password" id="addPassword" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>تأكيد كلمة المرور <span style="color:red;">*</span></label><input type="password" id="addPasswordConfirmation" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>رخصة الشركة</label><input type="text" id="addLicense" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>وصف الشركة</label><textarea id="addDescription" rows="3" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></textarea></div>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" class="btn btn-primary">✅ إضافة</button>
                <button type="button" class="btn btn-danger" onclick="closeAddModal()">❌ إلغاء</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal تعديل شركة -->
<div id="editCompanyModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; padding:25px; border-radius:20px; width:90%; max-width:500px;">
        <h3 style="margin-bottom:20px;">✏️ تعديل بيانات الشركة</h3>
        <form id="editCompanyForm">
            <input type="hidden" id="editId">
            <div class="form-group"><label>اسم الشركة</label><input type="text" id="editName" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>البريد الإلكتروني</label><input type="email" id="editEmail" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>رقم الهاتف</label><input type="tel" id="editPhone" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>رخصة الشركة</label><input type="text" id="editLicense" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>وصف الشركة</label><textarea id="editDescription" rows="3" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></textarea></div>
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
let allCompanies = [];
let filteredCompanies = [];
let currentPage = 1;
const itemsPerPage = 10;

// تسجيل الدخول التلقائي
if (!TOKEN) {
    (async function() {
        try {
            const response = await fetch(`${API_URL}/login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: 'maram@admin.com', password: '123456' })
            });
            const data = await response.json();
            if (data.token) {
                localStorage.setItem('admin_token', data.token);
                TOKEN = data.token;
                location.reload();
            }
        } catch(e) { console.error(e); }
    })();
}

function showToast(msg, type='success') {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.style.backgroundColor = type === 'success' ? '#16a34a' : '#dc2626';
    toast.style.display = 'block';
    setTimeout(() => toast.style.display = 'none', 3000);
}

// جلب جميع الشركات
async function loadCompanies() {
    if (!TOKEN) {
        document.getElementById('companiesList').innerHTML = '<div class="alert-error">❌ يرجى تسجيل الدخول</div>';
        return;
    }
    
    document.getElementById('companiesList').innerHTML = '<div class="loading">⏳ جاري التحميل...</div>';
    
    try {
        const response = await fetch(`${API_URL}/users?type=company`, {
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            allCompanies = data.data || [];
            filteredCompanies = [...allCompanies];
            renderCompanies();
        } else {
            document.getElementById('companiesList').innerHTML = '<div class="alert-error">⚠️ خطأ في تحميل البيانات</div>';
        }
    } catch(e) {
        console.error(e);
        document.getElementById('companiesList').innerHTML = '<div class="alert-error">⚠️ خطأ في الاتصال</div>';
    }
}

// دالة البحث
function searchCompanies() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
    
    if (searchTerm === '') {
        filteredCompanies = [...allCompanies];
    } else {
        filteredCompanies = allCompanies.filter(company => 
            (company.name && company.name.toLowerCase().includes(searchTerm)) ||
            (company.email && company.email.toLowerCase().includes(searchTerm)) ||
            (company.phone && company.phone.toLowerCase().includes(searchTerm))
        );
    }
    
    currentPage = 1;
    renderCompanies();
    
    if (filteredCompanies.length === 0) {
        showToast('❌ لا توجد نتائج مطابقة للبحث', 'error');
    } else {
        showToast(`✅ تم العثور على ${filteredCompanies.length} شركة`, 'success');
    }
}

// إلغاء البحث
function clearSearch() {
    document.getElementById('searchInput').value = '';
    filteredCompanies = [...allCompanies];
    currentPage = 1;
    renderCompanies();
    showToast('🗑️ تم إلغاء البحث', 'success');
}

// عرض الشركات مع ترقيم الصفحات
function renderCompanies() {
    const totalPages = Math.ceil(filteredCompanies.length / itemsPerPage);
    const start = (currentPage - 1) * itemsPerPage;
    const paginatedCompanies = filteredCompanies.slice(start, start + itemsPerPage);
    
    if (filteredCompanies.length === 0) {
        document.getElementById('companiesList').innerHTML = `
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 16px;">
                <div style="font-size: 64px;">🏢</div>
                <h3 style="color: #6B7280;">لا توجد شركات</h3>
                <p style="color: #9CA3AF;">انقر على "إضافة شركة" لإضافة شركة جديدة</p>
            </div>
        `;
        document.getElementById('pagination').innerHTML = '';
        return;
    }
    
    let html = `<div class="table-container"><table class="data-table" style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">#</th>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">اسم الشركة</th>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">البريد</th>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">الهاتف</th>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">الرخصة</th>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">الحالة</th>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">التاريخ</th>
                <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">إجراءات</th>
            </tr>
        </thead>
        <tbody>`;
    
    paginatedCompanies.forEach((company, index) => {
        html += `<tr>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${start + index + 1}</td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">
                <strong>${escapeHtml(company.name)}</strong><br>
                <small style="color:#666;">${escapeHtml((company.company_description || '').substring(0, 40))}</small>
            </td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${escapeHtml(company.email)}</small></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${escapeHtml(company.phone)}</small></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${escapeHtml(company.company_license || '-')}</small></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;"><span class="badge badge-success">نشط</span></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${new Date(company.created_at).toLocaleDateString('ar-EG')}</td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">
                <button class="btn btn-warning btn-sm" onclick="openEditModal(${company.user_id})" style="margin-left:5px;">✏️ تعديل</button>
                <button class="btn btn-danger btn-sm" onclick="deleteCompany(${company.user_id})">🗑️ حذف</button>
            </td>
        </tr>`;
    });
    
    html += `</tbody>
        </table>
    </div>`;
    document.getElementById('companiesList').innerHTML = html;
    
    // Pagination
    if (totalPages > 1) {
        let paginationHtml = '';
        paginationHtml += `<button onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} style="padding:6px 12px; margin:2px; background:#ddd; border:none; border-radius:6px; cursor:pointer;">« السابق</button>`;
        for (let i = 1; i <= totalPages; i++) {
            paginationHtml += `<button onclick="goToPage(${i})" style="padding:6px 12px; margin:2px; background:${i === currentPage ? '#5DB1DF' : '#ddd'}; color:${i === currentPage ? 'white' : 'black'}; border:none; border-radius:6px; cursor:pointer;">${i}</button>`;
        }
        paginationHtml += `<button onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} style="padding:6px 12px; margin:2px; background:#ddd; border:none; border-radius:6px; cursor:pointer;">التالي »</button>`;
        document.getElementById('pagination').innerHTML = paginationHtml;
    } else {
        document.getElementById('pagination').innerHTML = '';
    }
}

function goToPage(page) {
    currentPage = page;
    renderCompanies();
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ========== إضافة شركة ==========
function openAddModal() { document.getElementById('addCompanyModal').style.display = 'flex'; }
function closeAddModal() { document.getElementById('addCompanyModal').style.display = 'none'; document.getElementById('addCompanyForm').reset(); }

document.getElementById('addCompanyForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const password = document.getElementById('addPassword').value;
    const passwordConfirmation = document.getElementById('addPasswordConfirmation').value;
    
    if (password !== passwordConfirmation) {
        showToast('❌ كلمة المرور غير متطابقة', 'error');
        return;
    }
    
    const data = {
        name: document.getElementById('addName').value,
        email: document.getElementById('addEmail').value,
        phone: document.getElementById('addPhone').value,
        password: password,
        password_confirmation: passwordConfirmation,
        company_name: document.getElementById('addName').value,
        company_license: document.getElementById('addLicense').value,
        company_description: document.getElementById('addDescription').value,
        type: 'company'
    };
    
    try {
        const response = await fetch(`${API_URL}/register`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('✅ تم إضافة الشركة بنجاح');
            closeAddModal();
            loadCompanies();
        } else {
            let msg = result.message || 'خطأ غير معروف';
            if (result.errors) msg = Object.values(result.errors).flat().join(', ');
            showToast('❌ فشل الإضافة: ' + msg, 'error');
        }
    } catch(e) { showToast('❌ خطأ في الاتصال', 'error'); }
});

// ========== تعديل شركة ==========
function openEditModal(id) {
    const company = allCompanies.find(c => c.user_id === id);
    if (!company) return;
    
    document.getElementById('editId').value = company.user_id;
    document.getElementById('editName').value = company.name;
    document.getElementById('editEmail').value = company.email;
    document.getElementById('editPhone').value = company.phone;
    document.getElementById('editLicense').value = company.company_license || '';
    document.getElementById('editDescription').value = company.company_description || '';
    document.getElementById('editCompanyModal').style.display = 'flex';
}

function closeEditModal() { document.getElementById('editCompanyModal').style.display = 'none'; }

document.getElementById('editCompanyForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('editId').value;
    const data = {
        name: document.getElementById('editName').value,
        email: document.getElementById('editEmail').value,
        phone: document.getElementById('editPhone').value,
        company_license: document.getElementById('editLicense').value,
        company_description: document.getElementById('editDescription').value
    };
    
    try {
        const response = await fetch(`${API_URL}/users/${id}`, {
            method: 'PUT',
            headers: { 'Authorization': `Bearer ${TOKEN}`, 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('✅ تم التحديث بنجاح');
            closeEditModal();
            loadCompanies();
        } else {
            showToast('❌ فشل التحديث: ' + (result.message || 'خطأ غير معروف'), 'error');
        }
    } catch(e) { showToast('❌ خطأ في الاتصال', 'error'); }
});

// ========== حذف شركة ==========
async function deleteCompany(id) {
    if (!confirm('⚠️ هل أنت متأكد من حذف هذه الشركة؟')) return;
    
    try {
        const response = await fetch(`${API_URL}/users/${id}`, {
            method: 'DELETE',
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            showToast('✅ تم الحذف بنجاح');
            loadCompanies();
        } else {
            showToast('❌ فشل الحذف: ' + (data.message || 'خطأ غير معروف'), 'error');
        }
    } catch(e) { showToast('❌ خطأ في الاتصال', 'error'); }
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchCompanies();
});

loadCompanies();
</script>
@endsection