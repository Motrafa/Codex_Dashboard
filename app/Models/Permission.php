<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $table = 'permissions';
    protected $primaryKey = 'permission_id';
    
    protected $fillable = [
        'permission_id', 'user_id', 'user_type',
        'company_name', 'company_license', 'company_description',
        'store_name', 'store_verified', 'store_description',
        'expertise', 'specializations', 'hourly_rate',
        'skills', 'years_experience', 'expected_salary', 'resume_url',
        'github', 'linkedin', 'rating', 'total_reviews'
    ];

    protected $casts = [
        'specializations' => 'array',
        'skills' => 'array',
        'store_verified' => 'boolean',
        'hourly_rate' => 'decimal:2',
        'expected_salary' => 'decimal:2',
        'rating' => 'decimal:2'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
    
    // هل المستخدم مكتمل البيانات؟
    public function isProfileComplete(): bool
    {
        if ($this->user_type === 'coder') {
            return !empty($this->skills) && $this->years_experience > 0;
        }
        if ($this->user_type === 'company') {
            return !empty($this->company_name) && !empty($this->company_license);
        }
        if ($this->user_type === 'vendor') {
            return !empty($this->store_name);
        }
        if ($this->user_type === 'consultant') {
            return !empty($this->expertise) && $this->hourly_rate > 0;
        }
        return true;
    }
}