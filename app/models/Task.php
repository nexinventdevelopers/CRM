<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Task
{
    public const SELECT = "SELECT t.*, l.title AS lead_title, c.first_name, c.last_name, u.name AS assignee_name
        FROM tasks t
        LEFT JOIN leads l ON l.id = t.lead_id
        LEFT JOIN contacts c ON c.id = t.contact_id
        LEFT JOIN users u ON u.id = t.assigned_to";

    public static function for(string $column, int $id): array
    {
        $column = in_array($column, ['contact_id', 'lead_id'], true) ? $column : 'contact_id';
        return DB::all(self::SELECT . " WHERE t.$column = ? ORDER BY t.status = 'done', t.due_at ASC", [$id]);
    }

    public static function rules(): array
    {
        return [
            'title'       => 'required|max:150',
            'description' => 'nullable|max:2000',
            'due_at'      => 'required|datetime',
            'priority'    => 'required|in:low,medium,high',
            'assigned_to' => 'required|int|exists:users',
            'contact_id'  => 'nullable|int|exists:contacts',
            'lead_id'     => 'nullable|int|exists:leads',
        ];
    }
}
