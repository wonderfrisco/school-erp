<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One SMS send to alumni, kept for the history and delivery count. */
class AlumniCampaign extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = ['estimated_cost' => 'decimal:2', 'finished_at' => 'datetime'];

    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sent_by'); }
}
