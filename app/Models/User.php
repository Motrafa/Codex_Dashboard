<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $table = 'users';
    protected $primaryKey = 'user_id';
    
    protected $fillable = [
        'user_id', 'name', 'email', 'password', 'phone',
        'avatar', 'bio', 'country', 'city', 'status', 'last_login_at'
    ];

    protected $hidden = ['password', 'remember_token'];
    
    protected $casts = [
        'last_login_at' => 'datetime'
    ];

    // العلاقة مع جدول permissions (نوع المستخدم)
    public function permission()
    {
        return $this->hasOne(Permission::class, 'user_id', 'user_id');
    }
    
    // جلب نوع المستخدم (Accessor)
    public function getUserTypeAttribute()
    {
        return $this->permission?->user_type ?? 'coder';
    }
    
    // التحقق من نوع المستخدم
    public function isCoder(): bool
    {
        return $this->permission?->user_type === 'coder';
    }
    
    public function isCompany(): bool
    {
        return $this->permission?->user_type === 'company';
    }
    
    public function isVendor(): bool
    {
        return $this->permission?->user_type === 'vendor';
    }
    
    public function isConsultant(): bool
    {
        return $this->permission?->user_type === 'consultant';
    }
    
    public function isAdmin(): bool
    {
        return $this->permission?->user_type === 'admin';
    }

    // العلاقات الأخرى
    public function software()
    {
        return $this->hasMany(Software::class, 'user_id', 'user_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'user_id', 'user_id');
    }

    public function dbAis()
    {
        return $this->hasMany(DbAi::class, 'user_id', 'user_id');
    }

    public function reserves()
    {
        return $this->hasMany(Reserve::class, 'user_id', 'user_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'user_id', 'user_id');
    }

    public function advertisementJobs()
    {
        return $this->hasMany(AdvertisementJob::class, 'user_id', 'user_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id', 'user_id');
    }

    public function contacts()
    {
        return $this->hasMany(Contact::class, 'user_id', 'user_id');
    }

    public function callLogs()
    {
        return $this->hasMany(CallLog::class, 'user_id', 'user_id');
    }

    public function chatSessions()
    {
        return $this->hasMany(ChatSession::class, 'user_id', 'user_id');
    }
}