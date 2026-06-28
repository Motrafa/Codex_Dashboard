@extends('layouts.admin')

@section('content')
@php
    $token = session('admin_token');
    $adminName = session('admin_name', 'Admin');
    $adminEmail = session('admin_email', 'admin@admin.com');
@endphp

<script>
    const sessionToken = '{{ $token }}';
    if (sessionToken && sessionToken !== '') {
        localStorage.setItem('admin_token', sessionToken);
    }
    localStorage.setItem('admin_name', '{{ $adminName }}');
    localStorage.setItem('admin_email', '{{ $adminEmail }}');
</script>

<div class="card">
    <div class="card-header">
        <h3>👥 قائمة المستخدمين</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" id="searchInput" placeholder="🔍 بحث بالاسم أو البريد أو الهاتف..." style="padding: 8px 15px; border: 1px solid #ddd; border-radius: 8px; width: 280px;">
            <button class="btn btn-primary" onclick="searchUsers()">🔍 بحث</button>
            <button class="btn btn-primary" onclick="clearSearch()">🗑️ إلغاء البحث</button>
            <button class="btn btn-primary" onclick="showAddUserModal()">+ إضافة مستخدم</button>
        </div>
    </div>
    <div id="usersList">
        <div class="loading">⏳ جاري التحميل...</div>
    </div>
    <div id="pagination" style="margin-top: 20px; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;"></div>
</div>

<!-- Toast Notifications -->
<div id="toast" style="position: fixed; bottom: 20px; right: 20px; background: #333; color: white; padding: 12px 20px; border-radius: 8px; display: none; z-index: 2000;"></div>

<!-- Modal لإضافة مستخدم -->
<div id="addUserModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000; overflow-y:auto;">
    <div style="background:white; padding:30px; border-radius:20px; width:90%; max-width:600px; margin:20px auto;">
        <h3 style="margin-bottom:20px;">➕ إضافة مستخدم جديد</h3>
        <form id="addUserForm">
            <div class="form-grid">
                <div class="form-group"><label>الاسم <span style="color:red;">*</span></label><input type="text" id="userName" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>البريد <span style="color:red;">*</span></label><input type="email" id="userEmail" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>الهاتف <span style="color:red;">*</span></label><input type="tel" id="userPhone" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>كلمة المرور <span style="color:red;">*</span></label><input type="password" id="userPassword" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>تأكيد <span style="color:red;">*</span></label><input type="password" id="userPasswordConfirmation" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>النوع</label>
                    <select id="userType" style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;">
                        <option value="coder">مبرمج</option>
                        <option value="company">شركة</option>
                        <option value="vendor">بائع</option>
                        <option value="consultant">مستشار</option>
                    </select>
                </div>
                <div class="form-group"><label>الحالة</label>
                    <select id="userStatus" style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;">
                        <option value="active">نشط</option>
                        <option value="inactive">غير نشط</option>
                    </select>
                </div>
            </div>
            <div style="display:flex; gap:15px; margin-top:25px;">
                <button type="submit" class="btn btn-primary">✅ إضافة</button>
                <button type="button" class="btn btn-danger" onclick="closeAddUserModal()">❌ إلغاء</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal لتعديل مستخدم -->
<div id="editUserModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000; overflow-y:auto;">
    <div style="background:white; padding:30px; border-radius:20px; width:90%; max-width:600px; margin:20px auto;">
        <h3 style="margin-bottom:20px;">✏️ تعديل بيانات المستخدم</h3>
        <form id="editUserForm">
            <input type="hidden" id="editUserId">
            <div class="form-grid">
                <div class="form-group"><label>الاسم</label><input type="text" id="editUserName" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>البريد</label><input type="email" id="editUserEmail" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>الهاتف</label><input type="tel" id="editUserPhone" required style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>كلمة المرور (اتركها فارغة لتثبيت)</label><input type="password" id="editUserPassword" style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>النوع</label>
                    <select id="editUserType" style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;">
                        <option value="coder">مبرمج</option>
                        <option value="company">شركة</option>
                        <option value="vendor">بائع</option>
                        <option value="consultant">مستشار</option>
                    </select>
                </div>
                <div class="form-group"><label>الحالة</label>
                    <select id="editUserStatus" style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;">
                        <option value="active">نشط</option>
                        <option value="inactive">غير نشط</option>
                    </select>
                </div>
            </div>
            <div style="display:flex; gap:15px; margin-top:25px;">
                <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
                <button type="button" class="btn btn-danger" onclick="closeEditUserModal()">❌ إلغاء</button>
            </div>
        </form>
    </div>
</div>

