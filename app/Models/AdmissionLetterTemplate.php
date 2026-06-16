<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionLetterTemplate extends Model
{
    protected $fillable = ['school_id', 'salutation', 'body', 'closing', 'versions', 'show_border'];

    protected $casts = ['versions' => 'array', 'show_border' => 'boolean'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
