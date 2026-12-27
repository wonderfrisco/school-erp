<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One-time SMS code. Deliberately not tenant-scoped: identifiers already embed the school. */
class LoginCode extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['code_hash'];

    protected $casts = [
        'expires_at'  => 'datetime',
        'consumed_at' => 'datetime',
        'attempts'    => 'integer',
    ];
}
