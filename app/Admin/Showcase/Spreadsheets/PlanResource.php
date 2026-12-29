<?php

namespace App\Admin\Showcase\Spreadsheets;

use App\Enums\PlanStatus;
use App\Models\Plan;
use Dskripchenko\LaravelAdmin\Field\Input;
use Dskripchenko\LaravelAdmin\Field\Number;
use Dskripchenko\LaravelAdmin\Field\Select;
use Dskripchenko\LaravelAdmin\Field\Sheet;
use Dskripchenko\LaravelAdmin\Filter\OptionsFilter;
use Dskripchenko\LaravelAdmin\Resource\Resource;
use Dskripchenko\LaravelAdmin\Table\TableColumn;

/**
 * Spreadsheets › In a record: a department's budget is a record whose
 * `workbook` column holds a spreadsheet. The form edits it with a `Sheet`
 * field and the record's page shows it read-only (the resource's default
 * infolist draws a `sheet` field with a SheetEntry).
 */
final class PlanResource extends Resource
{
    public static string $model = Plan::class;

    public static string $icon = 'wallet';

    public static function slug(): string
    {
        return 'showcase-sheet-plans';
    }

    public static function label(): string
    {
        return 'Budgets';
    }

    /** One record's name, for titles, confirmations and toasts: "Create budget". */
    public static function singularLabel(): ?string
    {
        return 'budget';
    }

    public static function permission(): string
    {
        return 'admin.plans';
    }

    public function fields(): array
    {
        return [
            Input::make('name')->required()->span(6),
            Input::make('department')->required()->span(6),
            Number::make('year')->required()->min(2000)->max(2100)->integer()->span(6),
            Select::make('status')->options(PlanStatus::options())->required()->span(6),
            Sheet::make('workbook')
                ->title('Budget')
                ->height(560)
                ->currency('$')
                ->fileName('budget')
                ->maxSize(512 * 1024)
                ->required(),
        ];
    }

    public function columns(): array
    {
        return [
            TableColumn::make('name')->sort()->search(),
            TableColumn::make('department')->sort()->search(),
            TableColumn::make('year')->align('right')->sort(),
            TableColumn::make('status')->asBadge(PlanStatus::colors(), PlanStatus::options()),
            TableColumn::make('updated_at')->label('Updated')->asDate('d.m.Y')->sort(),
        ];
    }

    public function filters(): array
    {
        return [OptionsFilter::for('status')->options(PlanStatus::options())];
    }

    public function defaultOrder(): array
    {
        return [['column' => 'name', 'direction' => 'asc']];
    }
}
