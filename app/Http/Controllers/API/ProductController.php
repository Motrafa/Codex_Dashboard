<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    // ✅ جلب جميع المنتجات مع دعم الفلاتر الكامل
    public function index(Request $request)
    {
        $query = Product::with('user')->withCount('comments');
        
        // ✅ فلتر حسب الحالة (status)
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        } else {
            // الوضع الافتراضي: عرض المتوفر فقط
            $query->where('status', 'available');
        }
        
        // ✅ فلتر حسب التصنيف (category)
        if ($request->has('category') && $request->category != '') {
            $query->where('category', $request->category);
        }
        
        // ✅ فلتر حسب السعر (من - إلى)
        if ($request->has('min_price') && $request->min_price != '') {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->has('max_price') && $request->max_price != '') {
            $query->where('price', '<=', $request->max_price);
        }
        
        // ✅ بحث (search) في الاسم أو الوصف
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }
        
        // ✅ ترتيب (sort)
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // ✅ ترقيم الصفحات (paginate)
        $perPage = $request->get('per_page', 20);
        $products = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $products->items(),
            'pagination' => [
                'total' => $products->total(),
                'per_page' => $products->perPage(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
            ]
        ]);
    }
    
    // عرض منتج محدد
    public function show($id)
    {
        $product = Product::with(['user', 'comments.user'])->find($id);
        
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'المنتج غير موجود'
            ], 404);
        }
        
        // زيادة عدد المشاهدات
        $product->increment('views_count');
        
        return response()->json([
            'success' => true,
            'data' => $product
        ]);
    }
    
    // إضافة منتج جديد (للبائعين فقط)
    public function store(Request $request)
    {
        $user = $request->user();
        
        // التحقق من أن المستخدم بائع
        if (!$user->isVendor()) {
            return response()->json([
                'success' => false,
                'message' => 'Only vendors can add products'
            ], 403);
        }
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required|integer',
            'price' => 'required|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
            'image' => 'nullable|string|url',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $product = Product::create([
            'user_id' => $user->user_id,
            'name' => $request->name,
            'description' => $request->description,
            'category' => $request->category,
            'price' => $request->price,
            'stock_quantity' => $request->stock_quantity ?? 0,
            'image' => $request->image,
            'status' => 'available'
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'تم إضافة المنتج بنجاح',
            'data' => $product
        ], 201);
    }
    
    // تحديث منتج
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $product = Product::find($id);
        
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'المنتج غير موجود'
            ], 404);
        }
        
        // التحقق من ملكية المنتج
        if ($product->user_id !== $user->user_id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category' => 'sometimes|integer',
            'price' => 'sometimes|numeric|min:0',
            'stock_quantity' => 'sometimes|integer|min:0',
            'image' => 'nullable|string|url',
            'status' => 'sometimes|in:available,out_of_stock,discontinued'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $product->update($request->only([
            'name', 'description', 'category', 'price', 'stock_quantity', 'image', 'status'
        ]));
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث المنتج بنجاح',
            'data' => $product
        ]);
    }
    
    // حذف منتج
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $product = Product::find($id);
        
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'المنتج غير موجود'
            ], 404);
        }
        
        // التحقق من ملكية المنتج
        if ($product->user_id !== $user->user_id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $product->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف المنتج بنجاح'
        ]);
    }
    
    // إضافة تعليق على منتج
    public function addComment(Request $request, $id)
    {
        $user = $request->user();
        $product = Product::find($id);
        
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'المنتج غير موجود'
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
            'product_id' => $product->id,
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
    
    // منتجات البائع
    public function vendorProducts(Request $request)
    {
        $user = $request->user();
        
        if (!$user->isVendor()) {
            return response()->json([
                'success' => false,
                'message' => 'Only vendors can access'
            ], 403);
        }
        
        $products = Product::where('user_id', $user->user_id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }
}