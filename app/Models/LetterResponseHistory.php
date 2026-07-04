<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterResponseHistory extends Model {
    use HasSchoolTenant;
    protected $table  = 'letter_response_history';
    protected $guarded = ['id'];

    public function letter(): BelongsTo { return $this->belongsTo(Letter::class); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
}
