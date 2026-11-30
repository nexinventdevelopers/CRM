<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\ActivityLogger;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $me = Auth::id();

        $pipeline = DB::one(
            'SELECT COUNT(*) AS deals, COALESCE(SUM(l.value), 0) AS value
             FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE s.is_closed = 0'
        );

        // Won value this month vs last month
        $wonThis = (float) DB::value(
            "SELECT COALESCE(SUM(l.value), 0) FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id
             WHERE s.is_won = 1 AND l.closed_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
        );
        $wonLast = (float) DB::value(
            "SELECT COALESCE(SUM(l.value), 0) FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id
             WHERE s.is_won = 1 AND l.closed_at >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01')
               AND l.closed_at < DATE_FORMAT(CURDATE(), '%Y-%m-01')"
        );

        // Win rate over the last 90 days
        $closed = DB::one(
            'SELECT SUM(s.is_won = 1) AS won, SUM(s.is_won = 0) AS lost
             FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id
             WHERE s.is_closed = 1 AND l.closed_at >= NOW() - INTERVAL 90 DAY'
        );
        $won = (int) ($closed['won'] ?? 0);
        $lost = (int) ($closed['lost'] ?? 0);
        $winRate = ($won + $lost) > 0 ? round($won / ($won + $lost) * 100) : 0;

        // Revenue
        $paidThisMonth = (float) DB::value(
            "SELECT COALESCE(SUM(total), 0) FROM documents WHERE type = 'invoice' AND status = 'paid'
             AND paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
        );
        $outstanding = DB::one(
            "SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS total,
                    SUM(status = 'overdue' OR due_date < CURDATE()) AS overdue
             FROM documents WHERE type = 'invoice' AND status IN ('sent', 'overdue')"
        );

        // Tasks
        $taskCounts = DB::one(
            "SELECT SUM(due_at < NOW()) AS overdue, SUM(DATE(due_at) = CURDATE() AND due_at >= NOW()) AS today
             FROM tasks WHERE status = 'open' AND assigned_to = ?",
            [$me]
        );
        $myTasks = DB::all(
            "SELECT t.*, l.title AS lead_title, c.first_name, c.last_name
             FROM tasks t LEFT JOIN leads l ON l.id = t.lead_id LEFT JOIN contacts c ON c.id = t.contact_id
             WHERE t.status = 'open' AND t.assigned_to = ? ORDER BY t.due_at ASC LIMIT 6",
            [$me]
        );

        // Charts
        $byStage = DB::all(
            'SELECT s.name, s.color, s.is_closed, COUNT(l.id) AS deals, COALESCE(SUM(l.value), 0) AS value
             FROM pipeline_stages s LEFT JOIN leads l ON l.stage_id = s.id
             GROUP BY s.id ORDER BY s.position'
        );
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $key = date('Y-m', strtotime("first day of -$i month"));
            $months[$key] = ['label' => date('M', strtotime("first day of -$i month")), 'created' => 0, 'won' => 0];
        }
        foreach (DB::all("SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS n FROM leads WHERE created_at >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY m") as $r) {
            if (isset($months[$r['m']])) $months[$r['m']]['created'] = (int) $r['n'];
        }
        foreach (DB::all("SELECT DATE_FORMAT(l.closed_at, '%Y-%m') AS m, COUNT(*) AS n FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE s.is_won = 1 AND l.closed_at >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY m") as $r) {
            if (isset($months[$r['m']])) $months[$r['m']]['won'] = (int) $r['n'];
        }

        $topDeals = DB::all(
            'SELECT l.id, l.title, l.value, l.expected_close_date, s.name AS stage, s.color, co.name AS company
             FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id LEFT JOIN companies co ON co.id = l.company_id
             WHERE s.is_closed = 0 ORDER BY l.value DESC LIMIT 5'
        );

        $this->view('dashboard/index', [
            'title'         => 'Dashboard',
            'pipeline'      => $pipeline,
            'wonThis'       => $wonThis,
            'wonLast'       => $wonLast,
            'winRate'       => $winRate,
            'won'           => $won,
            'lost'          => $lost,
            'paidThisMonth' => $paidThisMonth,
            'outstanding'   => $outstanding,
            'taskCounts'    => $taskCounts,
            'myTasks'       => $myTasks,
            'byStage'       => $byStage,
            'months'        => array_values($months),
            'topDeals'      => $topDeals,
            'activity'      => ActivityLogger::recent(8),
            'scripts'       => ['vendor/chart.umd.min.js', 'js/pages/dashboard.js'],
        ]);
    }
}
