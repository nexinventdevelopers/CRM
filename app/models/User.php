<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class User
{
    /** Active users as select options. */
    public static function options(): array
    {
        $out = [];
        foreach (DB::all('SELECT id, name, role FROM users WHERE is_active = 1 ORDER BY name') as $u) {
            $out[(string) $u['id']] = ['label' => $u['name'], 'meta' => ucfirst($u['role'])];
        }
        return $out;
    }
}
