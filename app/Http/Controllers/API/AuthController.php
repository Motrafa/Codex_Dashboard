<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // تسجيل مستخدم جديد
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'phone' => 'required|string|unique:users,phone',
            'company_name' => 'nullable|string|max:255',
            'company_license' => 'nullable|string|max:100',
            'store_name' => 'nullable|string|max:255',
            'expertise' => 'nullable|string|max:255',
            'hourly_rate' => 'nullable|numeric|min:0',
            'skills' => 'nullable|array',
            'years_experience' => 'nullable|integer|min:0',
            'github' => 'nullable|string|max:255',
            'linkedin' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
        ]);

        $userType = 'coder';
        if ($request->has('company_name') && $request->has('company_license')) {
            $userType = 'company';
        } elseif ($request->has('store_name')) {
            $userType = 'vendor';
        } elseif ($request->has('expertise') && $request->has('hourly_rate')) {
            $userType = 'consultant';
        }

        Permission::create([
            'user_id' => $user->user_id,
            'user_type' => $userType,
            'company_name' => $request->company_name,
            'company_license' => $request->company_license,
            'store_name' => $request->store_name,
            'expertise' => $request->expertise,
            'hourly_rate' => $request->hourly_rate,
            'skills' => $request->skills,
            'years_experience' => $request->years_experience ?? 0,
            'github' => $request->github,
            'linkedin' => $request->linkedin,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'تم التسجيل بنجاح',
            'user' => [
                'id' => $user->user_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'user_type' => $userType,
            ],
            'token' => $token,
            'token_type' => 'Bearer'
        ], 201);
    }

    // تسجيل الدخول
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة'
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'الحساب غير نشط'
            ], 403);
        }

        $user->update(['last_login_at' => now()]);

        $token = $user->createToken('auth_token')->plainTextToken;
        $userType = $user->permission?->user_type ?? 'coder';

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'user' => [
                'id' => $user->user_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'user_type' => $userType,
                'avatar' => $user->avatar,
            ],
            'token' => $token,
            'token_type' => 'Bearer'
        ]);
    }
    
    // تسجيل الخروج
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الخروج بنجاح'
        ]);
    }
    
    // جلب بيانات المستخدم الحالي
    public function me(Request $request)
    {
        $user = $request->user();
        $user->load('permission');
        $userType = $user->permission?->user_type ?? 'coder';

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->user_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => $user->avatar,
                'bio' => $user->bio,
                'country' => $user->country,
                'city' => $user->city,
                'status' => $user->status,
                'user_type' => $userType,
                'profile' => $user->permission,
            ]
        ]);
    }
    
    // ========== إدارة المستخدمين (للوحة التحكم) ==========
    
    // ✅ جلب جميع المستخدمين مع دعم الفلاتر والبحث والترقيم
    public function index(Request $request)
    {
        $query = User::query();

        // ✅ فلتر حسب نوع المستخدم (من جدول permissions)
        if ($request->has('type') && $request->type != '') {
            $query->whereHas('permission', function($q) use ($request) {
                $q->where('user_type', $request->type);
            });
        }

        // ✅ فلتر حسب الحالة (status)
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        // ✅ بحث (search) في الاسم أو البريد أو الهاتف
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        // ✅ ترقيم الصفحات (paginate)
        $perPage = $request->get('per_page', 20);
        $users = $query->with('permission')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users->items(),
            'pagination' => [
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
            ]
        ]);
    }
    
    // جلب مستخدم محدد
    public function show(int $id)
    {
        $user = User::with('permission')->find($id);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->user_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'type' => $user->permission->user_type ?? 'coder',
                'status' => $user->status,
                'avatar' => $user->avatar,
                'bio' => $user->bio,
                'country' => $user->country,
                'city' => $user->city,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at
            ]
        ]);
    }
    
    // تحديث مستخدم
    public function update(Request $request,int  $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
        
        if ($request->has('name')) $user->name = $request->name;
        if ($request->has('email')) $user->email = $request->email;
        if ($request->has('phone')) $user->phone = $request->phone;
        if ($request->has('bio')) $user->bio = $request->bio;
        if ($request->has('country')) $user->country = $request->country;
        if ($request->has('city')) $user->city = $request->city;
        if ($request->filled('password')) $user->password = Hash::make($request->password);
        $user->save();
        
        if ($request->has('type')) {
            $permission = Permission::where('user_id', $user->user_id)->first();
            if ($permission) {
                $permission->user_type = $request->type;
                $permission->save();
            }
        }
        
        return response()->json([
            'success' => true,
            'message' => 'User updated successfully'
        ]);
    }
    
    // حذف مستخدم
    public function destroy(int $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
        
        Permission::where('user_id', $user->user_id)->delete();
        $user->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }
}