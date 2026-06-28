<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $table = 'contacts';
    protected $primaryKey = 'contact_id';
    
    protected $fillable = [
        'contact_id', 'user_id', 'phone_number', 'name', 'email',
        'photo', 'type', 'is_blocked', 'is_favorite', 'notes'
    ];

    protected $casts = [
        'is_blocked' => 'boolean',
        'is_favorite' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
    
    public function callLogs()
    {
        return $this->hasMany(CallLog::class, 'phone_number', 'phone_number');
    }
}