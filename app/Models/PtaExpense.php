<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtaExpense extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
    protected $casts = ['expense_date' => 'date'];

    public function approver(): BelongsTo { return $this->belongsTo(PtaMember::class, 'approved_by'); }
    public function project(): BelongsTo { return $this->belongsTo(PtaProject::class, 'project_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
