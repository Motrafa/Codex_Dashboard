<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class AdminController extends Controller
{
    // عرض صفحة تسجيل الدخول
    public function showLoginForm()
    {
        return view('admin.login');
    }
    
    // معالج تسجيل الدخول
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        
        // البحث عن المستخدم بالبريد
        $user = \App\Models\User::where('email', $request->email)->first();
        
        if (!$user) {
            return back()->withErrors(['email' => 'المستخدم غير موجود']);
        }
        
        // التحقق من كلمة المرور
        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => 'كلمة المرور غير صحيحة']);
        }
        
        // التحقق من صلاحية الأدمن
        $permission = Permission::where('user_id', $user->user_id)->first();
        
        if (!$permission || $permission->user_type !== 'admin') {
            return back()->withErrors(['email' => 'ليس لديك صلاحية الدخول إلى لوحة التحكم']);
        }
        
        // إنشاء توكن API
        $token = $user->createToken('admin-token')->plainTextToken;
        
        // تسجيل الدخول يدوياً
        Auth::login($user);
        session(['admin_logged_in' => true]);
        session(['admin_user_id' => $user->user_id]);
        session(['admin_name' => $user->name]);
        session(['admin_email' => $user->email]);
        session(['admin_token' => $token]);
        
        return redirect('/admin/dashboard');
    }
    
    // لوحة التحكم
    public function dashboard()
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        $name = session('admin_name');
        $email = session('admin_email');
        
        return view('admin.dashboard', [
            'token' => $token,
            'admin_token' => $token,
            'admin_name' => $name,
            'admin_email' => $email
        ]);
    }
    
    // عرض المستخدمين
    public function users(Request $request)
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        
        return view('admin.users', [
            'token' => $token,
            'admin_token' => $token
        ]);
    }
    
    // عرض الشركات
    public function companies(Request $request)
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        
        return view('admin.companies', [
            'token' => $token,
            'admin_token' => $token
        ]);
    }
    
    // عرض المنتجات
    public function products(Request $request)
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        
        return view('admin.products', [
            'token' => $token,
            'admin_token' => $token
        ]);
    }
    
    // عرض الإعلانات (الوظائف)
    public function jobs(Request $request)
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        
        return view('admin.jobs', [
            'token' => $token,
            'admin_token' => $token
        ]);
    }
    
    // عرض الاستشارات
    public function consultations(Request $request)
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        
        return view('admin.consultations', [
            'token' => $token,
            'admin_token' => $token
        ]);
    }
    
    // ✅ عرض صفحة الذكاء الاصطناعي
    public function ai(Request $request)
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        
        // جلب إحصائيات الـ AI من قاعدة البيانات
        $totalMessages = \App\Models\DbAi::count();
        $totalUsers = \App\Models\DbAi::distinct('user_id')->count('user_id');
        $geminiCount = \App\Models\DbAi::where('ai_type', 'gemini')->count();
        $ruleBasedCount = \App\Models\DbAi::where('ai_type', 'rule_based')->count();
        $mockCount = \App\Models\DbAi::where('ai_type', 'mock')->count();
        
        return view('admin.ai', [
            'token' => $token,
            'admin_token' => $token,
            'admin_name' => session('admin_name'),
            'admin_email' => session('admin_email'),
            'totalMessages' => $totalMessages,
            'totalUsers' => $totalUsers,
            'geminiCount' => $geminiCount,
            'ruleBasedCount' => $ruleBasedCount,
            'mockCount' => $mockCount,
        ]);
    }
    
    // عرض الطلبات
    public function orders()
    {
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        $token = session('admin_token');
        
        return view('admin.orders', [
            'token' => $token,
            'admin_token' => $token
        ]);
    }
    
    // ========== API Routes للمستخدمين ==========
    public function getUser(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->get("http://127.0.0.1:8000/api/users/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function updateUser(Request $request,int  $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->put("http://127.0.0.1:8000/api/users/{$id}", $request->all());
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function deleteUser(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->delete("http://127.0.0.1:8000/api/users/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    // ========== API Routes للمنتجات ==========
    public function getProduct(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->get("http://127.0.0.1:8000/api/products/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function updateProduct(Request $request,int  $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->put("http://127.0.0.1:8000/api/products/{$id}", $request->all());
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function deleteProduct(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->delete("http://127.0.0.1:8000/api/products/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    // ========== API Routes للإعلانات ==========
    public function getJob(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->get("http://127.0.0.1:8000/api/jobs/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function updateJob(Request $request,int  $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->put("http://127.0.0.1:8000/api/jobs/{$id}", $request->all());
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function deleteJob(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->delete("http://127.0.0.1:8000/api/jobs/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    // ========== API Routes للشركات ==========
    public function getCompany(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->get("http://127.0.0.1:8000/api/users/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function updateCompany(Request $request,int  $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->put("http://127.0.0.1:8000/api/users/{$id}", $request->all());
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function deleteCompany(int $id)
    {
        $token = session('admin_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        try {
            $response = Http::withToken($token)->delete("http://127.0.0.1:8000/api/users/{$id}");
            return $response->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    // تسجيل الخروج
    public function logout()
    {
        $token = session('admin_token');
        if ($token) {
            try {
                Http::withToken($token)->post('http://127.0.0.1:8000/api/logout');
            } catch (\Exception $e) {}
        }
        
        Auth::logout();
        session()->flush();
        return redirect()->route('admin.login');
    }
}