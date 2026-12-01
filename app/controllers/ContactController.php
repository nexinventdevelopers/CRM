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
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;

final class ContactController extends Controller
{
    private const SORTS = [
        'name'     => 'c.first_name ASC, c.last_name ASC',
        'newest'   => 'c.created_at DESC',
        'activity' => 'last_interaction IS NULL, last_interaction DESC',
    ];

    public function index(): void
    {
        $q = trim((string) $this->input('q', ''));
        $company = (string) $this->input('company', '');
        $owner = (string) $this->input('owner', '');
        $sort = array_key_exists($this->input('sort', ''), self::SORTS) ? $this->input('sort') : 'name';

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = "(CONCAT(c.first_name, ' ', c.last_name) LIKE :q OR c.email LIKE :q OR c.phone LIKE :q OR co.name LIKE :q)";
            $params['q'] = "%$q%";
        }
        if ($company !== '') {
            $where[] = 'c.company_id = :company';
            $params['company'] = (int) $company;
        }
        if ($owner === 'mine') {
            $where[] = 'c.owner_id = :me';
            $params['me'] = Auth::id();
        }

        $select = 'c.*, co.name AS company_name, u.name AS owner_name,
            (SELECT MAX(i.occurred_at) FROM interactions i WHERE i.contact_id = c.id) AS last_interaction';
        $from = 'FROM contacts c LEFT JOIN companies co ON co.id = c.company_id LEFT JOIN users u ON u.id = c.owner_id WHERE ' . implode(' AND ', $where);

        $this->view('contacts/index', [
            'title'     => 'Contacts',
            'result'    => DB::paginate($select, $from, $params, self::SORTS[$sort]),
            'filters'   => compact('q', 'company', 'owner', 'sort'),
            'companies' => Company::options(),
        ]);
    }

    public function show(int $id): void
    {
        $contact = Contact::find($id) ?? throw new HttpException(404);
        $this->view('contacts/show', [
            'title'        => $contact['first_name'] . ' ' . $contact['last_name'],
            'contact'      => $contact,
            'interactions' => Interaction::for('contact_id', $id),
            'tasks'        => Task::for('contact_id', $id),
            'leads'        => DB::all('SELECT l.*, s.name AS stage, s.color FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE l.contact_id = ? ORDER BY s.is_closed, l.created_at DESC', [$id]),
            'documents'    => DB::all('SELECT * FROM documents WHERE contact_id = ? ORDER BY issue_date DESC', [$id]),
        ]);
    }

    public function create(): void
    {
        $this->view('contacts/form', [
            'title'     => 'New contact',
            'contact'   => ['owner_id' => Auth::id(), 'company_id' => $this->input('company_id')],
            'companies' => Company::options(),
            'users'     => User::options(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validate(Contact::rules());
        $data['owner_id'] = Auth::isAdmin() && $data['owner_id'] ? $data['owner_id'] : Auth::id();
        $id = DB::insert('contacts', $data);
        ActivityLogger::log('created', 'contact', $id, 'added contact ' . $data['first_name'] . ' ' . $data['last_name']);
        $this->success('Contact created.', '/contacts/' . $id);
    }

    public function edit(int $id): void
    {
        $contact = Contact::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $contact['owner_id']);
        $this->view('contacts/form', [
            'title'     => 'Edit ' . $contact['first_name'],
            'contact'   => $contact,
            'companies' => Company::options(),
            'users'     => User::options(),
        ]);
    }

    public function update(int $id): void
    {
        $contact = Contact::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $contact['owner_id']);
        $data = $this->validate(Contact::rules());
        if (!Auth::isAdmin() || !$data['owner_id']) {
            $data['owner_id'] = $contact['owner_id'];
        }
        DB::update('contacts', $data, $id);
        $this->success('Contact updated.', '/contacts/' . $id);
    }

    public function destroy(int $id): void
    {
        $contact = Contact::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $contact['owner_id']);
        DB::delete('contacts', $id);
        ActivityLogger::log('deleted', 'contact', $id, 'deleted contact ' . $contact['first_name'] . ' ' . $contact['last_name']);
        $this->success('Contact deleted.', '/contacts');
    }
}
