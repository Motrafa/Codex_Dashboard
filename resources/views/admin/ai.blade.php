@extends('layouts.admin')

@section('content')
@php
    $token = session('admin_token');
    $adminName = session('admin_name', 'Admin');
    $adminEmail = session('admin_email', 'admin@admin.com');
    
    // جلب الإحصائيات من قاعدة البيانات
    use App\Models\DbAi;
    use App\Models\User;
    use App\Models\ChatSession;
    
    $totalMessages = DbAi::count();
    $totalResponses = DbAi::where('ai_type', 'rule_based')->count();
    $totalUsers = DbAi::distinct('user_id')->count('user_id');
    $geminiCount = DbAi::where('ai_type', 'gemini')->count();
    $ruleBasedCount = DbAi::where('ai_type', 'rule_based')->count();
    $mockCount = DbAi::where('ai_type', 'mock')->count();
@endphp

<script>
    const sessionToken = '{{ $token }}';
    if (sessionToken && sessionToken !== '') {
        localStorage.setItem('admin_token', sessionToken);
    }
    localStorage.setItem('admin_name', '{{ $adminName }}');
    localStorage.setItem('admin_email', '{{ $adminEmail }}');
    
    // إحصائيات من قاعدة البيانات
    const statsFromDB = {
        totalMessages: {{ $totalMessages }},
        totalResponses: {{ $totalResponses }},
        totalUsers: {{ $totalUsers }},
        geminiCount: {{ $geminiCount }},
        ruleBasedCount: {{ $ruleBasedCount }},
        mockCount: {{ $mockCount }}
    };
</script>

<div class="card">
    <div class="card-header">
        <h3>🤖 لوحة تحكم الذكاء الاصطناعي</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button class="btn btn-primary" onclick="syncWithDatabase()">🔄 مزامنة مع قاعدة البيانات</button>
            <button class="btn btn-primary" onclick="showAddResponseModal()">+ إضافة رد جديد</button>
            <button class="btn btn-danger" onclick="clearAllChats()">🗑️ مسح جميع المحادثات</button>
        </div>
    </div>
    
    <div id="aiStats" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px;">
        <div class="stat-card"><div class="stat-icon">💬</div><div class="stat-number" id="totalMessages">{{ $totalMessages }}</div><div class="stat-label">إجمالي الرسائل</div></div>
        <div class="stat-card"><div class="stat-icon">🤖</div><div class="stat-number" id="totalResponses">{{ $totalResponses }}</div><div class="stat-label">الردود المحفوظة</div></div>
        <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-number" id="totalUsers">{{ $totalUsers }}</div><div class="stat-label">المستخدمين</div></div>
        <div class="stat-card"><div class="stat-icon">✨</div><div class="stat-number" id="geminiCount">{{ $geminiCount }}</div><div class="stat-label">ردود Gemini</div></div>
    </div>
    
    <!-- إحصائيات إضافية -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px;">
        <div class="stat-card"><div class="stat-icon">📚</div><div class="stat-number" id="ruleBasedCount">{{ $ruleBasedCount }}</div><div class="stat-label">AI محلي</div></div>
        <div class="stat-card"><div class="stat-icon">🎭</div><div class="stat-number" id="mockCount">{{ $mockCount }}</div><div class="stat-label">Mock Mode</div></div>
        <div class="stat-card"><div class="stat-icon">📊</div><div class="stat-number" id="avgResponse">0</div><div class="stat-label">متوسط الرد (ث)</div></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>📋 قائمة المحادثات (من قاعدة البيانات)</h3>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <select id="filterAiType" onchange="loadChatHistory()">
                <option value="">كل الأنواع</option>
                <option value="rule_based">AI محلي</option>
                <option value="mock">Mock Mode</option>
                <option value="gemini">Gemini API</option>
            </select>
            <input type="date" id="filterDate" onchange="loadChatHistory()">
            <input type="text" id="searchInput" placeholder="بحث..." style="padding: 8px; border:1px solid #ddd; border-radius:8px; width:200px;">
            <button class="btn btn-primary" onclick="loadChatHistory()">🔍 بحث</button>
            <button class="btn btn-primary" onclick="exportChatHistory()">📥 تصدير Excel</button>
        </div>
    </div>
    <div id="chatHistoryList">
        <div class="loading">⏳ جاري التحميل...</div>
    </div>
    <div id="pagination" style="margin-top: 20px; text-align: center;"></div>
