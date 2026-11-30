<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/** Writes to activity_log — powers the dashboard's "Recent activity" feed. */
final class ActivityLogger
{
    public static function log(string $action, string $entityType, ?int $entityId, string $description, ?int $userId = null): void
    {
        Database::insert('activity_log', [
            'user_id'     => $userId ?? Auth::id(),
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'description' => mb_substr($description, 0, 255),
        ]);
    }

    public static function recent(int $limit = 8): array
    {
        return Database::all(
            'SELECT a.*, u.name AS user_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int) $limit
        );
    }
}
