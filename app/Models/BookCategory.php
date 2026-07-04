<?php

namespace App\Models;

use App\Traits\HasSchoolTenant;
use Illuminate\Database\Eloquent\Model;

class BookCategory extends Model
{
    use HasSchoolTenant;

    protected $guarded = ['id'];
}
