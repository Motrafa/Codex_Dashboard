<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DbAi extends Model
{
    protected $table = 'db_ais';
    
    protected $fillable = [
        'id', 'user_id', 'name_chat', 'description', 'ai_type'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}