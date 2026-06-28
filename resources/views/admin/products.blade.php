@extends('layouts.admin')

@section('content')
@php
    $token = session('admin_token');
    $adminName = session('admin_name', 'Admin');
    $adminEmail = session('admin_email', 'admin@admin.com');
@endphp

<script>
    // حفظ التوكن من الجلسة مباشرة
    const sessionToken = '{{ $token }}';
    if (sessionToken && sessionToken !== '') {
        localStorage.setItem('admin_token', sessionToken);
        console.log('✅ Token saved from session in Products page');
    }
    
    // حفظ معلومات المستخدم
    localStorage.setItem('admin_name', '{{ $adminName }}');
    localStorage.setItem('admin_email', '{{ $adminEmail }}');
</script>

<div class="card">
    <div class="card-header">
        <h3>🛒 قائمة المنتجات</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" id="searchInput" placeholder="🔍 بحث بالاسم أو الوصف..." value="{{ $search ?? '' }}" style="padding: 8px 15px; border: 1px solid #e2e8f0; border-radius: 8px; width: 250px;">
            <button class="btn btn-primary" onclick="searchProducts()">🔍 بحث</button>
            <button class="btn btn-primary" onclick="exportProducts()">📥 تصدير Excel</button>
        </div>
    </div>
    <div id="productsList">
        <div class="loading">⏳ جاري التحميل...</div>
    </div>
    <div id="pagination" style="margin-top: 20px; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;"></div>
</div>

<!-- Toast Notifications -->
<div id="toast" style="position: fixed; bottom: 20px; right: 20px; background: #333; color: white; padding: 12px 20px; border-radius: 8px; display: none; z-index: 2000; font-size: 14px;"></div>

<!-- Modal: تعديل منتج -->
<div id="editProductModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000; overflow-y:auto;">
    <div style="background:white; padding:25px; border-radius:20px; width:90%; max-width:650px; margin:20px auto;">
        <h3 style="margin-bottom:20px; color:#1e293b;">✏️ تعديل المنتج</h3>
        <form id="editProductForm">
            <input type="hidden" id="editProductId">
            <div class="form-grid" style="grid-template-columns: repeat(2,1fr); gap:15px;">
                <div class="form-group"><label>🏷️ اسم المنتج</label><input type="text" id="editProductName" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>💰 السعر</label><input type="number" id="editProductPrice" step="0.01" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>📦 الكمية</label><input type="number" id="editProductStock" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>🔖 التصنيف</label>
                    <select id="editProductCategory" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                        <option value="1">لوحات تحكم</option>
                        <option value="2">حساسات</option>
                        <option value="3">محركات</option>
                        <option value="4">وحدات عرض</option>
                    </select>
                </div>
                <div class="form-group"><label>📷 رابط الصورة</label><input type="url" id="editProductImage" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
                <div class="form-group"><label>📊 الحالة</label>
                    <select id="editProductStatus" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                        <option value="available">متوفر</option>
                        <option value="out_of_stock">نفد</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>📝 الوصف</label><textarea id="editProductDescription" rows="3" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></textarea></div>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" class="btn btn-primary">💾 حفظ التعديلات</button>
                <button type="button" class="btn btn-danger" onclick="closeEditProductModal()">❌ إلغاء</button>
            </div>
        </form>
    </div>
</div>

<script>
// ========== التكوينات الأساسية ==========
const API_URL = 'http://127.0.0.1:8000/api';

// جلب التوكن من localStorage
let TOKEN = localStorage.getItem('admin_token');

console.log('Products Page - Token exists:', TOKEN ? '✅ Yes' : '❌ No');

// إذا لم يكن هناك توكن، حاول تسجيل الدخول تلقائياً
if (!TOKEN) {
    console.log('🔄 No token, attempting auto-login...');
    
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
                console.log('✅ Auto-login successful');
                location.reload();
            } else {
                console.log('❌ Auto-login failed:', data.message);
            }
        } catch(err) {
            console.error('❌ Auto-login error:', err);
        }
    })();
}

let currentPage = {{ $currentPage ?? 1 }};
let currentSearch = '{{ $search ?? '' }}';

function showToast(msg, type='success') {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.style.backgroundColor = type === 'success' ? '#16a34a' : '#dc2626';
    toast.style.display = 'block';
    setTimeout(() => toast.style.display = 'none', 3000);
}

function searchProducts() { 
    currentSearch = document.getElementById('searchInput').value; 
    currentPage = 1; 
    loadProducts(); 
}

