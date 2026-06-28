<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvertisementJob extends Model
{
    protected $table = 'advertisement_jobs';
    protected $primaryKey = 'id_job';
    
    protected $fillable = [
        'id_job', 'user_id', 'numberOfLike', 'comment_id', 'name_job',
        'description', 'image', 'location', 'job_type', 'status', 'deadline'
    ];

    protected $casts = [
        'deadline' => 'date'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function comment()
    {
        return $this->belongsTo(Comment::class, 'comment_id', 'comment_id');
    }
    
    public function comments()
    {
        return $this->hasMany(Comment::class, 'job_id', 'id_job');
    }
    
    public function isOpen(): bool
    {
        return $this->status === 'open' && ($this->deadline === null || $this->deadline >= now());
    }
}