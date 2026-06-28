<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Software extends Model
{
    protected $table = 'software';
    protected $primaryKey = 'consulting_id';
    
    protected $fillable = [
        'consulting_id', 'user_id', 'name_consulting', 'description', 'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}