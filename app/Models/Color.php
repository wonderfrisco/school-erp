<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Color extends Model {
    use HasFactory, HasSchoolTenant;
    protected $fillable = ['school_id','name','hex_code'];
    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function houses() { return $this->hasMany(House::class); }
}
