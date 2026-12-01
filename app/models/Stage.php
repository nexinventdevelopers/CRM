<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Stage
{
    public static function all(): array
    {
        static $stages = null;
        return $stages ??= DB::all('SELECT * FROM pipeline_stages ORDER BY position');
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::all() as $s) {
            $out[(string) $s['id']] = ['label' => $s['name'], 'color' => $s['color']];
        }
        return $out;
    }

    public static function find(int $id): ?array
    {
        foreach (self::all() as $s) {
            if ((int) $s['id'] === $id) return $s;
        }
        return null;
    }
}
