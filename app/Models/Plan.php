<?php

namespace App\Models;

use App\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * A department's budget: a few columns of data and the spreadsheet itself,
 * kept as the workbook's JSON in the `workbook` text column.
 */
class Plan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => PlanStatus::class, 'year' => 'integer'];
    }
}
