<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Interaction;
use App\Models\Stage;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;

final class LeadController extends Controller
{
    public const SOURCES = ['website' => 'Website', 'referral' => 'Referral', 'social' => 'Social media', 'cold_call' => 'Cold call', 'event' => 'Event', 'other' => 'Other'];

    private const SELECT = 'SELECT l.*, s.name AS stage, s.color, s.is_closed, s.is_won,
            co.name AS company_name, CONCAT_WS(\' \', c.first_name, c.last_name) AS contact_name, u.name AS owner_name
        FROM leads l
        JOIN pipeline_stages s ON s.id = l.stage_id
        LEFT JOIN companies co ON co.id = l.company_id
        LEFT JOIN contacts c ON c.id = l.contact_id
        LEFT JOIN users u ON u.id = l.owner_id';

    public function board(): void
    {
        $owner = (string) $this->input('owner', '');
        $q = trim((string) $this->input('q', ''));
        $where = ['1=1'];
        $params = [];
        if ($owner === 'mine') {
            $where[] = 'l.owner_id = :me';
            $params['me'] = Auth::id();
        }
        if ($q !== '') {
            $where[] = '(l.title LIKE :q OR co.name LIKE :q)';
            $params['q'] = "%$q%";
        }
        // Closed deals only stay on the board for 90 days to keep it focused.
        $where[] = '(s.is_closed = 0 OR l.closed_at >= NOW() - INTERVAL 90 DAY)';
        $leads = DB::all(self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY l.position ASC, l.id ASC', $params);

        $columns = [];
        foreach (Stage::all() as $s) {
            $columns[$s['id']] = $s + ['leads' => []];
        }
        foreach ($leads as $l) {
            $columns[$l['stage_id']]['leads'][] = $l;
        }

        $this->view('leads/board', [
            'title'   => 'Pipeline',
            'columns' => $columns,
            'filters' => compact('owner', 'q'),
            'scripts' => ['vendor/sortable.min.js', 'js/pages/pipeline.js'],
        ]);
    }

    public function show(int $id): void
    {
        $lead = DB::one(self::SELECT . ' WHERE l.id = ?', [$id]) ?? throw new HttpException(404);
        $this->view('leads/show', [
            'title'        => $lead['title'],
            'lead'         => $lead,
            'stages'       => Stage::all(),
            'interactions' => Interaction::for('lead_id', $id),
            'tasks'        => Task::for('lead_id', $id),
            'documents'    => DB::all('SELECT * FROM documents WHERE lead_id = ? ORDER BY issue_date DESC', [$id]),
        ]);
    }

    public function create(): void
    {
        $companyId = $this->input('company_id');
        $this->view('leads/form', [
            'title' => 'New deal',
            'lead'  => [
                'owner_id'   => Auth::id(),
                'company_id' => $companyId,
                'contact_id' => $this->input('contact_id'),
                'stage_id'   => $this->input('stage_id', 1),
                'source'     => 'referral',
            ],
        ] + $this->formOptions());
    }

    public function store(): void
    {
        $data = $this->validate($this->rules());
        $data['owner_id'] = Auth::isAdmin() && $data['owner_id'] ? $data['owner_id'] : Auth::id();
        $this->fillCompanyFromContact($data);
        $data['position'] = (int) DB::value('SELECT COALESCE(MAX(position), 0) + 1 FROM leads WHERE stage_id = ?', [$data['stage_id']]);
        $stage = Stage::find((int) $data['stage_id']);
        $data['closed_at'] = $stage['is_closed'] ? date('Y-m-d H:i:s') : null;
        $id = DB::insert('leads', $data);
        ActivityLogger::log('created', 'lead', $id, 'created deal “' . $data['title'] . '”');
        $this->success('Deal created.', '/leads/' . $id);
    }

    public function edit(int $id): void
    {
        $lead = DB::one('SELECT * FROM leads WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $lead['owner_id']);
        $this->view('leads/form', ['title' => 'Edit deal', 'lead' => $lead] + $this->formOptions());
    }

    public function update(int $id): void
    {
        $lead = DB::one('SELECT * FROM leads WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $lead['owner_id']);
        $data = $this->validate($this->rules());
        if (!Auth::isAdmin() || !$data['owner_id']) {
            $data['owner_id'] = $lead['owner_id'];
        }
        $this->fillCompanyFromContact($data);
        if ((int) $data['stage_id'] !== (int) $lead['stage_id']) {
            $stage = Stage::find((int) $data['stage_id']);
            $data['closed_at'] = $stage['is_closed'] ? date('Y-m-d H:i:s') : null;
            $data['position'] = 0;
            ActivityLogger::log('moved_stage', 'lead', $id, 'moved “' . $data['title'] . '” to ' . $stage['name']);
        }
        DB::update('leads', $data, $id);
        $this->success('Deal updated.', '/leads/' . $id);
    }

    /**
     * Drag-and-drop endpoint. Body: stage_id, order[] (lead ids in the target column, top to bottom), lost_reason?
     */
    public function move(int $id): void
    {
        $lead = DB::one('SELECT * FROM leads WHERE id = ?', [$id]) ?? throw new HttpException(404);
        if (!Auth::canModify((int) $lead['owner_id'])) {
            $this->json(['message' => 'Only the deal owner or an admin can move this deal.'], 403);
        }
        $stageId = (int) $this->input('stage_id');
        $stage = Stage::find($stageId) ?? throw new HttpException(422, 'Unknown stage.');
        $order = array_values(array_filter(array_map('intval', (array) ($_POST['order'] ?? []))));
        $lostReason = mb_substr(trim((string) $this->input('lost_reason', '')), 0, 255) ?: null;

        DB::transaction(function () use ($id, $lead, $stage, $stageId, $order, $lostReason) {
            $changed = (int) $lead['stage_id'] !== $stageId;
            $fields = ['stage_id' => $stageId];
            if ($changed) {
                $fields['closed_at'] = $stage['is_closed'] ? date('Y-m-d H:i:s') : null;
                $fields['lost_reason'] = $stage['is_closed'] && !$stage['is_won'] ? $lostReason : null;
            }
            DB::update('leads', $fields, $id);
            foreach ($order as $pos => $leadId) {
                DB::run('UPDATE leads SET position = ? WHERE id = ? AND stage_id = ?', [$pos + 1, $leadId, $stageId]);
            }
            if ($changed) {
                $verb = $stage['is_won'] ? 'won' : ($stage['is_closed'] ? 'lost' : 'moved');
                ActivityLogger::log($verb === 'moved' ? 'moved_stage' : $verb, 'lead', $id, $verb === 'moved' ? 'moved “' . $lead['title'] . '” to ' . $stage['name'] : $verb . ' “' . $lead['title'] . '”');
            }
        });

        $message = (int) $lead['stage_id'] === $stageId ? 'Order saved.' : ($stage['is_won'] ? '🎉 Deal won — nice work!' : 'Moved to ' . $stage['name'] . '.');
        $this->json(['message' => $message, 'stage' => $stage['name']]);
    }

    public function destroy(int $id): void
    {
        $lead = DB::one('SELECT * FROM leads WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $lead['owner_id']);
        DB::delete('leads', $id);
        ActivityLogger::log('deleted', 'lead', $id, 'deleted deal “' . $lead['title'] . '”');
        $this->success('Deal deleted.', '/leads');
    }

    private function rules(): array
    {
        return [
            'title'               => 'required|max:150',
            'company_id'          => 'nullable|int|exists:companies',
            'contact_id'          => 'nullable|int|exists:contacts',
            'stage_id'            => 'required|int|exists:pipeline_stages',
            'value'               => 'required|numeric|min:0|max:9999999999',
            'source'              => 'required|in:' . implode(',', array_keys(self::SOURCES)),
            'expected_close_date' => 'nullable|date',
            'lost_reason'         => 'nullable|max:255',
            'owner_id'            => 'nullable|int|exists:users',
        ];
    }

    private function fillCompanyFromContact(array &$data): void
    {
        if ($data['contact_id'] && !$data['company_id']) {
            $data['company_id'] = DB::value('SELECT company_id FROM contacts WHERE id = ?', [$data['contact_id']]);
        }
    }

    private function formOptions(): array
    {
        return [
            'companies' => Company::options(),
            'contacts'  => Contact::options(),
            'stages'    => Stage::options(),
            'users'     => User::options(),
        ];
    }
}
