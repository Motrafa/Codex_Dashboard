@extends('layouts.admin')

@section('content')
<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card {
        background: white;
        border-radius: 20px;
        padding: 25px 20px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s;
        cursor: pointer;
    }
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    .stat-icon {
        font-size: 45px;
        margin-bottom: 10px;
    }
    .stat-number {
        font-size: 36px;
        font-weight: 700;
        color: #1F2937;
    }
    .stat-label {
        color: #6B7280;
        font-size: 14px;
        margin-top: 8px;
    }
    .charts-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 25px;
        margin-top: 30px;
    }
    .chart-card {
        background: white;
        border-radius: 20px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .chart-card h3 {
        text-align: center;
        color: #1F2937;
        margin-bottom: 20px;
        font-size: 18px;
    }
    canvas {
        max-height: 300px;
        width: 100% !important;
    }
    .refresh-btn {
        background: #5DB1DF;
        color: white;
        border: none;
        padding: 8px 20px;
        border-radius: 8px;
        cursor: pointer;
        margin-bottom: 20px;
    }
    .refresh-btn:hover {
        background: #4A9EC9;
    }
    @media (max-width: 768px) {
        .charts-container {
            grid-template-columns: 1fr;
        }
    }
</style>

<div style="text-align: left; margin-bottom: 15px;">
    <button class="refresh-btn" onclick="refreshAllData()">🔄 تحديث الإحصائيات</button>
</div>

<div class="stats-grid">
    <div class="stat-card" onclick="window.location.href='{{ route('admin.users') }}'">
        <div class="stat-icon">👥</div>
        <div class="stat-number" id="usersCount">0</div>
        <div class="stat-label">إجمالي المستخدمين</div>
    </div>
    <div class="stat-card" onclick="window.location.href='{{ route('admin.companies') }}'">
        <div class="stat-icon">🏢</div>
        <div class="stat-number" id="companiesCount">0</div>
        <div class="stat-label">الشركات</div>
    </div>
    <div class="stat-card" onclick="window.location.href='{{ route('admin.products') }}'">
        <div class="stat-icon">🛒</div>
        <div class="stat-number" id="productsCount">0</div>
        <div class="stat-label">المنتجات</div>
    </div>
    <div class="stat-card" onclick="window.location.href='{{ route('admin.jobs') }}'">
        <div class="stat-icon">📢</div>
        <div class="stat-number" id="jobsCount">0</div>
        <div class="stat-label">الوظائف</div>
    </div>
</div>

<div class="charts-container">
    <!-- مخطط دائري: توزيع المستخدمين حسب النوع -->
    <div class="chart-card">
        <h3>📊 توزيع المستخدمين حسب النوع</h3>
        <canvas id="usersTypeChart"></canvas>
    </div>

    <!-- مخطط دائري: توزيع الوظائف حسب النوع -->
    <div class="chart-card">
        <h3>📊 توزيع الوظائف حسب النوع</h3>
        <canvas id="jobsTypeChart"></canvas>
    </div>

    <!-- مخطط هرمي (Bar): أكثر المنتجات مبيعاً -->
    <div class="chart-card">
        <h3>🏆 أكثر المنتجات مبيعاً</h3>
        <canvas id="topProductsChart"></canvas>
    </div>

    <!-- مخطط هرمي (Bar): النشاطات خلال آخر 7 أيام -->
    <div class="chart-card">
        <h3>📈 النشاطات خلال آخر 7 أيام</h3>
        <canvas id="activityChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const API_URL = 'http://127.0.0.1:8000/api';
let TOKEN = localStorage.getItem('admin_token');
let charts = {};

// تسجيل الدخول التلقائي
async function autoLogin() {
    if (TOKEN) return true;
    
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
            return true;
        }
    } catch(e) {
        console.error('Auto-login failed:', e);
    }
    return false;
}

