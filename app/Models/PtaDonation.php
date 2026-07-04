<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaDonation extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['donation_date' => 'date', 'acknowledgment_sent' => 'boolean'];

    public const DONOR_TYPES = ['parent' => 'Parent', 'alumni' => 'Alumni', 'corporate' => 'Corporate', 'individual' => 'Individual', 'organization' => 'Organization'];

    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
    public function project(): BelongsTo { return $this->belongsTo(PtaProject::class, 'project_id'); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
