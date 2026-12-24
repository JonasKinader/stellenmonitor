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
}
