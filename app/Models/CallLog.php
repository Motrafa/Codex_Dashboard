<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallLog extends Model
{
    protected $table = 'call_logs';
    protected $primaryKey = 'log_id';
    
    protected $fillable = [
        'log_id', 'user_id', 'phone_number', 'contact_name',
        'call_type', 'duration_seconds', 'call_time', 'is_recognized', 'notes'
    ];

    protected $casts = [
        'call_time' => 'datetime',
        'is_recognized' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}