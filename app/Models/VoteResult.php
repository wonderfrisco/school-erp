<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoteResult extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['voted_at' => 'datetime'];

    public function position(): BelongsTo  { return $this->belongsTo(VotePosition::class, 'vote_position_id'); }
    public function candidate(): BelongsTo { return $this->belongsTo(VoteCandidate::class, 'vote_candidate_id'); }
    public function voter(): BelongsTo     { return $this->belongsTo(User::class, 'voter_id'); }
}
