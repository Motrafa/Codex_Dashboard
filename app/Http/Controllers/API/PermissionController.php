<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PermissionController extends Controller
{
    // جلب جميع الصلاحيات (لأدمن فقط)
    public function index(Request $request)
    {
        $permissions = Permission::with('user')->paginate($request->get('per_page', 20));
        
        return response()->json([
            'success' => true,
            'data' => $permissions->items(),
            'pagination' => [
                'total' => $permissions->total(),
                'per_page' => $permissions->perPage(),
                'current_page' => $permissions->currentPage(),
                'last_page' => $permissions->lastPage(),
            ]
        ]);
    }
    
    // جلب صلاحية محددة
    public function show($id)
    {
        $permission = Permission::with('user')->find($id);
        
        if (!$permission) {
            return response()->json([
                'success' => false,
                'message' => 'الصلاحية غير موجودة'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $permission
        ]);
    }
    
    // تحديث صلاحيات مستخدم
    public function update(Request $request, $userId)
    {
        $user = User::find($userId);
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم غير موجود'
            ], 404);
        }
        
        $permission = Permission::where('user_id', $userId)->first();
        
        if (!$permission) {
            $permission = new Permission(['user_id' => $userId]);
        }
        
        $validator = Validator::make($request->all(), [
            'user_type' => 'sometimes|in:coder,company,vendor,consultant,admin',
            'company_name' => 'nullable|string|max:255',
            'company_license' => 'nullable|string|max:100',
            'store_name' => 'nullable|string|max:255',
            'expertise' => 'nullable|string|max:255',
            'hourly_rate' => 'nullable|numeric|min:0',
            'skills' => 'nullable|array',
            'years_experience' => 'nullable|integer|min:0',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $permission->fill($request->all());
        $permission->save();
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الصلاحيات بنجاح',
            'data' => $permission
        ]);
    }
}