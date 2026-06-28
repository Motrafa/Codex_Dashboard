<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\CallLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    // ✅ جلب جميع جهات الاتصال مع دعم الفلاتر والبحث والترقيم
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Contact::where('user_id', $user->user_id);
        
        // ✅ فلتر حسب النوع (type)
        if ($request->has('type') && $request->type != '') {
            $query->where('type', $request->type);
        }
        
        // ✅ فلتر حسب الحالة (محظور / مفضل)
        if ($request->has('is_blocked') && $request->is_blocked != '') {
            $query->where('is_blocked', $request->is_blocked == 'true');
        }
        if ($request->has('is_favorite') && $request->is_favorite != '') {
            $query->where('is_favorite', $request->is_favorite == 'true');
        }
        
        // ✅ بحث (search) في الاسم أو رقم الهاتف أو البريد
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('phone_number', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }
        
        // ✅ ترتيب (sort)
        $sortBy = $request->get('sort_by', 'name');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);
        
        // ✅ ترقيم الصفحات (paginate)
        $perPage = $request->get('per_page', 50);
        $contacts = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $contacts->items(),
            'pagination' => [
                'total' => $contacts->total(),
                'per_page' => $contacts->perPage(),
                'current_page' => $contacts->currentPage(),
                'last_page' => $contacts->lastPage(),
            ]
        ]);
    }
    
    // إضافة جهة اتصال جديدة
    public function store(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|string|unique:contacts,phone_number,NULL,contact_id,user_id,' . $user->user_id,
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|max:150',
            'type' => 'nullable|in:coder,company,vendor,consultant,other',
            'notes' => 'nullable|string|max:500'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $contact = Contact::create([
            'user_id' => $user->user_id,
            'phone_number' => $request->phone_number,
            'name' => $request->name,
            'email' => $request->email,
            'type' => $request->type ?? 'other',
            'notes' => $request->notes
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إضافة جهة الاتصال بنجاح',
            'data' => $contact
        ], 201);
    }
    
    // تحديث جهة اتصال
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $contact = Contact::where('contact_id', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'جهة الاتصال غير موجودة'
            ], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:100',
            'email' => 'nullable|email|max:150',
            'type' => 'nullable|in:coder,company,vendor,consultant,other',
            'notes' => 'nullable|string|max:500'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $contact->update($request->only(['name', 'email', 'type', 'notes']));
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث جهة الاتصال بنجاح',
            'data' => $contact
        ]);
    }
    
    // حذف جهة اتصال
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $contact = Contact::where('contact_id', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'جهة الاتصال غير موجودة'
            ], 404);
        }
        
        $contact->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف جهة الاتصال بنجاح'
        ]);
    }
    
    // حظر جهة اتصال
    public function block(Request $request, $id)
    {
        $user = $request->user();
        $contact = Contact::where('contact_id', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'جهة الاتصال غير موجودة'
            ], 404);
        }
        
        $contact->update(['is_blocked' => true]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم حظر جهة الاتصال بنجاح'
        ]);
    }
    
    // إلغاء حظر جهة اتصال
    public function unblock(Request $request, $id)
    {
        $user = $request->user();
        $contact = Contact::where('contact_id', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'جهة الاتصال غير موجودة'
            ], 404);
        }
        
        $contact->update(['is_blocked' => false]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إلغاء حظر جهة الاتصال بنجاح'
        ]);
    }
    
    // إضافة إلى المفضلة
    public function favorite(Request $request, $id)
    {
        $user = $request->user();
        $contact = Contact::where('contact_id', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'جهة الاتصال غير موجودة'
            ], 404);
        }
        
        $contact->update(['is_favorite' => !$contact->is_favorite]);
        
        return response()->json([
            'success' => true,
            'message' => $contact->is_favorite ? 'تم إضافة إلى المفضلة' : 'تم إزالة من المفضلة',
            'is_favorite' => $contact->is_favorite
        ]);
    }
    
    // التعرف على رقم هاتف
    public function recognize(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|string'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $phoneNumber = $request->phone_number;
        
        // 1. البحث في جهات اتصال المستخدم
        $contact = Contact::where('user_id', $user->user_id)
            ->where('phone_number', $phoneNumber)
            ->first();
        
        if ($contact) {
            return response()->json([
                'success' => true,
                'recognized' => true,
                'source' => 'contacts',
                'data' => [
                    'name' => $contact->name,
                    'phone' => $contact->phone_number,
                    'email' => $contact->email,
                    'type' => $contact->type,
                    'is_blocked' => $contact->is_blocked,
                    'is_favorite' => $contact->is_favorite,
                ]
            ]);
        }
        
        // 2. البحث في جدول المستخدمين
        $registeredUser = User::where('phone', $phoneNumber)->first();
        
        if ($registeredUser) {
            $userType = $registeredUser->permission?->user_type ?? 'coder';
            
            return response()->json([
                'success' => true,
                'recognized' => true,
                'source' => 'users',
                'data' => [
                    'name' => $registeredUser->name,
                    'phone' => $registeredUser->phone,
                    'email' => $registeredUser->email,
                    'type' => $userType,
                    'is_registered' => true,
                ]
            ]);
        }
        
        // 3. غير معروف
        return response()->json([
            'success' => true,
            'recognized' => false,
            'source' => null,
            'data' => [
                'phone' => $phoneNumber,
                'name' => 'رقم غير معروف'
            ]
        ]);
    }
    
    // تسجيل مكالمة
    public function logCall(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|string',
            'call_type' => 'required|in:incoming,outgoing,missed,rejected',
            'duration_seconds' => 'nullable|integer|min:0',
            'notes' => 'nullable|string'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        // محاولة التعرف على الاسم
        $contact = Contact::where('user_id', $user->user_id)
            ->where('phone_number', $request->phone_number)
            ->first();
        
        $contactName = $contact ? $contact->name : null;
        
        if (!$contactName) {
            $registeredUser = User::where('phone', $request->phone_number)->first();
            $contactName = $registeredUser ? $registeredUser->name : null;
        }
        
        $callLog = CallLog::create([
            'user_id' => $user->user_id,
            'phone_number' => $request->phone_number,
            'contact_name' => $contactName,
            'call_type' => $request->call_type,
            'duration_seconds' => $request->duration_seconds ?? 0,
            'call_time' => now(),
            'is_recognized' => !is_null($contactName),
            'notes' => $request->notes
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل المكالمة بنجاح',
            'data' => $callLog
        ]);
    }
    
    // ✅ جلب سجل المكالمات مع دعم الفلاتر
    public function getCallLogs(Request $request)
    {
        $user = $request->user();
        $query = CallLog::where('user_id', $user->user_id);
        
        // ✅ فلتر حسب نوع المكالمة
        if ($request->has('call_type') && $request->call_type != '') {
            $query->where('call_type', $request->call_type);
        }
        
        // ✅ فلتر حسب التاريخ (من - إلى)
        if ($request->has('from_date') && $request->from_date != '') {
            $query->whereDate('call_time', '>=', $request->from_date);
        }
        if ($request->has('to_date') && $request->to_date != '') {
            $query->whereDate('call_time', '<=', $request->to_date);
        }
        
        // ✅ بحث في رقم الهاتف أو اسم جهة الاتصال
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('phone_number', 'LIKE', "%{$search}%")
                  ->orWhere('contact_name', 'LIKE', "%{$search}%");
            });
        }
        
        // ✅ ترتيب
        $sortBy = $request->get('sort_by', 'call_time');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // ✅ ترقيم الصفحات
        $perPage = $request->get('per_page', 50);
        $logs = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $logs->items(),
            'pagination' => [
                'total' => $logs->total(),
                'per_page' => $logs->perPage(),
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
            ]
        ]);
    }
    
    // المكالمات الفائتة
    public function missedCalls(Request $request)
    {
        $user = $request->user();
        
        $missedCalls = CallLog::where('user_id', $user->user_id)
            ->where('call_type', 'missed')
            ->orderBy('call_time', 'desc')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $missedCalls,
            'count' => $missedCalls->count()
        ]);
    }
    
    // جهات الاتصال المفضلة
    public function favorites(Request $request)
    {
        $user = $request->user();
        
        $favorites = Contact::where('user_id', $user->user_id)
            ->where('is_favorite', true)
            ->orderBy('name')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $favorites
        ]);
    }
    
    // جهات الاتصال المحظورة
    public function blocked(Request $request)
    {
        $user = $request->user();
        
        $blocked = Contact::where('user_id', $user->user_id)
            ->where('is_blocked', true)
            ->orderBy('name')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $blocked
        ]);
    }
    
    // البحث في جهات الاتصال
    public function search(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'keyword' => 'required|string|min:2'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $keyword = $request->keyword;
        
        $contacts = Contact::where('user_id', $user->user_id)
            ->where(function($q) use ($keyword) {
                $q->where('name', 'LIKE', "%{$keyword}%")
                  ->orWhere('phone_number', 'LIKE', "%{$keyword}%")
                  ->orWhere('email', 'LIKE', "%{$keyword}%");
            })
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $contacts,
            'count' => $contacts->count()
        ]);
    }
}