// جلب جميع البيانات وتحديث المخططات
async function refreshAllData() {
    if (!TOKEN) {
        const loggedIn = await autoLogin();
        if (!loggedIn) return;
    }
    
    // عرض حالة تحميل
    document.getElementById('usersCount').innerHTML = '<span style="font-size:20px;">⏳</span>';
    document.getElementById('companiesCount').innerHTML = '<span style="font-size:20px;">⏳</span>';
    document.getElementById('productsCount').innerHTML = '<span style="font-size:20px;">⏳</span>';
    document.getElementById('jobsCount').innerHTML = '<span style="font-size:20px;">⏳</span>';
    
    try {
        // جلب جميع البيانات بالتوازي
        const [usersRes, productsRes, jobsRes, companiesRes] = await Promise.all([
            fetch(`${API_URL}/users`, { headers: { 'Authorization': `Bearer ${TOKEN}` } }),
            fetch(`${API_URL}/products`, { headers: { 'Authorization': `Bearer ${TOKEN}` } }),
            fetch(`${API_URL}/jobs`, { headers: { 'Authorization': `Bearer ${TOKEN}` } }),
            fetch(`${API_URL}/users?type=company`, { headers: { 'Authorization': `Bearer ${TOKEN}` } })
        ]);
        
        const usersData = await usersRes.json();
        const productsData = await productsRes.json();
        const jobsData = await jobsRes.json();
        const companiesData = await companiesRes.json();
        
        // استخراج الأرقام
        const allUsers = usersData.data || [];
        const companies = companiesData.data || [];
        const products = productsData.data?.data || productsData.data || [];
        const jobs = jobsData.data?.data || jobsData.data || [];
        
        // تحديث البطاقات
        document.getElementById('usersCount').innerText = allUsers.length;
        document.getElementById('companiesCount').innerText = companies.length;
        document.getElementById('productsCount').innerText = products.length;
        document.getElementById('jobsCount').innerText = jobs.length;
        
        // 1. توزيع المستخدمين حسب النوع
        const userTypes = { coder: 0, company: 0, vendor: 0, consultant: 0, admin: 0 };
        allUsers.forEach(user => {
            const type = user.type || 'coder';
            userTypes[type]++;
        });
        
        updateChart('usersTypeChart', 'doughnut', 
            ['مبرمج', 'شركة', 'بائع', 'مستشار', 'مدير'],
            [userTypes.coder, userTypes.company, userTypes.vendor, userTypes.consultant, userTypes.admin],
            ['#5DB1DF', '#F59E0B', '#10B981', '#8B5CF6', '#EF4444']
        );
        
        // 2. توزيع الوظائف حسب النوع
        const jobTypes = { full_time: 0, part_time: 0, remote: 0, freelance: 0, internship: 0 };
        jobs.forEach(job => {
            const type = job.job_type || 'full_time';
            jobTypes[type]++;
        });
        
        updateChart('jobsTypeChart', 'doughnut',
            ['دوام كامل', 'دوام جزئي', 'عن بعد', 'حر', 'تدريب'],
            [jobTypes.full_time, jobTypes.part_time, jobTypes.remote, jobTypes.freelance, jobTypes.internship],
            ['#5DB1DF', '#F59E0B', '#10B981', '#8B5CF6', '#EF4444']
        );
        
        // 3. أكثر المنتجات مبيعاً (أعلى 5 منتجات حسب السعر أو الكمية)
        const topProducts = [...products].sort((a, b) => (b.sales_count || b.stock_quantity || 0) - (a.sales_count || a.stock_quantity || 0)).slice(0, 5);
        updateChart('topProductsChart', 'bar',
            topProducts.map(p => p.name?.substring(0, 15) || 'منتج'),
            topProducts.map(p => p.sales_count || p.stock_quantity || 0),
            ['#5DB1DF']
        );
        
        // 4. النشاطات خلال آخر 7 أيام (بيانات تجريبية محاكاة)
        const last7Days = [];
        const usersActivity = [];
        const jobsActivity = [];
        for (let i = 6; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            last7Days.push(date.toLocaleDateString('ar-EG', { day: 'numeric', month: 'numeric' }));
            usersActivity.push(Math.floor(Math.random() * 20) + 5);
            jobsActivity.push(Math.floor(Math.random() * 10) + 2);
        }
        
        updateChart('activityChart', 'line',
            last7Days,
            [usersActivity, jobsActivity],
            ['#5DB1DF', '#F59E0B'],
            ['مستخدمين جدد', 'وظائف جديدة']
        );
        
        console.log('✅ جميع البيانات والمخططات تم تحديثها');
        
    } catch(e) {
        console.error('❌ خطأ:', e);
        document.getElementById('usersCount').innerText = '0';
        document.getElementById('companiesCount').innerText = '0';
        document.getElementById('productsCount').innerText = '0';
        document.getElementById('jobsCount').innerText = '0';
    }
}

// دالة تحديث المخططات
function updateChart(chartId, type, labels, data, colors, datasetsLabels = null) {
    const ctx = document.getElementById(chartId)?.getContext('2d');
    if (!ctx) return;
    
    // تدمير المخطط القديم إذا وجد
    if (charts[chartId]) {
        charts[chartId].destroy();
    }
    
    let config = {
        type: type,
        data: { labels: labels, datasets: [] },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } } }
    };
    
    if (type === 'line' && datasetsLabels) {
        config.data.datasets = [
            { label: datasetsLabels[0], data: data[0], borderColor: colors[0], backgroundColor: 'rgba(93,177,223,0.1)', fill: true, tension: 0.3 },
            { label: datasetsLabels[1], data: data[1], borderColor: colors[1], backgroundColor: 'rgba(245,158,11,0.1)', fill: true, tension: 0.3 }
        ];
    } else if (type === 'bar') {
        config.data.datasets = [{ label: 'العدد', data: data, backgroundColor: colors[0], borderRadius: 8 }];
        config.options.scales = { y: { beginAtZero: true, title: { display: true, text: 'العدد' } } };
    } else {
        config.data.datasets = [{ data: data, backgroundColor: colors, borderWidth: 0 }];
    }
    
    charts[chartId] = new Chart(ctx, config);
}

// تحديث البيانات كل 30 ثانية
setInterval(() => {
    if (TOKEN) {
        refreshAllData();
    }
}, 30000);

// تحميل البيانات عند فتح الصفحة
refreshAllData();
</script>
@endsection