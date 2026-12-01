<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Company
{
    public const INDUSTRIES = ['Agriculture', 'Construction', 'Education', 'Energy', 'Financial Services', 'Healthcare', 'Hospitality', 'Insurance', 'Logistics', 'Manufacturing', 'Maritime', 'Media', 'NGO', 'Real Estate', 'Retail', 'Technology', 'Other'];

    public static function options(): array
    {
        $out = [];
        foreach (DB::all('SELECT id, name, city FROM companies ORDER BY name') as $c) {
            $out[(string) $c['id']] = ['label' => $c['name'], 'meta' => (string) $c['city']];
        }
        return $out;
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT c.*, u.name AS owner_name FROM companies c LEFT JOIN users u ON u.id = c.owner_id WHERE c.id = ?', [$id]);
    }

    public static function rules(): array
    {
        return [
            'name'     => 'required|max:150',
            'industry' => 'nullable|max:80',
            'website'  => 'nullable|url|max:190',
            'phone'    => 'nullable|phone',
            'email'    => 'nullable|email|max:150',
            'address'  => 'nullable|max:190',
            'city'     => 'nullable|max:80',
            'country'  => 'nullable|max:80',
            'owner_id' => 'nullable|int|exists:users',
        ];
    }
}
