<?php
namespace App\Models;
use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceCategory extends Model {
    use HasFactory, HasSchoolTenant;
    protected $guarded = ['id'];

    public function payments(): HasMany { return $this->hasMany(FinancePayment::class); }
    public function expenses(): HasMany { return $this->hasMany(FinanceExpense::class); }
}
