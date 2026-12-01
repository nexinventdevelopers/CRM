<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Contact
{
    public static function options(): array
    {
        $out = [];
        foreach (DB::all('SELECT c.id, c.first_name, c.last_name, co.name AS company FROM contacts c LEFT JOIN companies co ON co.id = c.company_id ORDER BY c.first_name, c.last_name') as $c) {
            $out[(string) $c['id']] = ['label' => $c['first_name'] . ' ' . $c['last_name'], 'meta' => (string) $c['company']];
        }
        return $out;
    }

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT c.*, co.name AS company_name, u.name AS owner_name
             FROM contacts c LEFT JOIN companies co ON co.id = c.company_id LEFT JOIN users u ON u.id = c.owner_id WHERE c.id = ?',
            [$id]
        );
    }

    public static function rules(): array
    {
        return [
            'first_name' => 'required|max:80',
            'last_name'  => 'required|max:80',
            'email'      => 'nullable|email|max:150',
            'phone'      => 'nullable|phone',
            'job_title'  => 'nullable|max:100',
            'company_id' => 'nullable|int|exists:companies',
            'owner_id'   => 'nullable|int|exists:users',
        ];
    }
}
