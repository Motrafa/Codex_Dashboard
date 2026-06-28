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
        <h3>📦 قائمة الطلبات</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" id="searchInput" placeholder="🔍 بحث برقم الطلب أو اسم العميل..." style="padding: 8px 15px; border: 1px solid #ddd; border-radius: 8px; width: 280px;">
            <button class="btn btn-primary" onclick="searchOrders()">🔍 بحث</button>
            <button class="btn btn-primary" onclick="clearSearch()">🗑️ إلغاء البحث</button>
            <button class="btn btn-primary" onclick="refreshOrders()">🔄 تحديث</button>
        </div>
    </div>
    <div id="ordersList">
        <div class="loading">⏳ جاري التحميل...</div>
    </div>
    <div id="pagination" style="margin-top: 20px; text-align: center;"></div>
</div>

<!-- Toast -->
<div id="toast" style="position: fixed; bottom: 20px; right: 20px; background: #333; color: white; padding: 12px 20px; border-radius: 8px; display: none; z-index: 2000;"></div>

<!-- Modal تفاصيل الطلب -->
<div id="orderModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; border-radius:20px; width:90%; max-width:700px; max-height:85vh; overflow-y:auto; padding:25px;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:15px; border-bottom:1px solid #e5e7eb; margin-bottom:20px;">
            <h3 style="color:#1f2937;">📋 تفاصيل الطلب</h3>
            <button onclick="closeModal()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
        </div>
        <div id="orderDetails"></div>
        <div style="text-align:center; margin-top:20px;">
            <button class="btn btn-primary" onclick="closeModal()">إغلاق</button>
        </div>
    </div>
</div>

<script>
// ========== التكوينات الأساسية ==========
const API_URL = 'http://127.0.0.1:8000/api';
let TOKEN = localStorage.getItem('admin_token');
let allOrders = [];
let filteredOrders = [];
let currentPage = 1;
const itemsPerPage = 10;

console.log('Orders Page - Token exists:', TOKEN ? '✅ Yes' : '❌ No');

