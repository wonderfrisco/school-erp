<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VotePosition extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['declared_at' => 'datetime'];

    public function vote(): BelongsTo        { return $this->belongsTo(Vote::class); }
    public function candidates(): HasMany    { return $this->hasMany(VoteCandidate::class); }
    public function results(): HasMany       { return $this->hasMany(VoteResult::class); }
    /** Re-run election created for this tied position, if any. */
    public function rerunElection(): HasOne  { return $this->hasOne(Vote::class, 'rerun_of_position_id'); }

    public function isTied(): bool
    {
        $top = $this->candidates->sortByDesc('results_count')->take(2);
        return $top->count() === 2
            && $top->first()->results_count === $top->last()->results_count
            && $top->first()->results_count > 0;
    }
}