async function loadProducts() {
    if (!TOKEN) {
        showToast('❌ يرجى تسجيل الدخول مرة أخرى', 'error');
        document.getElementById('productsList').innerHTML = '<div class="alert-error">⚠️ يرجى تسجيل الدخول مرة أخرى</div>';
        return;
    }
    
    document.getElementById('productsList').innerHTML = '<div class="loading">⏳ جاري التحميل...</div>';
    
    try {
        let url = `${API_URL}/products?page=${currentPage}`;
        if (currentSearch) url += `&search=${encodeURIComponent(currentSearch)}`;
        
        const response = await fetch(url, { 
            headers: { 'Authorization': `Bearer ${TOKEN}` } 
        });
        const data = await response.json();
        
        if (data.success) {
            let products = data.data?.data || data.data || [];
            let pagination = data.pagination || { total: 0, current_page: 1, last_page: 1 };
            
            if (products.length === 0) {
                document.getElementById('productsList').innerHTML = `
                    <div class="alert-info" style="text-align: center; padding: 40px;">
                        📭 لا توجد منتجات
                    </div>
                `;
                document.getElementById('pagination').innerHTML = '';
                return;
            }
            
            let html = `<div class="table-container">`
                + `<tr><thead>`
                + `运转<th style="width:80px;">الصورة</th>`
                + `<th>اسم المنتج</th>`
                + `<th style="width:100px;">السعر</th>`
                + `<th style="width:80px;">الكمية</th>`
                + `<th style="width:120px;">التصنيف</th>`
                + `<th style="width:80px;">الحالة</th>`
                + `<th style="width:80px;">إجراءات</th>`
                + `</thead><tbody>`;
            
            products.forEach(p => {
                let imageHtml = p.image ? `<img src="${p.image}" style="width:50px; height:50px; object-fit:cover; border-radius:8px;" onerror="this.src='https://placehold.co/50x50?text=No+Image'">` : `<div style="width:50px; height:50px; background:#f0f2f5; border-radius:8px; display:flex; align-items:center; justify-content:center;">📷</div>`;
                
                let statusClass = p.status === 'available' ? 'badge-success' : 'badge-warning';
                let statusText = p.status === 'available' ? 'متوفر' : 'نفد';
                
                html += `<tr>
                    <td>${imageHtml}</td>
                    <td>
                        <strong>${escapeHtml(p.name)}</strong><br>
                        <small style="color:#666; font-size:11px;">${escapeHtml((p.description || '').substring(0, 50))}${(p.description || '').length > 50 ? '...' : ''}</small>
                    </td>
                    <td><span style="color:#16a34a; font-weight:bold;">${p.price} ر.س</span></td>
                    <td>${p.stock_quantity || 0}</td>
                    <td>${getCategoryName(p.category)}</td>
                    <td><span class="badge ${statusClass}">${statusText}</span></td>
                    <td>
                        <button class="btn btn-warning btn-sm" onclick="editProduct(${p.id})" style="margin-left:5px;">✏️ تعديل</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteProduct(${p.id})">🗑️ حذف</button>
                    </td>
                </tr>`;
            });
            
            html += `</tbody>\\n</div>`;
            document.getElementById('productsList').innerHTML = html;
            
            // Pagination
            let ph = ''; 
            if (pagination.last_page > 1) {
                ph += `<button onclick="goToPage(${pagination.current_page-1})" ${pagination.current_page===1?'disabled':''} style="padding:5px 10px; margin:2px; background:#ddd; border:none; border-radius:5px; cursor:pointer;">« السابق</button>`;
                for(let i=1; i<=pagination.last_page; i++) {
                    ph += `<button onclick="goToPage(${i})" style="padding:5px 10px; margin:2px; background:${i===pagination.current_page ? '#5DB1DF' : '#ddd'}; color:${i===pagination.current_page ? 'white' : 'black'}; border:none; border-radius:5px; cursor:pointer;">${i}</button>`;
                }
                ph += `<button onclick="goToPage(${pagination.current_page+1})" ${pagination.current_page===pagination.last_page?'disabled':''} style="padding:5px 10px; margin:2px; background:#ddd; border:none; border-radius:5px; cursor:pointer;">التالي »</button>`;
            }
            document.getElementById('pagination').innerHTML = ph;
        } else {
            document.getElementById('productsList').innerHTML = '<div class="alert-error">⚠️ خطأ في تحميل البيانات: ' + (data.message || '') + '</div>';
        }
    } catch(e) { 
        console.error('Error:', e);
        document.getElementById('productsList').innerHTML = '<div class="alert-error">⚠️ خطأ في الاتصال بالخادم</div>'; 
    }
}

