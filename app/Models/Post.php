<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    // Menonaktifkan timestamps bawaan Laravel
    public $timestamps = false;

    // Mendefinisikan kolom yang dapat diisi
    protected $fillable = [
        'title', 
        'status', 
        'content', 
        'user_id',
        'image',
    ];
}