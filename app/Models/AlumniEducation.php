<?php
namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniEducation extends Model
{
    use HasSchoolTenant;

    protected $table   = 'alumni_education';
    protected $guarded = ['id'];

    protected $casts = ['start_year' => 'integer', 'end_year' => 'integer'];

    public function alumni(): BelongsTo { return $this->belongsTo(Alumni::class); }

    public function levelLabel(): string
    {
        return config('school-erp.alumni.education_levels')[$this->level] ?? ucfirst($this->level);
    }

    public function yearsLabel(): ?string
    {
        return match (true) {
            $this->start_year && $this->end_year => "{$this->start_year} – {$this->end_year}",
            (bool) $this->end_year               => (string) $this->end_year,
            (bool) $this->start_year             => "{$this->start_year} – present",
            default                              => null,
        };
    }
}