<script>
const API_URL = 'http://127.0.0.1:8000/api';
let TOKEN = localStorage.getItem('admin_token');
let allUsers = []; // تخزين جميع المستخدمين
let filteredUsers = []; // المستخدمين بعد التصفية
let currentPage = 1;
const itemsPerPage = 10;

console.log('Users Page - Token exists:', TOKEN ? '✅ Yes' : '❌ No');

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
        } catch(err) { console.error(err); }
    })();
}

function showToast(msg, type='success') {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.style.backgroundColor = type === 'success' ? '#16a34a' : '#dc2626';
    toast.style.display = 'block';
    setTimeout(() => toast.style.display = 'none', 3000);
}

// جلب جميع المستخدمين
async function loadAllUsers() {
    if (!TOKEN) return;
    
    document.getElementById('usersList').innerHTML = '<div class="loading">⏳ جاري التحميل...</div>';
    
    try {
        const response = await fetch(`${API_URL}/users`, {
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            allUsers = data.data || [];
            filteredUsers = [...allUsers];
            renderUsers();
        } else {
            document.getElementById('usersList').innerHTML = '<div class="alert-error">⚠️ خطأ في تحميل البيانات</div>';
        }
    } catch(e) {
        console.error('Error:', e);
        document.getElementById('usersList').innerHTML = '<div class="alert-error">⚠️ خطأ في الاتصال بالخادم</div>';
    }
}

// دالة البحث
function searchUsers() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
    
    if (searchTerm === '') {
        filteredUsers = [...allUsers];
    } else {
        filteredUsers = allUsers.filter(user => 
            (user.name && user.name.toLowerCase().includes(searchTerm)) ||
            (user.email && user.email.toLowerCase().includes(searchTerm)) ||
            (user.phone && user.phone.toLowerCase().includes(searchTerm))
        );
    }
    
    currentPage = 1;
    renderUsers();
    
    if (filteredUsers.length === 0) {
        showToast('❌ لا توجد نتائج مطابقة للبحث', 'error');
    } else {
        showToast(`✅ تم العثور على ${filteredUsers.length} نتيجة`, 'success');
    }
}

// إلغاء البحث
function clearSearch() {
    document.getElementById('searchInput').value = '';
    filteredUsers = [...allUsers];
    currentPage = 1;
    renderUsers();
    showToast('🗑️ تم إلغاء البحث', 'success');
}

// عرض المستخدمين مع ترقيم الصفحات
function renderUsers() {
    const totalPages = Math.ceil(filteredUsers.length / itemsPerPage);
    const start = (currentPage - 1) * itemsPerPage;
    const paginatedUsers = filteredUsers.slice(start, start + itemsPerPage);
    
    if (filteredUsers.length === 0) {
        document.getElementById('usersList').innerHTML = `
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 16px;">
                <div style="font-size: 64px; margin-bottom: 15px;">👥</div>
                <h3 style="color: #6B7280;">لا توجد مستخدمين</h3>
                <p style="color: #9CA3AF; margin-top: 10px;">يمكنك إضافة مستخدم جديد من خلال زر "إضافة مستخدم"</p>
            </div>
        `;
        document.getElementById('pagination').innerHTML = '';
        return;
    }
    
    let html = `<div class="table-container">
        <table class="data-table" style="width:100%; border-collapse:collapse;">
            <thead>
                <tr>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">#</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">الاسم</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">البريد</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">الهاتف</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">النوع</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">الحالة</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">إجراءات</th>
                </tr>
            </thead>
            <tbody>`;
    
    paginatedUsers.forEach((user, index) => {
        html += `<tr>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${start + index + 1}</td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">
                <strong>${escapeHtml(user.name || '-')}</strong>
                ${user.bio ? `<br><small style="color:#666;">${escapeHtml(user.bio.substring(0, 30))}...</small>` : ''}
            </td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${escapeHtml(user.email || '-')}</td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${escapeHtml(user.phone || '-')}</td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;"><span class="badge badge-info">${user.type || 'coder'}</span></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;"><span class="badge ${user.status === 'active' ? 'badge-success' : 'badge-warning'}">${user.status === 'active' ? 'نشط' : 'غير نشط'}</span></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">
                <button class="btn btn-warning btn-sm" onclick="editUser(${user.user_id})" style="margin-left:5px;">✏️ تعديل</button>
                <button class="btn btn-danger btn-sm" onclick="deleteUser(${user.user_id})">🗑️ حذف</button>
            </td>
        </tr>`;
    });
    
    html += `</tbody>
        </table>
    </div>`;
    document.getElementById('usersList').innerHTML = html;
    
    // Pagination
    if (totalPages > 1) {
        let paginationHtml = '';
        paginationHtml += `<button onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} style="padding:6px 12px; margin:2px; background:#ddd; border:none; border-radius:5px; cursor:pointer;">« السابق</button>`;
        for (let i = 1; i <= totalPages; i++) {
            paginationHtml += `<button onclick="goToPage(${i})" style="padding:6px 12px; margin:2px; background:${i === currentPage ? '#5DB1DF' : '#ddd'}; color:${i === currentPage ? 'white' : 'black'}; border:none; border-radius:5px; cursor:pointer;">${i}</button>`;
        }
        paginationHtml += `<button onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} style="padding:6px 12px; margin:2px; background:#ddd; border:none; border-radius:5px; cursor:pointer;">التالي »</button>`;
        document.getElementById('pagination').innerHTML = paginationHtml;
    } else {
        document.getElementById('pagination').innerHTML = '';
    }
}

