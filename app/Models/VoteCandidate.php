<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoteCandidate extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['manifesto_qa' => 'array'];

    public function position(): BelongsTo { return $this->belongsTo(VotePosition::class, 'vote_position_id'); }
    public function student(): BelongsTo  { return $this->belongsTo(Student::class); }
    public function results(): HasMany    { return $this->hasMany(VoteResult::class); }

    public function getVoteCountAttribute(): int { return $this->results()->count(); }
}
