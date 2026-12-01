<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Interaction
{
    public const TYPES = [
        'call'    => ['label' => 'Call', 'icon' => 'phone'],
        'meeting' => ['label' => 'Meeting', 'icon' => 'users'],
        'email'   => ['label' => 'Email', 'icon' => 'mail'],
        'note'    => ['label' => 'Note', 'icon' => 'sticky-note'],
    ];

    /** Timeline for a contact / company / lead. */
    public static function for(string $column, int $id, int $limit = 50): array
    {
        $column = in_array($column, ['contact_id', 'company_id', 'lead_id'], true) ? $column : 'contact_id';
        return DB::all(
            "SELECT i.*, u.name AS user_name, c.first_name, c.last_name, l.title AS lead_title
             FROM interactions i
             LEFT JOIN users u ON u.id = i.user_id
             LEFT JOIN contacts c ON c.id = i.contact_id
             LEFT JOIN leads l ON l.id = i.lead_id
             WHERE i.$column = ? ORDER BY i.occurred_at DESC LIMIT " . (int) $limit,
            [$id]
        );
    }
}