</div>

<div class="card">
    <div class="card-header">
        <h3>📋 قائمة الردود التلقائية (المحلية)</h3>
        <div style="display: flex; gap: 10px;">
            <input type="text" id="searchKeyword" placeholder="بحث بكلمة مفتاحية..." style="padding: 8px; border:1px solid #ddd; border-radius:8px; width:250px;">
            <button class="btn btn-primary" onclick="searchResponses()">بحث</button>
        </div>
    </div>
    <div id="responsesList"><div class="loading">جاري التحميل...</div></div>
</div>

<div class="card">
    <div class="card-header">
        <h3>💬 اختبار الذكاء الاصطناعي</h3>
        <div style="margin-bottom: 15px;">
            <select id="aiType" style="width: 200px; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                <option value="local">🤖 AI محلي (Rule-Based)</option>
                <option value="mock">🎭 Mock Mode (محاكاة)</option>
                <option value="gemini">✨ Gemini API</option>
            </select>
        </div>
    </div>
    <div style="display: flex; gap: 10px;">
        <input type="text" id="testMessage" placeholder="اكتب رسالة لاختبار الذكاء الاصطناعي..." style="flex:1; padding:12px; border:1px solid #ddd; border-radius:8px;">
        <button class="btn btn-primary" onclick="testAI()">اختبار</button>
    </div>
    <div id="testResult" style="margin-top:15px; padding:15px; background:#f8fafc; border-radius:12px; display:none;">
        <strong>رد الذكاء الاصطناعي:</strong>
        <p id="aiResponseText" style="margin-top:10px;"></p>
    </div>
</div>

<div id="toast" style="position:fixed; bottom:20px; right:20px; background:#333; color:white; padding:12px 20px; border-radius:8px; display:none; z-index:2000;"></div>

<div id="addResponseModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
    <div style="background:white; padding:25px; border-radius:20px; width:90%; max-width:500px;">
        <h3>إضافة رد جديد للذكاء الاصطناعي</h3>
        <form id="addResponseForm">
            <div class="form-group"><label>الكلمة المفتاحية</label><input type="text" id="responseKeyword" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></div>
            <div class="form-group"><label>الرد التلقائي</label><textarea id="responseText" rows="3" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;"></textarea></div>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" class="btn btn-primary">إضافة</button>
                <button type="button" class="btn btn-danger" onclick="closeAddResponseModal()">إلغاء</button>
            </div>
        </form>
    </div>
</div>

<script>
const API_URL = 'http://192.168.43.153:8000/api';
let TOKEN = localStorage.getItem('admin_token');
let currentPage = 1;
let currentFilters = {};

