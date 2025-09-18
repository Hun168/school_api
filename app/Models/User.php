<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements JWTSubject {
    use Notifiable;

    protected $fillable = ['name','email','password','role','status'];

    protected $hidden = ['password'];

    // password mutator
    public function setPasswordAttribute($value){
        $this->attributes['password'] = bcrypt($value);
    }

    // JWTSubject methods
    public function getJWTIdentifier() { return $this->getKey(); }
    public function getJWTCustomClaims() { return []; }

    // relationships
    public function students() { return $this->hasMany(studentModel::class); }
}
