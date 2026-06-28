<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Reserve;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReserveController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Reserve::where('user_id', $user->user_id);
        
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }
        
        $reserves = $query->paginate($request->get('per_page', 20));
        
        return response()->json([
            'success' => true,
            'data' => $reserves->items(),
            'pagination' => [
                'total' => $reserves->total(),
                'per_page' => $reserves->perPage(),
                'current_page' => $reserves->currentPage(),
                'last_page' => $reserves->lastPage(),
            ]
        ]);
    }
    
    public function store(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'product' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'time' => 'required|integer',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $reserve = Reserve::create([
            'user_id' => $user->user_id,
            'product' => $request->product,
            'quantity' => $request->quantity,
            'time' => $request->time,
            'status' => 'pending'
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إضافة الحجز بنجاح',
            'data' => $reserve
        ], 201);
    }
    
    public function show($id)
    {
        $user = request()->user();
        
        $reserve = Reserve::where('id_reserve', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$reserve) {
            return response()->json([
                'success' => false,
                'message' => 'الحجز غير موجود'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $reserve
        ]);
    }
    
    public function update(Request $request, $id)
    {
        $user = request()->user();
        
        $reserve = Reserve::where('id_reserve', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$reserve) {
            return response()->json([
                'success' => false,
                'message' => 'الحجز غير موجود'
            ], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'quantity' => 'sometimes|integer|min:1',
            'time' => 'sometimes|integer',
            'status' => 'sometimes|in:pending,confirmed,cancelled',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $reserve->update($request->only(['quantity', 'time', 'status']));
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الحجز بنجاح',
            'data' => $reserve
        ]);
    }
    
    public function destroy(int $id)
    {
        $user = request()->user();
        
        $reserve = Reserve::where('id_reserve', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$reserve) {
            return response()->json([
                'success' => false,
                'message' => 'الحجز غير موجود'
            ], 404);
        }
        
        $reserve->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف الحجز بنجاح'
        ]);
    }
    
    public function cancel(int $id)
    {
        $user = request()->user();
        
        $reserve = Reserve::where('id_reserve', $id)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$reserve) {
            return response()->json([
                'success' => false,
                'message' => 'الحجز غير موجود'
            ], 404);
        }
        
        $reserve->update(['status' => 'cancelled']);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إلغاء الحجز بنجاح'
        ]);
    }
}