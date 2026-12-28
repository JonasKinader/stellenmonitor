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
            self::OnSite => 'bg-slate-800 text-slate-300',
            self::Hybrid => 'bg-amber-400/15 text-amber-300',
            self::Remote => 'bg-emerald-400/15 text-emerald-300',
            self::HomeOffice => 'bg-sky-400/15 text-sky-300',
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
