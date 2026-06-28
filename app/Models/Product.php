<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $table = 'products';
    
    protected $fillable = [
        'id', 'category', 'user_id', 'price', 'name', 'image',
        'description', 'stock_quantity', 'status',
        // إضافة أعمدة البيع الجديدة
        'sales_count', 'discount_percent', 'is_on_sale', 'sale_ends_at'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'is_on_sale' => 'boolean',
        'sale_ends_at' => 'datetime'
    ];

    // ========== العلاقات الموجودة ==========
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'product_id', 'id');
    }
    
    // ========== العلاقات الجديدة للمتجر ==========
    
    public function orders()
    {
        return $this->belongsToMany(Order::class, 'order_items', 'product_id', 'order_id')
                    ->withPivot('quantity', 'unit_price', 'total_price');
    }
    
    public function carts()
    {
        return $this->belongsToMany(Cart::class, 'cart_items', 'product_id', 'cart_id')
                    ->withPivot('quantity', 'price');
    }
    
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'product_id', 'id');
    }
    
    // ========== دوال المساعدة الموجودة ==========
    
    public function isInStock(): bool
    {
        return $this->status === 'available' && $this->stock_quantity > 0;
    }
    
    // ========== دوال البيع الجديدة ==========
    
    /**
     * جلب السعر الحالي (بعد الخصم)
     */
    public function getCurrentPrice(): float
    {
        if ($this->isOnSale()) {
            return $this->price - ($this->price * $this->discount_percent / 100);
        }
        return $this->price;
    }
    
    /**
     * هل المنتج عليه عرض؟
     */
    public function isOnSale(): bool
    {
        return $this->is_on_sale && ($this->sale_ends_at === null || $this->sale_ends_at > now());
    }
    
    /**
     * زيادة عدد المبيعات
     */
    public function incrementSales(int $quantity = 1): void
    {
        $this->increment('sales_count', $quantity);
    }
    
    /**
     * تقليل كمية المخزون
     */
    public function decrementStock(int $quantity = 1): void
    {
        $this->decrement('stock_quantity', $quantity);
    }
    
    /**
     * زيادة كمية المخزون (للمرتجعات)
     */
    public function incrementStock(int $quantity = 1): void
    {
        $this->increment('stock_quantity', $quantity);
    }
    
    /**
     * نص حالة المنتج
     */
    public function getStockStatus(): string
    {
        if (!$this->isInStock()) {
            return 'غير متوفر';
        }
        if ($this->stock_quantity <= 5) {
            return 'متوفر - كمية محدودة';
        }
        return 'متوفر';
    }
    
    /**
     * نسبة الخصم المئوية
     */
    public function getDiscountPercent(): float
    {
        if ($this->isOnSale()) {
            return $this->discount_percent;
        }
        return 0;
    }
    
    /**
     * قيمة الخصم
     */
    public function getDiscountValue(): float
    {
        if ($this->isOnSale()) {
            return $this->price * $this->discount_percent / 100;
        }
        return 0;
    }
}