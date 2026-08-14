<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommissionReport extends Model
{
    use HasFactory;

    protected $table = 'commission_reports';

    protected $guarded = [];
}
