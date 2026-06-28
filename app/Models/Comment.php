<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $table = 'comments';
    protected $primaryKey = 'comment_id';
    
    protected $fillable = [
        'comment_id', 'user_id', 'numberOfLike', 'nameOfUser',
        'content', 'product_id', 'job_id', 'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function job()
    {
        return $this->belongsTo(AdvertisementJob::class, 'job_id', 'id_job');
    }
}