<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    // عرض الملف الشخصي
    public function show(Request $request)
    {
        $user = $request->user();
        $user->load('permission');
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->user_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => $user->avatar ? asset('storage/' . $user->avatar) : null,
                'bio' => $user->bio,
                'country' => $user->country,
                'city' => $user->city,
                'status' => $user->status,
                'user_type' => $user->permission?->user_type,
                'profile_details' => $user->permission
            ]
        ]);
    }
    
    // تحديث الملف الشخصي
    public function update(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'bio' => 'nullable|string|max:1000',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'github' => 'nullable|string|max:255',
            'linkedin' => 'nullable|string|max:255',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $user->update($request->only(['name', 'bio', 'country', 'city']));
        
        // تحديث البيانات الإضافية حسب نوع المستخدم
        $permission = Permission::where('user_id', $user->user_id)->first();
        
        if ($permission) {
            $permission->update($request->only(['github', 'linkedin']));
        }
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الملف الشخصي بنجاح',
            'data' => $user
        ]);
    }
    
    // ✅ تحديث بيانات إضافية حسب نوع المستخدم
    public function updateProfileDetails(Request $request)
    {
        $user = $request->user();
        $permission = Permission::where('user_id', $user->user_id)->first();
        
        if (!$permission) {
            return response()->json([
                'success' => false,
                'message' => 'Profile not found'
            ], 404);
        }
        
        $rules = [];
        
        if ($permission->user_type === 'coder') {
            $rules = [
                'skills' => 'nullable|array',
                'years_experience' => 'nullable|integer|min:0',
                'expected_salary' => 'nullable|numeric|min:0',
                'resume_url' => 'nullable|string|url',
                'github' => 'nullable|string|max:255',
                'linkedin' => 'nullable|string|max:255',
            ];
        } elseif ($permission->user_type === 'company') {
            $rules = [
                'company_name' => 'nullable|string|max:255',
                'company_license' => 'nullable|string|max:100',
                'company_description' => 'nullable|string',
                'company_website' => 'nullable|string|url',
                'company_size' => 'nullable|string|in:1-10,11-50,51-200,201-500,500+',
            ];
        } elseif ($permission->user_type === 'vendor') {
            $rules = [
                'store_name' => 'nullable|string|max:255',
                'store_description' => 'nullable|string',
                'store_logo' => 'nullable|string|url',
            ];
        } elseif ($permission->user_type === 'consultant') {
            $rules = [
                'expertise' => 'nullable|string|max:255',
                'specializations' => 'nullable|array',
                'hourly_rate' => 'nullable|numeric|min:0',
                'years_experience' => 'nullable|integer|min:0',
            ];
        }
        
        $validator = Validator::make($request->all(), $rules);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $permission->update($request->only(array_keys($rules)));
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث البيانات بنجاح',
            'data' => $permission
        ]);
    }
    
    // تغيير كلمة المرور
    public function changePassword(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'كلمة المرور الحالية غير صحيحة'
            ], 422);
        }
        
        $user->update([
            'password' => Hash::make($request->new_password)
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم تغيير كلمة المرور بنجاح'
        ]);
    }
    
    // رفع الصورة الشخصية
    public function uploadAvatar(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'avatar' => 'required|image|mimes:jpg,jpeg,png,gif|max:2048'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        // حذف الصورة القديمة إذا وجدت
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }
        
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم رفع الصورة بنجاح',
            'avatar_url' => asset('storage/' . $path)
        ]);
    }
    
    // حذف الصورة الشخصية
    public function deleteAvatar(Request $request)
    {
        $user = $request->user();
        
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->update(['avatar' => null]);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف الصورة بنجاح'
        ]);
    }
}