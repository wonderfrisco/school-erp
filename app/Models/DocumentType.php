<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model {
    use HasSchoolTenant;
    protected $guarded = ['id'];
    protected $casts   = ['is_mandatory' => 'boolean', 'is_active' => 'boolean', 'is_required' => 'boolean'];

    public function documents(): HasMany { return $this->hasMany(Document::class); }
}
