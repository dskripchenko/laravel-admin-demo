<?php

namespace Database\Seeders;

use App\Admin\Showcase\Spreadsheets\SheetSamples;
use App\Enums\PlanStatus;
use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Four departments' budgets for the spreadsheet examples: each record keeps
 * a workbook in its `workbook` column.
 */
class PlanSeeder extends Seeder
{
    /** @var list<array{name: string, department: string, status: PlanStatus, book: string, days: int}> */
    private const PLANS = [
        ['name' => 'Marketing budget', 'department' => 'Marketing', 'status' => PlanStatus::Approved, 'book' => 'plan-marketing', 'days' => 24],
        ['name' => 'Engineering budget', 'department' => 'Engineering', 'status' => PlanStatus::Review, 'book' => 'plan-engineering', 'days' => 9],
        ['name' => 'Support budget', 'department' => 'Support', 'status' => PlanStatus::Draft, 'book' => 'plan-support', 'days' => 3],
        ['name' => 'Sales budget', 'department' => 'Sales', 'status' => PlanStatus::Approved, 'book' => 'plan-sales', 'days' => 17],
    ];

    public function run(): void
    {
        foreach (self::PLANS as $plan) {
            $at = Carbon::now()->subDays($plan['days']);
            Plan::query()->create([
                'name' => $plan['name'],
                'department' => $plan['department'],
                'year' => (int) Carbon::now()->format('Y'),
                'status' => $plan['status'],
                'workbook' => SheetSamples::book($plan['book']),
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }
}
