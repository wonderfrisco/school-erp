<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterRoutingRule extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];

    public function assignToUser(): BelongsTo { return $this->belongsTo(User::class, 'assign_to_user_id'); }

    public function matches(array $data): bool {
        if ($this->sender_type   && $this->sender_type   !== $data['sender_type'])   return false;
        if ($this->letter_type   && $this->letter_type   !== $data['letter_type'])   return false;
        if ($this->letter_category && $this->letter_category !== ($data['letter_category'] ?? null)) return false;
        if ($this->priority      && $this->priority      !== ($data['priority'] ?? null)) return false;
        if ($this->keyword) {
            $hay = strtolower(($data['subject'] ?? '') . ' ' . ($data['description'] ?? ''));
            if (!str_contains($hay, strtolower($this->keyword))) return false;
        }
        return true;
    }
}
