<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{

    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    // Menentukan nilai unik yang di-encode ke dalam JWT (biasanya primary key)
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    // Kembalikan array kosong jika tidak ada klaim tambahan
    public function getJWTCustomClaims()
    {
        return [];
    }
}
