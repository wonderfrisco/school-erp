<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaDue extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['payment_date' => 'date'];

    public function member(): BelongsTo { return $this->belongsTo(PtaMember::class, 'member_id'); }
    public function term(): BelongsTo { return $this->belongsTo(Term::class); }

    public function balance(): float { return max(0, $this->amount - $this->paid_amount); }
}
