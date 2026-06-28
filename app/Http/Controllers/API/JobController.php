<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AdvertisementJob;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class JobController extends Controller
{
    // ✅ جلب جميع الوظائف مع دعم الفلاتر الكامل
    public function index(Request $request)
    {
        $query = AdvertisementJob::with('user')->withCount('comments');
        
        // ✅ فلتر حسب الحالة (status)
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        } else {
            // الوضع الافتراضي: عرض المفتوحة فقط
            $query->where('status', 'open');
        }
        
        // ✅ فلتر حسب الموعد النهائي (deadline)
        if ($request->has('show_expired') && $request->show_expired == 'true') {
            // عرض جميع الوظائف (بما فيها المنتهية)
        } else {
            // عرض الوظائف التي لم ينته موعدها
            $query->where(function($q) {
                $q->whereNull('deadline')->orWhere('deadline', '>=', now());
            });
        }
        
        // ✅ فلتر حسب نوع الوظيفة (job_type)
        if ($request->has('job_type') && $request->job_type != '') {
            $query->where('job_type', $request->job_type);
        }
        
        // ✅ فلتر حسب الموقع (location)
        if ($request->has('location') && $request->location != '') {
            $query->where('location', 'LIKE', '%' . $request->location . '%');
        }
        
        // ✅ فلتر حسب الحد الأدنى للإعجابات (min_likes)
        if ($request->has('min_likes') && $request->min_likes != '') {
            $query->where('numberOfLike', '>=', $request->min_likes);
        }
        
        // ✅ بحث (search) في العنوان أو الوصف
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name_job', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }
        
        // ✅ ترتيب (sort)
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // ✅ ترقيم الصفحات (paginate)
        $perPage = $request->get('per_page', 20);
        $jobs = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $jobs->items(),
            'pagination' => [
                'total' => $jobs->total(),
                'per_page' => $jobs->perPage(),
                'current_page' => $jobs->currentPage(),
                'last_page' => $jobs->lastPage(),
            ]
        ]);
    }
    
    // عرض وظيفة محددة
    public function show($id)
    {
        $job = AdvertisementJob::with(['user', 'comments.user'])->find($id);
        
        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'الوظيفة غير موجودة'
            ], 404);
        }
        
        // زيادة عدد المشاهدات
        $job->increment('views_count');
        
        return response()->json([
            'success' => true,
            'data' => $job
        ]);
    }
    
    // إنشاء وظيفة جديدة (للشركات فقط)
    public function store(Request $request)
    {
        $user = $request->user();
        
        // التحقق من أن المستخدم شركة
        if (!$user->isCompany()) {
            return response()->json([
                'success' => false,
                'message' => 'Only companies can post jobs'
            ], 403);
        }
        
        $validator = Validator::make($request->all(), [
            'name_job' => 'required|string|max:255',
            'description' => 'required|string',
            'location' => 'nullable|string|max:255',
            'job_type' => 'required|in:full_time,part_time,remote,freelance',
            'deadline' => 'nullable|date|after:today',
            'image' => 'nullable|string|url',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $job = AdvertisementJob::create([
            'user_id' => $user->user_id,
            'name_job' => $request->name_job,
            'description' => $request->description,
            'location' => $request->location,
            'job_type' => $request->job_type,
            'deadline' => $request->deadline,
            'image' => $request->image,
            'numberOfLike' => 0,
            'status' => 'open'
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم نشر الوظيفة بنجاح',
            'data' => $job
        ], 201);
    }
    
    // تحديث وظيفة
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $job = AdvertisementJob::find($id);
        
        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'الوظيفة غير موجودة'
            ], 404);
        }
        
        // التحقق من ملكية الوظيفة
        if ($job->user_id !== $user->user_id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $validator = Validator::make($request->all(), [
            'name_job' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'location' => 'nullable|string|max:255',
            'job_type' => 'sometimes|in:full_time,part_time,remote,freelance',
            'deadline' => 'nullable|date|after:today',
            'status' => 'sometimes|in:open,closed,cancelled',
            'image' => 'nullable|string|url',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $job->update($request->only([
            'name_job', 'description', 'location', 'job_type', 'deadline', 'status', 'image'
        ]));
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الوظيفة بنجاح',
            'data' => $job
        ]);
    }
    
    // حذف وظيفة
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $job = AdvertisementJob::find($id);
        
        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'الوظيفة غير موجودة'
            ], 404);
        }
        
        // التحقق من ملكية الوظيفة
        if ($job->user_id !== $user->user_id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $job->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف الوظيفة بنجاح'
        ]);
    }
    
    // إعجاب بوظيفة
    public function like($id)
    {
        $job = AdvertisementJob::find($id);
        
        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'الوظيفة غير موجودة'
            ], 404);
        }
        
        $job->increment('numberOfLike');
        
        return response()->json([
            'success' => true,
            'message' => 'تم الإعجاب بالوظيفة',
            'likes_count' => $job->numberOfLike
        ]);
    }
    
    // إضافة تعليق على وظيفة
    public function addComment(Request $request, $id)
    {
        $user = $request->user();
        $job = AdvertisementJob::find($id);
        
        if (!$job) {
            return response()->json([
                'success' => false,
                'message' => 'الوظيفة غير موجودة'
            ], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'content' => 'required|string|min:3|max:1000'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $comment = Comment::create([
            'user_id' => $user->user_id,
            'job_id' => $job->id_job,
            'nameOfUser' => $user->name,
            'content' => $request->content,
            'status' => 'approved'
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إضافة التعليق بنجاح',
            'data' => $comment
        ], 201);
    }
    
    // وظائف الشركة
    public function companyJobs(Request $request)
    {
        $user = $request->user();
        
        if (!$user->isCompany()) {
            return response()->json([
                'success' => false,
                'message' => 'Only companies can access'
            ], 403);
        }
        
        $jobs = AdvertisementJob::where('user_id', $user->user_id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return response()->json([
            'success' => true,
            'data' => $jobs
        ]);
    }
}