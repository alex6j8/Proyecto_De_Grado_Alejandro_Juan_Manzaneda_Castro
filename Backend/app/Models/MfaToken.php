<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MfaToken extends Model
{
    protected $table = 'mfa_tokens';
    public $timestamps = false; // usamos solo created_at
    protected $fillable = ['usuario_id', 'token', 'created_at'];
}

