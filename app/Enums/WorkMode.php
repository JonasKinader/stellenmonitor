<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum WorkMode: string
{
    case OnSite = 'on_site';
    case HomeOffice = 'home_office';
    case Hybrid = 'hybrid';
    case Remote = 'remote';

    public function label(): string
    {
        return match ($this) {
            self::OnSite => 'Vor Ort',
            self::Hybrid => 'Hybrid',
            self::Remote => 'Remote',
            self::HomeOffice => 'Homeoffice möglich',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OnSite => 'bg-gray-100 text-gray-700',
            self::Hybrid => 'bg-yellow-100 text-yellow-800',
            self::Remote => 'bg-green-100 text-green-800',
            self::HomeOffice => 'bg-blue-100 text-blue-800',
        };
    }

    public static function detect(string $title, self $fallback): self
    {
        if (Str::contains($title, ['remote', 'homeoffice', 'home office'], ignoreCase: true)) {
            return self::Remote;
        }

        if (Str::contains($title, 'hybrid', ignoreCase: true)) {
            return self::Hybrid;
        }

        return $fallback;
    }
}
