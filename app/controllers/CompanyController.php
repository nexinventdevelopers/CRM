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
use App\Models\User;
use App\Services\ActivityLogger;

final class CompanyController extends Controller
{
    private const SORTS = [
        'name'    => 'c.name ASC',
        'newest'  => 'c.created_at DESC',
        'value'   => 'open_value DESC',
        'contacts'=> 'contacts_count DESC',
    ];

    public function index(): void
    {
        $q = trim((string) $this->input('q', ''));
        $industry = (string) $this->input('industry', '');
        $owner = (string) $this->input('owner', '');
        $sort = array_key_exists($this->input('sort', ''), self::SORTS) ? $this->input('sort') : 'name';

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(c.name LIKE :q OR c.city LIKE :q OR c.email LIKE :q)';
            $params['q'] = "%$q%";
        }
        if ($industry !== '') {
            $where[] = 'c.industry = :industry';
            $params['industry'] = $industry;
        }
        if ($owner === 'mine') {
            $where[] = 'c.owner_id = :me';
            $params['me'] = Auth::id();
        }

        $select = 'c.*, u.name AS owner_name,
            (SELECT COUNT(*) FROM contacts ct WHERE ct.company_id = c.id) AS contacts_count,
            (SELECT COALESCE(SUM(l.value), 0) FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE l.company_id = c.id AND s.is_closed = 0) AS open_value';
        $from = 'FROM companies c LEFT JOIN users u ON u.id = c.owner_id WHERE ' . implode(' AND ', $where);

        $this->view('companies/index', [
            'title'      => 'Companies',
            'result'     => DB::paginate($select, $from, $params, self::SORTS[$sort]),
            'filters'    => compact('q', 'industry', 'owner', 'sort'),
            'industries' => DB::all('SELECT DISTINCT industry FROM companies WHERE industry IS NOT NULL ORDER BY industry'),
        ]);
    }

    public function show(int $id): void
    {
        $company = Company::find($id) ?? throw new HttpException(404);
        $contacts = DB::all('SELECT * FROM contacts WHERE company_id = ? ORDER BY first_name', [$id]);
        $leads = DB::all(
            'SELECT l.*, s.name AS stage, s.color FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE l.company_id = ? ORDER BY s.is_closed, l.created_at DESC',
            [$id]
        );
        $documents = DB::all('SELECT * FROM documents WHERE company_id = ? ORDER BY issue_date DESC', [$id]);

        $this->view('companies/show', [
            'title'        => $company['name'],
            'company'      => $company,
            'contacts'     => $contacts,
            'leads'        => $leads,
            'documents'    => $documents,
            'interactions' => Interaction::for('company_id', $id),
            'contactOptions' => array_filter(Contact::options(), fn($c) => $c['meta'] === $company['name']),
        ]);
    }

    public function create(): void
    {
        $this->view('companies/form', ['title' => 'New company', 'company' => ['owner_id' => Auth::id(), 'country' => 'Kenya'], 'users' => User::options()]);
    }

    public function store(): void
    {
        $data = $this->validate(Company::rules());
        $data['owner_id'] = Auth::isAdmin() && $data['owner_id'] ? $data['owner_id'] : Auth::id();
        $id = DB::insert('companies', $data);
        ActivityLogger::log('created', 'company', $id, 'added company ' . $data['name']);
        $this->success('Company created.', '/companies/' . $id);
    }

    public function edit(int $id): void
    {
        $company = Company::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $company['owner_id']);
        $this->view('companies/form', ['title' => 'Edit ' . $company['name'], 'company' => $company, 'users' => User::options()]);
    }

    public function update(int $id): void
    {
        $company = Company::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $company['owner_id']);
        $data = $this->validate(Company::rules());
        if (!Auth::isAdmin() || !$data['owner_id']) {
            $data['owner_id'] = $company['owner_id'];
        }
        DB::update('companies', $data, $id);
        $this->success('Company updated.', '/companies/' . $id);
    }

    public function destroy(int $id): void
    {
        $company = Company::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $company['owner_id']);
        DB::delete('companies', $id);
        ActivityLogger::log('deleted', 'company', $id, 'deleted company ' . $company['name']);
        $this->success('Company deleted.', '/companies');
    }
}