// تسجيل الدخول التلقائي
if (!TOKEN) {
    (async function() {
        try {
            const res = await fetch(`${API_URL}/login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: 'maram@admin.com', password: '123456' })
            });
            const data = await res.json();
            if (data.token) {
                localStorage.setItem('admin_token', data.token);
                TOKEN = data.token;
                location.reload();
            }
        } catch(e) { console.error(e); }
    })();
}

let allResponses = [
    { id: 1, keyword: 'مرحب', response: 'أهلاً بك! كيف يمكنني مساعدتك اليوم؟' },
    { id: 2, keyword: 'السلام', response: 'وعليكم السلام ورحمة الله!' },
    { id: 3, keyword: 'شكرا', response: 'العفو! أنا سعيد بمساعدتك.' },
    { id: 4, keyword: 'منتج', response: 'يمكنك تصفح المنتجات من قسم المنتجات.' },
    { id: 5, keyword: 'وظيفة', response: 'نوفر العديد من الوظائف في مجال البرمجة.' },
    { id: 6, keyword: 'استشارة', response: 'يمكنك طلب استشارة من خبرائنا.' },
    { id: 7, keyword: 'اتصال', response: 'يمكنك إضافة جهات الاتصال من لوحة التحكم.' }
];

function showToast(msg, type='success') {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.style.backgroundColor = type === 'success' ? '#16a34a' : '#dc2626';
    toast.style.display = 'block';
    setTimeout(() => toast.style.display = 'none', 3000);
}

// ========== جلب تاريخ المحادثات من API ==========
async function loadChatHistory() {
    if (!TOKEN) return;
    
    document.getElementById('chatHistoryList').innerHTML = '<div class="loading">⏳ جاري التحميل...</div>';
    
    const aiType = document.getElementById('filterAiType').value;
    const date = document.getElementById('filterDate').value;
    const search = document.getElementById('searchInput').value;
    
    let url = `${API_URL}/ai/history?page=${currentPage}`;
    if (aiType) url += `&ai_type=${aiType}`;
    if (date) url += `&from_date=${date}&to_date=${date}`;
    if (search) url += `&search=${encodeURIComponent(search)}`;
    
    try {
        const response = await fetch(url, {
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            const chats = data.data?.data || data.data || [];
            const pagination = data.pagination || { last_page: 1, current_page: 1 };
            
            if (chats.length === 0) {
                document.getElementById('chatHistoryList').innerHTML = '<div style="text-align:center; padding:40px;">لا توجد محادثات</div>';
                document.getElementById('pagination').innerHTML = '';
                return;
            }
            
            let html = `<div class="table-container"><table class="data-table"><thead>运转`;
            html += '<th>#</th><th>المستخدم</th><th>السؤال</th><th>الرد</th><th>النوع</th><th>التاريخ</th><th>إجراءات</th>';
            html += `</thead><tbody>`;
            
            chats.forEach((chat, index) => {
                const aiTypeClass = chat.ai_type === 'gemini' ? 'badge-success' : (chat.ai_type === 'mock' ? 'badge-warning' : 'badge-info');
                const aiTypeText = chat.ai_type === 'gemini' ? '✨ Gemini' : (chat.ai_type === 'mock' ? '🎭 Mock' : '🤖 محلي');
                
                html += `<tr>
                    <td>${((pagination.current_page-1)*20) + index + 1}</td>
                    <td>${chat.user?.name || 'غير معروف'}</td>
                    <td><strong>${escapeHtml(chat.name_chat || '-')}</strong></td>
                    <td>${escapeHtml((chat.description || '').substring(0, 100))}${(chat.description || '').length > 100 ? '...' : ''}</td>
                    <td><span class="badge ${aiTypeClass}">${aiTypeText}</span></td>
                    <td>${new Date(chat.created_at).toLocaleString('ar-EG')}</td>
                    <td><button class="btn btn-danger btn-sm" onclick="deleteChat(${chat.id})">🗑️ حذف</button></td>
                </tr>`;
            });
            
            html += `</tbody></div>`;
            document.getElementById('chatHistoryList').innerHTML = html;
            
            // Pagination
            let ph = '';
            for (let i = 1; i <= pagination.last_page; i++) {
                ph += `<button onclick="goToPage(${i})" style="padding:5px 10px; margin:2px; background:${i === pagination.current_page ? '#5DB1DF' : '#ddd'}; color:${i === pagination.current_page ? 'white' : 'black'}; border:none; border-radius:5px; cursor:pointer;">${i}</button>`;
            }
            document.getElementById('pagination').innerHTML = ph;
        }
    } catch(e) {
        document.getElementById('chatHistoryList').innerHTML = '<div class="alert-error">⚠️ خطأ في التحميل</div>';
    }
}

function goToPage(page) {
    currentPage = page;
    loadChatHistory();
}

async function deleteChat(id) {
    if (!confirm('هل أنت متأكد من حذف هذه المحادثة؟')) return;
    
    try {
        const response = await fetch(`${API_URL}/ai/history/${id}`, {
            method: 'DELETE',
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            showToast('تم الحذف بنجاح');
            loadChatHistory();
            location.reload();
        }
    } catch(e) {
        showToast('خطأ في الحذف', 'error');
    }
}

async function clearAllChats() {
    if (!confirm('⚠️ هل أنت متأكد من حذف جميع المحادثات؟')) return;
    
    try {
        const response = await fetch(`${API_URL}/ai/history/clear`, {
            method: 'DELETE',
            headers: { 'Authorization': `Bearer ${TOKEN}` }
        });
        const data = await response.json();
        
        if (data.success) {
            showToast('تم حذف جميع المحادثات');
            location.reload();
        }
    } catch(e) {
        showToast('خطأ في الحذف', 'error');
    }
}

async function syncWithDatabase() {
    showToast('🔄 جاري المزامنة...');
    location.reload();
}

function exportChatHistory() {
    window.location.href = `${API_URL}/ai/history/export?token=${TOKEN}`;
}

function loadAIStats() {
    // الإحصائيات موجودة من PHP
}

function loadResponses() {
    let filtered = allResponses;
    const search = document.getElementById('searchKeyword').value.toLowerCase();
    if (search) {
        filtered = allResponses.filter(r => r.keyword.toLowerCase().includes(search));
    }
    
    if (filtered.length === 0) {
        document.getElementById('responsesList').innerHTML = '<div style="text-align:center; padding:40px;">لا توجد ردود</div>';
        return;
    }
    
    let html = '<div class="table-container"><table class="data-table"><thead>运转';
    html += '<th>#</th><th>الكلمة المفتاحية</th><th>الرد</th><th>إجراءات</th>';
    html += '</thead><tbody>';
    
    filtered.forEach((r, i) => {
        html += '<tr>';
        html += '<td>' + (i+1) + '</td>';
        html += '<td><span class="badge badge-info">' + escapeHtml(r.keyword) + '</span></td>';
        html += '<td>' + escapeHtml(r.response.substring(0, 80)) + (r.response.length > 80 ? '...' : '') + '</td>';
        html += '<td>';
        html += '<button class="btn btn-warning btn-sm" onclick="editResponse(' + r.id + ')">تعديل</button> ';
        html += '<button class="btn btn-danger btn-sm" onclick="deleteResponse(' + r.id + ')">حذف</button>';
        html += '</td>';
        html += '</tr>';
    });
    
    html += '</tbody></div>';
    document.getElementById('responsesList').innerHTML = html;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function searchResponses() {
    loadResponses();
}

function showAddResponseModal() {
    document.getElementById('addResponseModal').style.display = 'flex';
}

function closeAddResponseModal() {
    document.getElementById('addResponseModal').style.display = 'none';
    document.getElementById('addResponseForm').reset();
}

document.getElementById('addResponseForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const newId = allResponses.length + 1;
    allResponses.push({
        id: newId,
        keyword: document.getElementById('responseKeyword').value,
        response: document.getElementById('responseText').value
    });
    showToast('تم الإضافة بنجاح');
    closeAddResponseModal();
    loadResponses();
});

function editResponse(id) {
    const response = allResponses.find(r => r.id === id);
    if (!response) return;
    
    const newKeyword = prompt('الكلمة المفتاحية:', response.keyword);
    if (!newKeyword) return;
    const newResponse = prompt('الرد:', response.response);
    if (!newResponse) return;
    
    response.keyword = newKeyword;
    response.response = newResponse;
    showToast('تم التعديل بنجاح');
    loadResponses();
}

function deleteResponse(id) {
    if (!confirm('هل أنت متأكد من الحذف؟')) return;
    allResponses = allResponses.filter(r => r.id !== id);
    showToast('تم الحذف بنجاح');
    loadResponses();
}

async function testAI() {
    const msg = document.getElementById('testMessage').value;
    const aiType = document.getElementById('aiType').value;
    
    if (!msg) {
        showToast('الرجاء كتابة رسالة', 'error');
        return;
    }
    
    document.getElementById('testResult').style.display = 'block';
    document.getElementById('aiResponseText').innerHTML = '<div class="loading">⏳ جاري التفكير...</div>';
    
    let url = '';
    if (aiType === 'local') {
        url = `${API_URL}/ai/chat`;
    } else if (aiType === 'mock') {
        url = `${API_URL}/ai/mock`;
    } else {
        url = `${API_URL}/ai/gemini`;
    }
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${TOKEN}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ message: msg })
        });
        const data = await response.json();
        
        if (data.success) {
            const aiResponse = data.response || data.data?.ai_response || 'عذراً، لم أتمكن من الرد';
            document.getElementById('aiResponseText').innerHTML = aiResponse;
        } else {
            document.getElementById('aiResponseText').innerHTML = '<div class="alert-error">❌ ' + (data.message || 'حدث خطأ') + '</div>';
        }
    } catch(e) {
        document.getElementById('aiResponseText').innerHTML = '<div class="alert-error">❌ حدث خطأ في الاتصال</div>';
    }
}

document.getElementById('searchKeyword')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchResponses();
});

document.getElementById('testMessage')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') testAI();
});

document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') loadChatHistory();
});

// تحميل البيانات عند فتح الصفحة
if (TOKEN) {
    loadResponses();
    loadChatHistory();
} else {
    document.getElementById('responsesList').innerHTML = '<div class="alert-error">يرجى تسجيل الدخول مرة أخرى</div>';
}
</script>
@endsection