<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class LoginHistory extends Model {
    protected $fillable = ['user_id','school_id','ip_address','user_agent','login_at','logout_at','status'];
    protected $casts = ['login_at'=>'datetime','logout_at'=>'datetime'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
}
