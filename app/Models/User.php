<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    protected $table = 'user';
    protected $primaryKey = 'id_user';

    protected $fillable = ['id_toko', 'nama', 'username', 'password', 'role', 'status', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
    'password' => 'hashed',
    'last_login_at' => 'datetime',
];

public function toko()
{
    return $this->belongsTo('App\\Models\\Toko', 'id_toko', 'id_toko');
}
public function isSuperadmin(): bool { return $this->role === 'superadmin'; }
public function isAdmin(): bool      { return $this->role === 'admin'; }
public function isKasir(): bool      { return $this->role === 'kasir'; }
}
