<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class ClinicMedication extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'expiry_date' => 'date',
        'is_active'   => 'boolean',
        'unit_cost'   => 'decimal:2',
    ];

    public function movements(): HasMany { return $this->hasMany(ClinicStockMovement::class, 'medication_id'); }
    public function visitMedications(): HasMany { return $this->hasMany(VisitMedication::class, 'medication_id'); }
    public function addedBy(): BelongsTo { return $this->belongsTo(User::class, 'added_by'); }

    public function isLowStock(): bool { return $this->quantity_in_stock <= $this->reorder_level; }
    public function isExpired(): bool { return $this->expiry_date && $this->expiry_date->isPast(); }
    public function isExpiringSoon(): bool { return $this->expiry_date && $this->expiry_date->isBetween(now(), now()->addDays(30)); }

    public const CATEGORIES = [
        'analgesic'    => 'Analgesic / Pain Relief',
        'antibiotic'   => 'Antibiotic',
        'antiseptic'   => 'Antiseptic',
        'antihistamine'=> 'Antihistamine',
        'first_aid'    => 'First Aid Supply',
        'ors'          => 'ORS / Rehydration',
        'vitamin'      => 'Vitamin / Supplement',
        'general'      => 'General',
    ];

    public const UNITS = ['tablets', 'capsules', 'ml', 'sachets', 'pieces', 'bottles', 'tubes', 'packs', 'strips'];
}
