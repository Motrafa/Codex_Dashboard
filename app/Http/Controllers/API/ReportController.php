<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    // جلب جميع التقارير (لأدمن فقط)
    public function index(Request $request)
    {
        $query = Report::query();
        
        // فلتر حسب النوع
        if ($request->has('type') && $request->type != '') {
            $query->where('type', $request->type);
        }
        
        // فلتر حسب الحالة
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }
        
        $reports = $query->with('user')->paginate($request->get('per_page', 20));
        
        return response()->json([
            'success' => true,
            'data' => $reports->items(),
            'pagination' => [
                'total' => $reports->total(),
                'per_page' => $reports->perPage(),
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
            ]
        ]);
    }
    
    // إضافة تقرير جديد
    public function store(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:user,product,job,consultation',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $report = Report::create([
            'user_id' => $user->user_id,
            'name' => $request->name,
            'content' => $request->content,
            'type' => $request->type,
            'status' => 'pending'
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إضافة التقرير بنجاح',
            'data' => $report
        ], 201);
    }
    
    // جلب تقرير محدد
    public function show($id)
    {
        $report = Report::with('user')->find($id);
        
        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'التقرير غير موجود'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $report
        ]);
    }
    
    // تحديث تقرير (لأدمن فقط)
    public function update(Request $request, $id)
    {
        $report = Report::find($id);
        
        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'التقرير غير موجود'
            ], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:pending,reviewed,resolved',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $report->update($request->only(['status']));
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث التقرير بنجاح',
            'data' => $report
        ]);
    }
    
    // حذف تقرير (لأدمن فقط)
    public function destroy($id)
    {
        $report = Report::find($id);
        
        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'التقرير غير موجود'
            ], 404);
        }
        
        $report->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف التقرير بنجاح'
        ]);
    }
}