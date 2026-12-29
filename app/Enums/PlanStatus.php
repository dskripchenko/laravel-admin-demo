<?php

namespace App\Enums;

enum PlanStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Review = 'review';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Review => 'In review',
            self::Approved => 'Approved',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Review => 'warning',
            self::Approved => 'success',
        };
    }
}
