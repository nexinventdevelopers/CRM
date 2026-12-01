<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Models\Interaction;
use App\Models\User;
use App\Services\ActivityLogger;

final class InteractionController extends Controller
{
    public function index(): void
    {
        $type = (string) $this->input('type', '');
        $user = (string) $this->input('user', '');
        $where = ['1=1'];
        $params = [];
        if (isset(Interaction::TYPES[$type])) {
            $where[] = 'i.type = :type';
            $params['type'] = $type;
        }
        if ($user !== '') {
            $where[] = 'i.user_id = :user';
            $params['user'] = (int) $user;
        }
        $from = 'FROM interactions i
            LEFT JOIN users u ON u.id = i.user_id
            LEFT JOIN contacts c ON c.id = i.contact_id
            LEFT JOIN leads l ON l.id = i.lead_id
            WHERE ' . implode(' AND ', $where);
        $counts = [];
        foreach (DB::all('SELECT type, COUNT(*) AS n FROM interactions GROUP BY type') as $r) {
            $counts[$r['type']] = (int) $r['n'];
        }

        $this->view('interactions/index', [
            'title'   => 'Interactions',
            'result'  => DB::paginate('i.*, u.name AS user_name, c.first_name, c.last_name, l.title AS lead_title', $from, $params, 'i.occurred_at DESC', 20),
            'filters' => compact('type', 'user'),
            'counts'  => $counts,
            'users'   => User::options(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validate([
            'type'             => 'required|in:call,meeting,email,note',
            'subject'          => 'required|max:150',
            'occurred_at'      => 'required|datetime',
            'duration_minutes' => 'nullable|int|min:0|max:600',
            'body'             => 'nullable|max:2000',
            'contact_id'       => 'nullable|int|exists:contacts',
            'company_id'       => 'nullable|int|exists:companies',
            'lead_id'          => 'nullable|int|exists:leads',
        ]);
        if ($data['contact_id'] && !$data['company_id']) {
            $data['company_id'] = DB::value('SELECT company_id FROM contacts WHERE id = ?', [$data['contact_id']]);
        }
        if (!$data['contact_id'] && !$data['company_id'] && !$data['lead_id']) {
            \App\Core\Session::flash('_old', $_POST);
            \App\Core\Session::flash('_errors', ['contact_id' => 'Choose who this interaction was with.']);
            toast('Link the interaction to a contact.', 'error');
            back();
        }
        $data['user_id'] = \App\Core\Auth::id();
        $id = DB::insert('interactions', $data);

        $who = $data['contact_id'] ? DB::value("SELECT CONCAT(first_name, ' ', last_name) FROM contacts WHERE id = ?", [$data['contact_id']]) : null;
        $verb = ['call' => 'logged a call', 'meeting' => 'logged a meeting', 'email' => 'logged an email', 'note' => 'added a note'][$data['type']];
        ActivityLogger::log('logged', 'interaction', $id, $verb . ($who ? ' with ' . $who : '') . ': ' . $data['subject']);
        $this->success(Interaction::TYPES[$data['type']]['label'] . ' logged.');
    }

    public function destroy(int $id): void
    {
        $row = DB::one('SELECT * FROM interactions WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $this->authorizeOwner($row['user_id'] === null ? null : (int) $row['user_id']);
        DB::delete('interactions', $id);
        $this->success('Interaction deleted.');
    }
}