// دالة لحماية النص من XSS
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function goToPage(p) { 
    currentPage = p; 
    loadProducts(); 
}

function getCategoryName(c) { 
    const cats = {1:'🟢 لوحات',2:'🟡 حساسات',3:'🔴 محركات',4:'🔵 شاشات',5:'🟠 كابلات',6:'🟣 أدوات'}; 
    return cats[c] || '📦 عام'; 
}

async function editProduct(id) {
    if (!TOKEN) return;
    
    console.log('📝 Editing product ID:', id);
    
    try {
        const response = await fetch(`${API_URL}/products/${id}`, { 
            headers: { 'Authorization': `Bearer ${TOKEN}` } 
        });
        const data = await response.json();
        console.log('Edit product response:', data);
        
        if (data.success) {
            const p = data.data;
            document.getElementById('editProductId').value = p.id;
            document.getElementById('editProductName').value = p.name;
            document.getElementById('editProductPrice').value = p.price;
            document.getElementById('editProductStock').value = p.stock_quantity || 0;
            document.getElementById('editProductCategory').value = p.category || 1;
            document.getElementById('editProductImage').value = p.image || '';
            document.getElementById('editProductStatus').value = p.status || 'available';
            document.getElementById('editProductDescription').value = p.description || '';
            document.getElementById('editProductModal').style.display = 'flex';
            console.log('✅ Edit modal opened');
        } else {
            showToast('❌ فشل تحميل بيانات المنتج: ' + (data.message || 'خطأ غير معروف'), 'error');
        }
    } catch(e) { 
        console.error('Edit error:', e);
        showToast('❌ خطأ في تحميل البيانات: ' + e.message, 'error'); 
    }
}

document.getElementById('editProductForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('editProductId').value;
    console.log('Updating product ID:', id);
    
    const data = {
        name: document.getElementById('editProductName').value,
        price: parseFloat(document.getElementById('editProductPrice').value),
        stock_quantity: parseInt(document.getElementById('editProductStock').value) || 0,
        category: parseInt(document.getElementById('editProductCategory').value),
        image: document.getElementById('editProductImage').value,
        status: document.getElementById('editProductStatus').value,
        description: document.getElementById('editProductDescription').value
    };
    
    try {
        const response = await fetch(`${API_URL}/products/${id}`, { 
            method: 'PUT', 
            headers: { 
                'Authorization': `Bearer ${TOKEN}`, 
                'Content-Type': 'application/json' 
            }, 
            body: JSON.stringify(data) 
        });
        const result = await response.json();
        console.log('Update response:', result);
        
        if (result.success) { 
            showToast('✅ تم التحديث بنجاح'); 
            closeEditProductModal(); 
            loadProducts(); 
        } else { 
            showToast('❌ فشل التحديث: ' + (result.message || 'خطأ غير معروف'), 'error'); 
        }
    } catch(e) { 
        console.error('Update error:', e);
        showToast('❌ خطأ في الاتصال: ' + e.message, 'error'); 
    }
});

function closeEditProductModal() { 
    document.getElementById('editProductModal').style.display = 'none'; 
}

async function deleteProduct(id) {
    if (!confirm('⚠️ هل أنت متأكد من حذف هذا المنتج؟')) return;
    
    try {
        const response = await fetch(`${API_URL}/products/${id}`, { 
            method: 'DELETE', 
            headers: { 'Authorization': `Bearer ${TOKEN}` } 
        });
        const data = await response.json();
        
        if (data.success) { 
            showToast('✅ تم الحذف بنجاح'); 
            loadProducts(); 
        } else { 
            showToast('❌ فشل الحذف: ' + (data.message || 'خطأ غير معروف'), 'error'); 
        }
    } catch(e) { 
        console.error('Delete error:', e);
        showToast('❌ خطأ في الاتصال: ' + e.message, 'error'); 
    }
}

function exportProducts() { 
    showToast('📥 جاري التصدير...'); 
}

document.getElementById('searchInput').addEventListener('keypress', function(e) { 
    if (e.key === 'Enter') searchProducts(); 
});

// تحميل المنتجات عند فتح الصفحة
if (TOKEN) {
    loadProducts();
} else {
    document.getElementById('productsList').innerHTML = '<div class="alert-error">⚠️ يرجى تسجيل الدخول مرة أخرى</div>';
}
</script>
@endsection