<?php

namespace App\Enums;

enum JobStatus: string
{
    case New = 'new';
    case Interesting = 'interesting';
    case Applied = 'applied';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Neu',
            self::Interesting => 'Interessant',
            self::Applied => 'Beworben',
            self::Rejected => 'Abgesagt',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-indigo-400/15 text-indigo-300',
            self::Interesting => 'bg-amber-400/15 text-amber-300',
            self::Applied => 'bg-emerald-400/15 text-emerald-300',
            self::Rejected => 'bg-slate-700/60 text-slate-300',
        };
    }

    public function step(): int
    {
        return match ($this) {
            self::New => 0,
            self::Interesting => 1,
            self::Applied => 2,
            self::Rejected => 3,
        };
    }
}
