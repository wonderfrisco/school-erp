<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterTemplate extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function render(Letter $letter): string {
        return strtr($this->body, [
            '{{sender_name}}'      => $letter->sender_name,
            '{{reference}}'        => $letter->reference_number,
            '{{subject}}'          => $letter->subject,
            '{{date}}'             => $letter->received_date?->format('d/m/Y') ?? '',
            '{{school_name}}'      => $letter->school?->name ?? '',
            '{{school_address}}'   => $letter->school?->address ?? '',
            '{{school_phone}}'     => $letter->school?->phone ?? '',
            '{{today}}'            => now()->format('d/m/Y'),
        ]);
    }
}
