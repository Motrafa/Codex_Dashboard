<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>لوحة تحكم الأدمن - منصة المبرمجين</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', 'Segoe UI', sans-serif; background: #F0F2F5; overflow-x: hidden; }
        .sidebar {
            position: fixed; right: 0; top: 0; width: 280px; height: 100vh;
            background: #5DB1DF; color: #FFFFFF; box-shadow: -2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000; transition: all 0.3s; overflow-y: auto;
        }
        .sidebar-header { padding: 25px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .sidebar-header h2 { font-size: 22px; font-weight: 600; color: #FFFFFF; }
        .sidebar-header p { font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 5px; }
        .nav-section-title { padding: 15px 20px 8px 20px; font-size: 11px; text-transform: uppercase; color: rgba(255,255,255,0.6); }
        .nav-item {
            display: flex; align-items: center; gap: 12px; padding: 12px 20px;
            margin: 5px 15px; border-radius: 12px; color: rgba(255,255,255,0.85);
            text-decoration: none; transition: all 0.3s;
        }
        .nav-item:hover { background: rgba(255,255,255,0.15); color: #FFFFFF; }
        .nav-item.active { background: rgba(255,255,255,0.2); color: #FFFFFF; }
        .nav-icon { font-size: 20px; width: 28px; }
        .nav-text { font-size: 14px; font-weight: 500; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.2); margin-top: 20px; }
        .user-info { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; }
        .user-avatar { width: 45px; height: 45px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px; color: white; }
        .user-details h4 { font-size: 14px; margin-bottom: 3px; color: #FFFFFF; }
        .user-details p { font-size: 11px; color: rgba(255,255,255,0.7); }
        .logout-btn { width: 100%; padding: 10px; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); border-radius: 10px; color: #FFFFFF; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .main-content { margin-right: 280px; min-height: 100vh; }
        .top-bar { background: #5DB1DF; padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100; }
        .page-title { font-size: 22px; font-weight: 600; color: #FFFFFF; }
        .action-btn { background: #FFFFFF; color: #5DB1DF; border: none; padding: 8px 20px; border-radius: 8px; cursor: pointer; }
        .content-area { padding: 25px; }
        .card { background: #FFFFFF; border-radius: 16px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); border: 1px solid #E5E7EB; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #E5E7EB; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #FFFFFF; border-radius: 16px; padding: 20px; text-align: center; border: 1px solid #E5E7EB; }
        .stat-number { font-size: 28px; font-weight: 700; color: #1F2937; }
        .stat-label { color: #6B7280; font-size: 13px; margin-top: 5px; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: right; padding: 12px; background: #F9FAFB; border-bottom: 2px solid #E5E7EB; }
        td { padding: 12px; border-bottom: 1px solid #F3F4F6; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; color: #374151; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #D1D5DB; border-radius: 8px; }
        .btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; }
        .btn-primary { background: #5DB1DF; color: white; }
        .btn-danger { background: #EF4444; color: white; }
        .btn-sm { padding: 5px 12px; font-size: 12px; }
        .badge-success { background: #D1FAE5; color: #059669; padding: 4px 10px; border-radius: 20px; font-size: 11px; }
        .badge-info { background: rgba(93,177,223,0.15); color: #5DB1DF; padding: 4px 10px; border-radius: 20px; font-size: 11px; }
        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #D1FAE5; color: #059669; }
        .alert-error { background: #FEE2E2; color: #DC2626; }
        .loading { text-align: center; padding: 40px; color: #5DB1DF; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1100; }
        .modal-content { background: white; border-radius: 20px; padding: 25px; width: 90%; max-width: 500px; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #E5E7EB; }
        .close-modal { font-size: 28px; cursor: pointer; color: #9CA3AF; }
        @media (max-width: 768px) { .sidebar { right: -280px; } .main-content { margin-right: 0; } .stats-grid { grid-template-columns: repeat(2,1fr); } .form-grid { grid-template-columns: 1fr; } }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2>⚡ منصة المبرمجين</h2><p>لوحة التحكم</p></div>
        
        <div class="nav-section-title">📊 الرئيسية</div>
        <a href="{{ route('admin.dashboard') }}" class="nav-item">📈 لوحة التحكم</a>
        
        <div class="nav-section-title">👥 إدارة المستخدمين</div>
        <a href="{{ route('admin.users') }}" class="nav-item">👥 المستخدمين</a>
        
        <div class="nav-section-title">🏢 إدارة الشركات</div>
        <a href="{{ route('admin.companies') }}" class="nav-item">🏢 الشركات</a>
        
        <div class="nav-section-title">🛒 إدارة المنتجات</div>
        <a href="{{ route('admin.products') }}" class="nav-item">🛒 المنتجات</a>
        
        <div class="nav-section-title">📢 إدارة الإعلانات</div>
        <a href="{{ route('admin.jobs') }}" class="nav-item">📢 الإعلانات</a>
        
        <div class="nav-section-title">🤖 الذكاء الاصطناعي</div>
        <a href="{{ route('admin.ai') }}" class="nav-item">🤖 الذكاء الاصطناعي</a>
        
        <!-- ========== إضافة قسم الطلبات ========== -->
        <div class="nav-section-title">📦 الطلبات</div>
        <a href="{{ route('admin.orders') }}" class="nav-item">📦 الطلبات</a>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar" id="adminAvatar">A</div>
                <div class="user-details">
                    <h4 id="adminName">Admin</h4>
                    <p id="adminEmail">admin@admin.com</p>
                </div>
            </div>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout-btn">🚪 تسجيل الخروج</button>
            </form>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar"><h1 class="page-title">@yield('page_title', 'لوحة التحكم')</h1></div>
        <div class="content-area">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
            @yield('content')
        </div>
    </div>
    
    <div id="globalModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">عنوان</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>

    <script>
        // ========== تكوينات API ==========
        const API_URL = 'http://127.0.0.1:8000/api';
        
        // ========== إدارة التوكن ==========
        function getToken() {
            return localStorage.getItem('admin_token');
        }
        
        function setToken(token) {
            if (token) {
                localStorage.setItem('admin_token', token);
                console.log('✅ Token saved');
            }
        }
        
        // ========== تسجيل الدخول التلقائي ==========
        async function autoLogin() {
            const existingToken = getToken();
            if (existingToken) {
                console.log('✅ Token already exists');
                return true;
            }
            
            console.log('🔄 Attempting auto-login...');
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
                    setToken(data.token);
                    console.log('✅ Auto-login successful');
                    return true;
                } else {
                    console.log('❌ Auto-login failed:', data.message);
                    return false;
                }
            } catch(err) {
                console.error('❌ Auto-login error:', err);
                return false;
            }
        }
        
        // ========== اختبار التوكن ==========
        async function testToken() {
            const token = getToken();
            if (!token) {
                console.log('❌ No token found');
                return false;
            }
            try {
                const response = await fetch(`${API_URL}/users`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await response.json();
                if (data.success) {
                    console.log('✅ Token is valid, users count:', data.data?.length || 0);
                    return true;
                } else {
                    console.log('❌ Token invalid');
                    return false;
                }
            } catch(err) {
                console.error('❌ Test error:', err);
                return false;
            }
        }
        
        // ========== دوال عامة ==========
        function closeModal() {
            document.getElementById('globalModal').style.display = 'none';
        }
        
        function showModal(title, body) {
            document.getElementById('modalTitle').innerHTML = title;
            document.getElementById('modalBody').innerHTML = body;
            document.getElementById('globalModal').style.display = 'flex';
        }
        
        // ========== تهيئة الصفحة ==========
        document.addEventListener('DOMContentLoaded', async function() {
            // معلومات المستخدم
            @php
                $adminName = session('admin_name', 'Admin');
                $adminEmail = session('admin_email', 'admin@admin.com');
            @endphp
            document.getElementById('adminName').innerText = @json($adminName);
            document.getElementById('adminEmail').innerText = @json($adminEmail);
            document.getElementById('adminAvatar').innerText = @json(substr($adminName, 0, 1));
            
            // التأكد من وجود توكن
            let token = getToken();
            if (!token) {
                const success = await autoLogin();
                if (!success) {
                    console.log('⚠️ Please login manually');
                }
            } else {
                const isValid = await testToken();
                if (!isValid) {
                    console.log('⚠️ Token invalid, trying auto-login');
                    await autoLogin();
                }
            }
        });
    </script>
    @stack('scripts')
</body>
</html>