// ========== تسجيل الدخول التلقائي ==========
if (!TOKEN) {
    (async function() {
        try {
            const response = await fetch(`${API_URL}/login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    email: 'maram@admin.com',
                    password: '123456'
                })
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

// ========== جلب الطلبات من API ==========
async function loadOrders() {
    if (!TOKEN) {
        document.getElementById('ordersList').innerHTML = '<div class="alert-error">❌ يرجى تسجيل الدخول</div>';
        return;
    }
    
    document.getElementById('ordersList').innerHTML = '<div class="loading">⏳ جاري التحميل...</div>';
    
    try {
        const response = await fetch(`${API_URL}/orders`, {
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            // استخراج الطلبات من الاستجابة
            allOrders = data.data?.data || data.data || [];
            filteredOrders = [...allOrders];
            renderOrders();
            console.log(`✅ تم تحميل ${allOrders.length} طلب`);
        } else {
            document.getElementById('ordersList').innerHTML = '<div class="alert-error">⚠️ ' + (data.message || 'خطأ في تحميل البيانات') + '</div>';
        }
    } catch(e) {
        console.error('Error:', e);
        document.getElementById('ordersList').innerHTML = '<div class="alert-error">⚠️ خطأ في الاتصال بالخادم</div>';
    }
}

// ========== عرض الطلبات في الجدول ==========
function renderOrders() {
    const start = (currentPage - 1) * itemsPerPage;
    const paginated = filteredOrders.slice(start, start + itemsPerPage);
    const totalPages = Math.ceil(filteredOrders.length / itemsPerPage);
    
    if (filteredOrders.length === 0) {
        document.getElementById('ordersList').innerHTML = `
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 16px;">
                <div style="font-size: 64px; margin-bottom: 15px;">📦</div>
                <h3 style="color: #6B7280;">لا توجد طلبات</h3>
                <p style="color: #9CA3AF; margin-top: 10px;">سيتم عرض الطلبات عند شراء المستخدمين</p>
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
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">رقم الطلب</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">العميل</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">المبلغ</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">طريقة الدفع</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">حالة الطلب</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">التاريخ</th>
                    <th style="padding:12px; text-align:right; background:#f8fafc; border-bottom:2px solid #e5e7eb;">إجراءات</th>
                </tr>
            </thead>
            <tbody>`;
    
    paginated.forEach((order, i) => {
        let statusClass = '';
        let statusText = '';
        
        switch(order.status) {
            case 'pending': statusClass = 'badge-warning'; statusText = '⏳ قيد الانتظار'; break;
            case 'processing': statusClass = 'badge-info'; statusText = '⚙️ قيد المعالجة'; break;
            case 'completed': statusClass = 'badge-success'; statusText = '✅ مكتمل'; break;
            case 'cancelled': statusClass = 'badge-danger'; statusText = '❌ ملغي'; break;
            default: statusClass = 'badge-warning'; statusText = order.status;
        }
        
        html += `<tr>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${start + i + 1}</td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;"><strong>${escapeHtml(order.order_number)}</strong></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">
                ${escapeHtml(order.customer_name)}<br>
                <small style="color:#666;">${escapeHtml(order.customer_email)}</small>
            </td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6; color:#16a34a; font-weight:bold;">${order.total} ر.س</small></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${order.payment_method || '-'}</small></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;"><span class="badge ${statusClass}">${statusText}</span></td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">${new Date(order.created_at).toLocaleDateString('ar-EG')}</td>
            <td style="padding:12px; border-bottom:1px solid #f3f4f6;">
                <button class="btn btn-primary btn-sm" onclick="viewOrder(${order.order_id})">👁️ عرض</button>
            </td>
        </tr>`;
    });
    
    html += `</tbody>
        </table>
    </div>`;
    document.getElementById('ordersList').innerHTML = html;
    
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
    renderOrders();
}

function refreshOrders() {
    loadOrders();
    showToast('🔄 تم تحديث البيانات', 'success');
}

// ========== البحث ==========
function searchOrders() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
    if (searchTerm === '') {
        filteredOrders = [...allOrders];
    } else {
        filteredOrders = allOrders.filter(order => 
            (order.order_number && order.order_number.toLowerCase().includes(searchTerm)) ||
            (order.customer_name && order.customer_name.toLowerCase().includes(searchTerm)) ||
            (order.customer_email && order.customer_email.toLowerCase().includes(searchTerm))
        );
    }
    currentPage = 1;
    renderOrders();
    
    if (filteredOrders.length === 0) {
        showToast('❌ لا توجد نتائج مطابقة للبحث', 'error');
    } else {
        showToast(`✅ تم العثور على ${filteredOrders.length} طلب`, 'success');
    }
}

function clearSearch() {
    document.getElementById('searchInput').value = '';
    filteredOrders = [...allOrders];
    currentPage = 1;
    renderOrders();
    showToast('🗑️ تم إلغاء البحث', 'success');
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ========== عرض تفاصيل الطلب ==========
async function viewOrder(orderId) {
    if (!TOKEN) return;
    
    try {
        const response = await fetch(`${API_URL}/orders/${orderId}`, {
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            const order = data.data;
            
            let statusText = '';
            switch(order.status) {
                case 'pending': statusText = '⏳ قيد الانتظار'; break;
                case 'processing': statusText = '⚙️ قيد المعالجة'; break;
                case 'completed': statusText = '✅ مكتمل'; break;
                case 'cancelled': statusText = '❌ ملغي'; break;
                default: statusText = order.status;
            }
            
            let itemsHtml = '<div style="margin-top:15px;"><h4>🛒 المنتجات</h4><table style="width:100%; border-collapse:collapse;"><thead>运转<th>المنتج</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead><tbody>';
            
            if (order.items && order.items.length > 0) {
                order.items.forEach(item => {
                    itemsHtml += `<tr>
                        <td style="padding:8px; border-bottom:1px solid #e5e7eb;">${escapeHtml(item.product_name)}</small></td>
                        <td style="padding:8px; border-bottom:1px solid #e5e7eb;">${item.quantity}</small></td>
                        <td style="padding:8px; border-bottom:1px solid #e5e7eb;">${item.unit_price} ر.س</small></td>
                        <td style="padding:8px; border-bottom:1px solid #e5e7eb;">${item.total_price} ر.س</small></td>
                    </tr>`;
                });
            } else {
                itemsHtml += '<tr><td colspan="4" style="text-align:center;">لا توجد منتجات</td></tr>';
            }
            itemsHtml += '</tbody>\\n</div>';
            
            let html = `
                <div style="margin-bottom:15px;">
                    <label style="display:block; font-weight:bold; margin-bottom:5px;">📦 رقم الطلب</label>
                    <div style="background:#f8fafc; padding:10px; border-radius:8px;">${escapeHtml(order.order_number)}</div>
                </div>
                <div style="margin-bottom:15px;">
                    <label style="display:block; font-weight:bold; margin-bottom:5px;">👤 معلومات العميل</label>
                    <div style="background:#f8fafc; padding:10px; border-radius:8px;">
                        <strong>${escapeHtml(order.customer_name)}</strong><br>
                        ${escapeHtml(order.customer_email)}<br>
                        ${escapeHtml(order.customer_phone)}
                    </div>
                </div>
                <div style="margin-bottom:15px;">
                    <label style="display:block; font-weight:bold; margin-bottom:5px;">📍 عنوان الشحن</label>
                    <div style="background:#f8fafc; padding:10px; border-radius:8px;">${escapeHtml(order.shipping_address) || 'غير محدد'}</div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                    <div>
                        <label style="display:block; font-weight:bold; margin-bottom:5px;">💰 المبالغ</label>
                        <div style="background:#f8fafc; padding:10px; border-radius:8px;">
                            المجموع: ${order.subtotal} ر.س<br>
                            الضريبة: ${order.tax} ر.س<br>
                            الشحن: ${order.shipping_cost} ر.س<br>
                            <strong>الإجمالي: ${order.total} ر.س</strong>
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-weight:bold; margin-bottom:5px;">📊 الحالة</label>
                        <div style="background:#f8fafc; padding:10px; border-radius:8px;">
                            حالة الطلب: ${statusText}<br>
                            طريقة الدفع: ${order.payment_method || 'غير محدد'}<br>
                            تاريخ الإنشاء: ${new Date(order.created_at).toLocaleString('ar-EG')}
                        </div>
                    </div>
                </div>
                ${itemsHtml}
            `;
            
            document.getElementById('orderDetails').innerHTML = html;
            document.getElementById('orderModal').style.display = 'flex';
        } else {
            showToast('❌ فشل تحميل تفاصيل الطلب', 'error');
        }
    } catch(e) {
        console.error('Error:', e);
        showToast('❌ خطأ في تحميل تفاصيل الطلب', 'error');
    }
}

function closeModal() {
    document.getElementById('orderModal').style.display = 'none';
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchOrders();
});

// تحميل الطلبات عند فتح الصفحة
if (TOKEN) {
    loadOrders();
} else {
    document.getElementById('ordersList').innerHTML = '<div class="alert-error">⚠️ يرجى تسجيل الدخول مرة أخرى</div>';
}

// تحديث الطلبات كل 30 ثانية
setInterval(() => {
    if (TOKEN) {
        loadOrders();
    }
}, 30000);
</script>
@endsection