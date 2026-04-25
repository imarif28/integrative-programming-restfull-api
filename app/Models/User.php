<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens; // Wajib diimpor

class User extends Authenticatable
{
    // Tambahkan trait HasApiTokens di sini
    use HasApiTokens; 

    // Nonaktifkan timestamps karena tabel 'users' kita tidak memilikinya
    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
    ];
}