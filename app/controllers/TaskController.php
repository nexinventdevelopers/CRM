<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Models\Contact;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;

final class TaskController extends Controller
{
    private const VIEWS = ['mine', 'overdue', 'upcoming', 'all', 'done'];

    public function index(): void
    {
        $view = in_array($this->input('view'), self::VIEWS, true) ? $this->input('view') : 'mine';
        $assignee = (string) $this->input('assignee', '');
        $me = Auth::id();

        $where = [];
        $params = [];
        switch ($view) {
            case 'mine':     $where[] = "t.status = 'open' AND t.assigned_to = :me"; $params['me'] = $me; break;
            case 'overdue':  $where[] = "t.status = 'open' AND t.due_at < NOW()"; break;
            case 'upcoming': $where[] = "t.status = 'open' AND t.due_at >= NOW()"; break;
            case 'all':      $where[] = "t.status = 'open'"; break;
            case 'done':     $where[] = "t.status = 'done'"; break;
        }
        if ($assignee !== '' && $view !== 'mine') {
            $where[] = 't.assigned_to = :assignee';
            $params['assignee'] = (int) $assignee;
        }
        $order = $view === 'done' ? 't.completed_at DESC' : 't.due_at ASC';
        $tasks = DB::all(Task::SELECT . ' WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT 200", $params);

        // Group open tasks by due bucket
        $groups = [];
        foreach ($tasks as $t) {
            $groups[$view === 'done' ? 'Completed' : $this->bucket($t['due_at'])][] = $t;
        }

        $counts = DB::one(
            "SELECT SUM(status = 'open' AND assigned_to = ?) AS mine,
                    SUM(status = 'open' AND due_at < NOW()) AS overdue,
                    SUM(status = 'open' AND due_at >= NOW()) AS upcoming,
                    SUM(status = 'open') AS `all`,
                    SUM(status = 'done') AS done
             FROM tasks",
            [$me]
        );

        $this->view('tasks/index', [
            'title'    => 'Tasks',
            'view'     => $view,
            'groups'   => $groups,
            'counts'   => $counts,
            'assignee' => $assignee,
            'users'    => User::options(),
        ]);
    }

    private function bucket(string $due): string
    {
        $ts = strtotime($due);
        $today = strtotime('today');
        return match (true) {
            $ts < time()               => 'Overdue',
            $ts < $today + 86400       => 'Today',
            $ts < $today + 2 * 86400   => 'Tomorrow',
            $ts < $today + 7 * 86400   => 'This week',
            default                    => 'Later',
        };
    }

    public function create(): void
    {
        $this->view('tasks/form', [
            'title' => 'New task',
            'task'  => [
                'assigned_to' => Auth::id(),
                'priority'    => 'medium',
                'due_at'      => date('Y-m-d 09:00', strtotime('+1 weekday')),
                'contact_id'  => $this->input('contact_id'),
                'lead_id'     => $this->input('lead_id'),
            ],
        ] + $this->options());
    }

    public function store(): void
    {
        $data = $this->validate(Task::rules());
        $data['created_by'] = Auth::id();
        $id = DB::insert('tasks', $data);
        ActivityLogger::log('created', 'task', $id, 'created task “' . $data['title'] . '”');
        $this->success('Task created.', $this->returnTo($data));
    }

    public function edit(int $id): void
    {
        $task = $this->findEditable($id);
        $this->view('tasks/form', ['title' => 'Edit task', 'task' => $task] + $this->options());
    }

    public function update(int $id): void
    {
        $task = $this->findEditable($id);
        $data = $this->validate(Task::rules());
        // Re-arm the reminder if the due date moves into the future.
        if ($data['due_at'] !== $task['due_at'] && strtotime($data['due_at']) > time()) {
            $data['reminder_sent_at'] = null;
        }
        DB::update('tasks', $data, $id);
        $this->success('Task updated.', $this->returnTo($data));
    }

    /** AJAX: tick / untick a task. */
    public function toggle(int $id): void
    {
        $task = $this->findEditable($id);
        $done = $task['status'] !== 'done';
        DB::update('tasks', ['status' => $done ? 'done' : 'open', 'completed_at' => $done ? date('Y-m-d H:i:s') : null], $id);
        if ($done) {
            ActivityLogger::log('completed', 'task', $id, 'completed task “' . $task['title'] . '”');
        }
        $overdue = (int) DB::value("SELECT COUNT(*) FROM tasks WHERE status = 'open' AND due_at < NOW() AND assigned_to = ?", [Auth::id()]);
        $this->json(['status' => $done ? 'done' : 'open', 'message' => $done ? 'Task completed.' : 'Task reopened.', 'overdue' => $overdue]);
    }

    public function destroy(int $id): void
    {
        $this->findEditable($id);
        DB::delete('tasks', $id);
        $this->success('Task deleted.');
    }

    private function findEditable(int $id): array
    {
        $task = DB::one('SELECT * FROM tasks WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $me = Auth::id();
        if (!Auth::isAdmin() && (int) $task['assigned_to'] !== $me && (int) $task['created_by'] !== $me) {
            throw new HttpException(403, 'Only the assignee, creator or an admin can change this task.');
        }
        return $task;
    }

    private function returnTo(array $data): string
    {
        return match (true) {
            !empty($data['lead_id'])    => '/leads/' . $data['lead_id'] . '#tab-tasks',
            !empty($data['contact_id']) => '/contacts/' . $data['contact_id'] . '#tab-tasks',
            default                     => '/tasks',
        };
    }

    private function options(): array
    {
        $leads = [];
        foreach (DB::all('SELECT l.id, l.title, s.name AS stage, s.color FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE s.is_closed = 0 ORDER BY l.title') as $l) {
            $leads[(string) $l['id']] = ['label' => $l['title'], 'meta' => $l['stage'], 'color' => $l['color']];
        }
        return ['users' => User::options(), 'contacts' => Contact::options(), 'leads' => $leads];
    }
}
