<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ShopController extends Controller
{
    // ==================== سلة التسوق ====================
    
    public function getCart(Request $request)
    {
        $user = $request->user();
        $cart = Cart::with('items.product')->firstOrCreate([
            'user_id' => $user->user_id
        ]);
        
        $total = $cart->items->sum(function($item) {
            return $item->quantity * $item->price;
        });
        
        return response()->json([
            'success' => true,
            'data' => [
                'cart_id' => $cart->cart_id,
                'items' => $cart->items,
                'total' => $total,
                'count' => $cart->items->count()
            ]
        ]);
    }
    
    public function addToCart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:99'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $user = $request->user();
        $product = Product::find($request->product_id);
        
        if ($product->stock_quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'الكمية المطلوبة غير متوفرة'
            ], 400);
        }
        
        $cart = Cart::firstOrCreate(['user_id' => $user->user_id]);
        
        $cartItem = $cart->items()->where('product_id', $product->id)->first();
        
        if ($cartItem) {
            $cartItem->increment('quantity', $request->quantity);
        } else {
            CartItem::create([
                'cart_id' => $cart->cart_id,
                'product_id' => $product->id,
                'quantity' => $request->quantity,
                'price' => $product->price
            ]);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'تم إضافة المنتج إلى السلة'
        ]);
    }
    
    public function updateCartItem(Request $request, $itemId)
    {
        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer|min:0|max:99'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $user = $request->user();
        $cart = Cart::where('user_id', $user->user_id)->first();
        
        if (!$cart) {
            return response()->json(['message' => 'السلة غير موجودة'], 404);
        }
        
        $cartItem = CartItem::where('cart_id', $cart->cart_id)
            ->where('cart_item_id', $itemId)
            ->first();
        
        if (!$cartItem) {
            return response()->json(['message' => 'المنتج غير موجود في السلة'], 404);
        }
        
        if ($request->quantity <= 0) {
            $cartItem->delete();
        } else {
            $cartItem->update(['quantity' => $request->quantity]);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'تم تحديث السلة'
        ]);
    }
    
    public function removeFromCart($itemId)
    {
        $user = request()->user();
        $cart = Cart::where('user_id', $user->user_id)->first();
        
        if ($cart) {
            CartItem::where('cart_id', $cart->cart_id)
                ->where('cart_item_id', $itemId)
                ->delete();
        }
        
        return response()->json([
            'success' => true,
            'message' => 'تم حذف المنتج من السلة'
        ]);
    }
    
    public function clearCart(Request $request)
    {
        $user = $request->user();
        $cart = Cart::where('user_id', $user->user_id)->first();
        
        if ($cart) {
            CartItem::where('cart_id', $cart->cart_id)->delete();
        }
        
        return response()->json([
            'success' => true,
            'message' => 'تم تفريغ السلة'
        ]);
    }
    
    // ==================== الطلبات والدفع ====================
    
    public function createOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'shipping_address' => 'required|string',
            'payment_method' => 'required|in:paypal,stripe,cod,bank_transfer'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $user = $request->user();
        $cart = Cart::with('items.product')->where('user_id', $user->user_id)->first();
        
        if (!$cart || $cart->items->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'السلة فارغة'
            ], 400);
        }
        
        foreach ($cart->items as $item) {
            if ($item->product->stock_quantity < $item->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => "المنتج {$item->product->name} غير متوفر بالكمية المطلوبة"
                ], 400);
            }
        }
        
        DB::beginTransaction();
        
        try {
            $subtotal = $cart->items->sum(function($item) {
                return $item->quantity * $item->price;
            });
            
            $tax = $subtotal * 0.15;
            $shippingCost = 25;
            $total = $subtotal + $tax + $shippingCost;
            
            $order = Order::create([
                'order_number' => Order::generateOrderNumber(),
                'user_id' => $user->user_id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $user->phone,
                'shipping_address' => $request->shipping_address,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'payment_method' => $request->payment_method,
                'status' => 'pending',
                'payment_status' => 'unpaid'
            ]);
            
            foreach ($cart->items as $item) {
                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $item->product_id,
                    'vendor_id' => $item->product->user_id,
                    'product_name' => $item->product->name,
                    'product_image' => $item->product->image,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->price,
                    'total_price' => $item->quantity * $item->price
                ]);
                
                $item->product->decrement('stock_quantity', $item->quantity);
            }
            
            CartItem::where('cart_id', $cart->cart_id)->delete();
            
            DB::commit();
            
            if ($request->payment_method === 'cod') {
                $order->update(['payment_status' => 'paid', 'status' => 'processing']);
                
                Payment::create([
                    'order_id' => $order->order_id,
                    'user_id' => $user->user_id,
                    'transaction_id' => 'COD-' . $order->order_number,
                    'payment_method' => 'cod',
                    'status' => 'completed',
                    'amount' => $total,
                    'paid_at' => now()
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الطلب بنجاح',
                'data' => $order
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }
    
    // ✅ جلب الطلبات مع دعم الفلاتر والبحث والترقيم
    public function getOrders(Request $request)
    {
        $user = $request->user();
        $query = Order::where('user_id', $user->user_id)->with('items.product');
        
        // ✅ فلتر حسب حالة الطلب (status)
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }
        
        // ✅ فلتر حسب حالة الدفع (payment_status)
        if ($request->has('payment_status') && $request->payment_status != '') {
            $query->where('payment_status', $request->payment_status);
        }
        
        // ✅ فلتر حسب طريقة الدفع (payment_method)
        if ($request->has('payment_method') && $request->payment_method != '') {
            $query->where('payment_method', $request->payment_method);
        }
        
        // ✅ فلتر حسب التاريخ (من - إلى)
        if ($request->has('from_date') && $request->from_date != '') {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date') && $request->to_date != '') {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        
        // ✅ فلتر حسب نطاق السعر (من - إلى)
        if ($request->has('min_total') && $request->min_total != '') {
            $query->where('total', '>=', $request->min_total);
        }
        if ($request->has('max_total') && $request->max_total != '') {
            $query->where('total', '<=', $request->max_total);
        }
        
        // ✅ بحث (search) في رقم الطلب أو اسم العميل
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_email', 'LIKE', "%{$search}%");
            });
        }
        
        // ✅ ترتيب (sort)
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // ✅ ترقيم الصفحات (paginate)
        $perPage = $request->get('per_page', 10);
        $orders = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'pagination' => [
                'total' => $orders->total(),
                'per_page' => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
            ]
        ]);
    }
    
    public function getOrder($orderId)
    {
        $user = request()->user();
        
        $order = Order::where('order_id', $orderId)
            ->where('user_id', $user->user_id)
            ->with(['items.product', 'payment'])
            ->first();
        
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'الطلب غير موجود'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }
    
    public function cancelOrder($orderId)
    {
        $user = request()->user();
        
        $order = Order::where('order_id', $orderId)
            ->where('user_id', $user->user_id)
            ->first();
        
        if (!$order) {
            return response()->json(['message' => 'الطلب غير موجود'], 404);
        }
        
        if (!$order->canBeCancelled()) {
            return response()->json([
                'message' => 'لا يمكن إلغاء هذا الطلب في مرحلته الحالية'
            ], 400);
        }
        
        DB::beginTransaction();
        
        try {
            foreach ($order->items as $item) {
                $item->product->increment('stock_quantity', $item->quantity);
            }
            
            $order->update(['status' => 'cancelled']);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'تم إلغاء الطلب بنجاح'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }
}