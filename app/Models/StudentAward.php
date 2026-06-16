<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAward extends Model {
    use HasSchoolTenant;

    protected $guarded = ['id'];

    protected $casts = [
        'awarded_at'  => 'date',
        'is_featured' => 'boolean',
    ];

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function school(): BelongsTo  { return $this->belongsTo(School::class); }

    public function categoryLabel(): string {
        return match ($this->category) {
            'academic'  => 'Academic',
            'sports'    => 'Sports',
            'cultural'  => 'Cultural',
            'merit'     => 'Merit',
            'other'     => 'Other',
            default     => ucfirst($this->category ?? ''),
        };
    }

    public function categoryColor(): string {
        return match ($this->category) {
            'academic'  => '#3b82f6',
            'sports'    => '#10b981',
            'cultural'  => '#8b5cf6',
            'merit'     => '#f59e0b',
            default     => '#6b7280',
        };
    }

    public function levelLabel(): string {
        return match ($this->level) {
            'school'        => 'School',
            'district'      => 'District',
            'regional'      => 'Regional',
            'national'      => 'National',
            'international' => 'International',
            default         => ucfirst($this->level ?? ''),
        };
    }

    public function levelBadgeColor(): string {
        return match ($this->level) {
            'school'        => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
            'district'      => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300',
            'regional'      => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300',
            'national'      => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
            'international' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
            default         => 'bg-gray-100 text-gray-700',
        };
    }
}
