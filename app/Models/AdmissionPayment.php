<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionPayment extends Model
{
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['paystack_data' => 'array', 'paid_at' => 'datetime', 'amount' => 'decimal:2'];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }

    public function getIsSuccessAttribute(): bool { return $this->status === 'success'; }
}