function goToPage(page) {
    currentPage = page;
    renderUsers();
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ========== دوال التعديل والحذف والإضافة (نفس ما كانت) ==========
async function editUser(id) {
    if (!TOKEN) return;
    try {
        const response = await fetch(`${API_URL}/users/${id}`, { headers: { 'Authorization': `Bearer ${TOKEN}` } });
        const data = await response.json();
        if (data.success) {
            const user = data.data;
            document.getElementById('editUserId').value = user.user_id;
            document.getElementById('editUserName').value = user.name;
            document.getElementById('editUserEmail').value = user.email;
            document.getElementById('editUserPhone').value = user.phone;
            document.getElementById('editUserType').value = user.type || 'coder';
            document.getElementById('editUserStatus').value = user.status || 'active';
            document.getElementById('editUserPassword').value = '';
            document.getElementById('editUserModal').style.display = 'flex';
        }
    } catch(e) { showToast('خطأ في التحميل', 'error'); }
}

document.getElementById('editUserForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('editUserId').value;
    const data = {
        name: document.getElementById('editUserName').value,
        email: document.getElementById('editUserEmail').value,
        phone: document.getElementById('editUserPhone').value,
        type: document.getElementById('editUserType').value,
        status: document.getElementById('editUserStatus').value
    };
    const password = document.getElementById('editUserPassword').value;
    if (password) data.password = password;
    
    try {
        const response = await fetch(`${API_URL}/users/${id}`, {
            method: 'PUT',
            headers: { 'Authorization': `Bearer ${TOKEN}`, 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            showToast('✅ تم التحديث');
            closeEditUserModal();
            loadAllUsers();
        } else {
            showToast('❌ فشل التحديث', 'error');
        }
    } catch(e) { showToast('❌ خطأ', 'error'); }
});

function closeEditUserModal() { document.getElementById('editUserModal').style.display = 'none'; }
function showAddUserModal() { document.getElementById('addUserModal').style.display = 'flex'; }
function closeAddUserModal() { document.getElementById('addUserModal').style.display = 'none'; document.getElementById('addUserForm').reset(); }

document.getElementById('addUserForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (document.getElementById('userPassword').value !== document.getElementById('userPasswordConfirmation').value) {
        showToast('❌ كلمة المرور غير متطابقة', 'error'); return;
    }
    const data = {
        name: document.getElementById('userName').value,
        email: document.getElementById('userEmail').value,
        phone: document.getElementById('userPhone').value,
        password: document.getElementById('userPassword').value,
        password_confirmation: document.getElementById('userPasswordConfirmation').value,
        type: document.getElementById('userType').value,
        status: document.getElementById('userStatus').value
    };
    try {
        const response = await fetch(`${API_URL}/register`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.success) {
            showToast('✅ تم الإضافة');
            closeAddUserModal();
            loadAllUsers();
        } else {
            let errorMsg = '❌ فشل الإضافة: ';
            if (result.errors) errorMsg += Object.values(result.errors).flat().join(', ');
            else if (result.message) errorMsg += result.message;
            else errorMsg += 'خطأ غير معروف';
            showToast(errorMsg, 'error');
        }
    } catch(e) { showToast('❌ خطأ', 'error'); }
});

async function deleteUser(id) {
    if (!confirm('⚠️ هل أنت متأكد من حذف هذا المستخدم؟')) return;
    try {
        const response = await fetch(`${API_URL}/users/${id}`, {
            method: 'DELETE',
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        if (data.success) {
            showToast('✅ تم الحذف');
            loadAllUsers();
        } else {
            showToast('❌ فشل الحذف', 'error');
        }
    } catch(e) { showToast('❌ خطأ', 'error'); }
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchUsers();
});

loadAllUsers();
</script>
@endsection