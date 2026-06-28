<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Software;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ConsultationController extends Controller
{
    // ✅ جلب جميع الاستشارات مع دعم الفلاتر والبحث والترقيم
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Software::query();
        
        // ✅ تحديد نطاق الاستشارات حسب نوع المستخدم
        if ($user->isCoder()) {
            // المبرمج يرى استشاراته (التي طلبها)
            $query->where('user_id', $user->user_id);
        } elseif ($user->isConsultant()) {
            // المستشار يرى الاستشارات الموجهة له
            $query->where('consultant_id', $user->user_id);
        }
        // الأدمن يرى جميع الاستشارات
        
        // ✅ فلتر حسب الحالة (status)
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }
        
        // ✅ فلتر حسب السعر (من - إلى)
        if ($request->has('min_price') && $request->min_price != '') {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->has('max_price') && $request->max_price != '') {
            $query->where('price', '<=', $request->max_price);
        }
        
        // ✅ فلتر حسب التاريخ (من - إلى)
        if ($request->has('from_date') && $request->from_date != '') {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date') && $request->to_date != '') {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        
        // ✅ بحث (search) في العنوان أو الوصف
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name_consulting', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }
        
        // ✅ ترتيب (sort)
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // ✅ ترقيم الصفحات (paginate)
        $perPage = $request->get('per_page', 20);
        $consultations = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $consultations->items(),
            'pagination' => [
                'total' => $consultations->total(),
                'per_page' => $consultations->perPage(),
                'current_page' => $consultations->currentPage(),
                'last_page' => $consultations->lastPage(),
            ]
        ]);
    }
    
    // عرض استشارة محددة
    public function show($id)
    {
        $consultation = Software::find($id);
        
        if (!$consultation) {
            return response()->json([
                'success' => false,
                'message' => 'الاستشارة غير موجودة'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $consultation
        ]);
    }
    
    // طلب استشارة جديدة (للمبرمجين)
    public function store(Request $request)
    {
        $user = $request->user();
        
        if (!$user->isCoder()) {
            return response()->json([
                'success' => false,
                'message' => 'Only coders can request consultations'
            ], 403);
        }
        
        $validator = Validator::make($request->all(), [
            'name_consulting' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $consultation = Software::create([
            'user_id' => $user->user_id,
            'name_consulting' => $request->name_consulting,
            'description' => $request->description,
            'price' => $request->price ?? 0,
            'status' => 'pending'
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إرسال طلب الاستشارة بنجاح',
            'data' => $consultation
        ], 201);
    }
    
    // الرد على استشارة (للمستشارين)
    public function answer(Request $request, $id)
    {
        $user = $request->user();
        
        if (!$user->isConsultant()) {
            return response()->json([
                'success' => false,
                'message' => 'Only consultants can answer consultations'
            ], 403);
        }
        
        $consultation = Software::find($id);
        
        if (!$consultation) {
            return response()->json([
                'success' => false,
                'message' => 'الاستشارة غير موجودة'
            ], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'answer' => 'required|string'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $consultation->update([
            'answer' => $request->answer,
            'status' => 'answered',
            'consultant_id' => $user->user_id,
            'answered_at' => now()
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إرسال الرد بنجاح',
            'data' => $consultation
        ]);
    }
    
    // إغلاق استشارة
    public function close($id)
    {
        $consultation = Software::find($id);
        
        if (!$consultation) {
            return response()->json([
                'success' => false,
                'message' => 'الاستشارة غير موجودة'
            ], 404);
        }
        
        $consultation->update(['status' => 'closed']);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إغلاق الاستشارة بنجاح'
        ]);
    }
    
    // ✅ تحديث استشارة (للمستشار أو صاحب الاستشارة)
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $consultation = Software::find($id);
        
        if (!$consultation) {
            return response()->json([
                'success' => false,
                'message' => 'الاستشارة غير موجودة'
            ], 404);
        }
        
        // التحقق من الصلاحية
        if ($consultation->user_id != $user->user_id && $consultation->consultant_id != $user->user_id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $validator = Validator::make($request->all(), [
            'name_consulting' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $consultation->update($request->only(['name_consulting', 'description', 'price']));
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الاستشارة بنجاح',
            'data' => $consultation
        ]);
    }
    
    // ✅ حذف استشارة
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $consultation = Software::find($id);
        
        if (!$consultation) {
            return response()->json([
                'success' => false,
                'message' => 'الاستشارة غير موجودة'
            ], 404);
        }
        
        // التحقق من الصلاحية
        if ($consultation->user_id != $user->user_id && $consultation->consultant_id != $user->user_id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $consultation->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف الاستشارة بنجاح'
        ]);
    }
}