<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Core\Session;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Document;
use App\Services\ActivityLogger;

final class DocumentController extends Controller
{
    public function index(): void
    {
        $type = $this->input('type') === 'invoice' ? 'invoice' : 'quote';
        $status = (string) $this->input('status', '');
        $q = trim((string) $this->input('q', ''));

        $where = ['d.type = :type'];
        $params = ['type' => $type];
        if (in_array($status, Document::STATUSES[$type], true)) {
            $where[] = 'd.status = :status';
            $params['status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(d.number LIKE :q OR co.name LIKE :q)';
            $params['q'] = "%$q%";
        }
        $from = 'FROM documents d LEFT JOIN companies co ON co.id = d.company_id LEFT JOIN users u ON u.id = d.created_by WHERE ' . implode(' AND ', $where);

        $summary = [];
        foreach (DB::all('SELECT status, COUNT(*) AS n, SUM(total) AS total FROM documents WHERE type = ? GROUP BY status', [$type]) as $r) {
            $summary[$r['status']] = $r;
        }

        $this->view('documents/index', [
            'title'   => $type === 'quote' ? 'Quotes' : 'Invoices',
            'type'    => $type,
            'result'  => DB::paginate('d.*, co.name AS company_name, u.name AS creator_name', $from, $params, 'd.issue_date DESC, d.id DESC'),
            'filters' => compact('status', 'q'),
            'summary' => $summary,
        ]);
    }

    public function show(int $id): void
    {
        $doc = Document::find($id) ?? throw new HttpException(404);
        $this->view('documents/show', ['title' => $doc['number'], 'doc' => $doc, 'items' => Document::items($id)]);
    }

    public function print(int $id): void
    {
        $doc = Document::find($id) ?? throw new HttpException(404);
        $this->view('documents/print', ['title' => $doc['number'], 'doc' => $doc, 'items' => Document::items($id)], 'print');
    }

    public function create(): void
    {
        $type = $this->input('type') === 'invoice' ? 'invoice' : 'quote';
        $doc = [
            'type'       => $type,
            'issue_date' => date('Y-m-d'),
            'due_date'   => date('Y-m-d', strtotime($type === 'quote' ? '+14 days' : '+30 days')),
            'tax_rate'   => setting('default_tax_rate', '16'),
            'notes'      => 'Payment via M-Pesa Paybill or bank transfer. Thank you for your business.',
        ];
        $items = [['description' => '', 'quantity' => 1, 'unit_price' => '']];

        if ($leadId = (int) $this->input('lead_id')) {
            if ($lead = DB::one('SELECT * FROM leads WHERE id = ?', [$leadId])) {
                $doc += ['lead_id' => $lead['id'], 'company_id' => $lead['company_id'], 'contact_id' => $lead['contact_id']];
                $items = [['description' => preg_replace('/\s+–\s+.*$/u', '', $lead['title']), 'quantity' => 1, 'unit_price' => $lead['value']]];
            }
        }
        $this->view('documents/form', ['title' => 'New ' . $type, 'doc' => $doc, 'items' => $items] + $this->options());
    }

    public function store(): void
    {
        $type = $this->input('type') === 'invoice' ? 'invoice' : 'quote';
        [$data, $calc] = $this->validated();
        $id = DB::transaction(function () use ($type, $data, $calc) {
            $id = DB::insert('documents', $data + [
                'type'       => $type,
                'number'     => Document::nextNumber($type),
                'status'     => 'draft',
                'currency'   => setting('currency', 'KES'),
                'created_by' => Auth::id(),
                'subtotal'   => $calc['subtotal'],
                'tax_amount' => $calc['tax_amount'],
                'total'      => $calc['total'],
            ]);
            Document::saveItems($id, $calc['items']);
            return $id;
        });
        $doc = Document::find($id);
        ActivityLogger::log('created', 'document', $id, 'created ' . $type . ' ' . $doc['number'] . ($doc['company_name'] ? ' for ' . $doc['company_name'] : ''));
        $this->success(ucfirst($type) . ' ' . $doc['number'] . ' created.', '/documents/' . $id);
    }

    public function edit(int $id): void
    {
        $doc = Document::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $doc['created_by']);
        if ($doc['status'] === 'paid') {
            toast('Paid invoices are locked.', 'warning');
            redirect('/documents/' . $id);
        }
        $this->view('documents/form', ['title' => 'Edit ' . $doc['number'], 'doc' => $doc, 'items' => Document::items($id)] + $this->options());
    }

    public function update(int $id): void
    {
        $doc = Document::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $doc['created_by']);
        if ($doc['status'] === 'paid') {
            throw new HttpException(403, 'Paid invoices are locked.');
        }
        [$data, $calc] = $this->validated();
        DB::transaction(function () use ($id, $data, $calc) {
            DB::update('documents', $data + ['subtotal' => $calc['subtotal'], 'tax_amount' => $calc['tax_amount'], 'total' => $calc['total']], $id);
            Document::saveItems($id, $calc['items']);
        });
        $this->success('Saved.', '/documents/' . $id);
    }

    public function status(int $id): void
    {
        $doc = Document::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $doc['created_by']);
        $status = (string) $this->input('status');
        if (!in_array($status, Document::STATUSES[$doc['type']], true)) {
            throw new HttpException(422, 'Invalid status.');
        }
        DB::update('documents', ['status' => $status, 'paid_at' => $status === 'paid' ? date('Y-m-d H:i:s') : null], $id);
        ActivityLogger::log($status === 'paid' ? 'paid' : 'status', 'document', $id, 'marked ' . $doc['type'] . ' ' . $doc['number'] . ' as ' . $status);
        $this->success($doc['number'] . ' marked as ' . $status . '.');
    }

    /** Quote → invoice in one click. */
    public function convert(int $id): void
    {
        $quote = Document::find($id) ?? throw new HttpException(404);
        if ($quote['type'] !== 'quote') {
            throw new HttpException(422, 'Only quotes can be converted.');
        }
        if ($quote['converted_to_id']) {
            redirect('/documents/' . $quote['converted_to_id']);
        }
        $newId = DB::transaction(function () use ($quote, $id) {
            $newId = DB::insert('documents', [
                'type'              => 'invoice',
                'number'            => Document::nextNumber('invoice'),
                'company_id'        => $quote['company_id'],
                'contact_id'        => $quote['contact_id'],
                'lead_id'           => $quote['lead_id'],
                'status'            => 'draft',
                'issue_date'        => date('Y-m-d'),
                'due_date'          => date('Y-m-d', strtotime('+30 days')),
                'subtotal'          => $quote['subtotal'],
                'tax_rate'          => $quote['tax_rate'],
                'tax_amount'        => $quote['tax_amount'],
                'total'             => $quote['total'],
                'currency'          => $quote['currency'],
                'notes'             => $quote['notes'],
                'converted_from_id' => $id,
                'created_by'        => Auth::id(),
            ]);
            $items = array_map(fn($i) => array_intersect_key($i, array_flip(['description', 'quantity', 'unit_price', 'line_total'])), Document::items($id));
            Document::saveItems($newId, $items);
            DB::update('documents', ['status' => 'accepted'], $id);
            return $newId;
        });
        $invoice = Document::find($newId);
        ActivityLogger::log('converted', 'document', $newId, 'converted quote ' . $quote['number'] . ' into invoice ' . $invoice['number']);
        $this->success('Invoice ' . $invoice['number'] . ' created from ' . $quote['number'] . '.', '/documents/' . $newId);
    }

    public function destroy(int $id): void
    {
        $doc = Document::find($id) ?? throw new HttpException(404);
        $this->authorizeOwner((int) $doc['created_by']);
        if ($doc['status'] === 'paid' && !Auth::isAdmin()) {
            throw new HttpException(403, 'Only admins can delete paid invoices.');
        }
        DB::delete('documents', $id);
        ActivityLogger::log('deleted', 'document', $id, 'deleted ' . $doc['type'] . ' ' . $doc['number']);
        $this->success($doc['number'] . ' deleted.', '/documents?type=' . $doc['type']);
    }

    /** @return array{0: array, 1: array} */
    private function validated(): array
    {
        $data = $this->validate([
            'company_id' => 'required|int|exists:companies',
            'contact_id' => 'nullable|int|exists:contacts',
            'lead_id'    => 'nullable|int|exists:leads',
            'issue_date' => 'required|date',
            'due_date'   => 'nullable|date',
            'tax_rate'   => 'required|numeric|min:0|max:100',
            'notes'      => 'nullable|max:2000',
        ]);
        $calc = Document::calculate((array) ($_POST['item_description'] ?? []), (array) ($_POST['item_quantity'] ?? []), (array) ($_POST['item_price'] ?? []), (float) $data['tax_rate']);
        if (!$calc['items']) {
            Session::flash('_errors', ['items' => 'Add at least one line item.']);
            Session::flash('_old', $_POST);
            toast('Add at least one line item.', 'error');
            back();
        }
        if ($data['due_date'] && $data['due_date'] < $data['issue_date']) {
            Session::flash('_errors', ['due_date' => 'Due date can’t be before the issue date.']);
            Session::flash('_old', $_POST);
            back();
        }
        return [$data, $calc];
    }

    private function options(): array
    {
        $leads = [];
        foreach (DB::all('SELECT id, title FROM leads ORDER BY title') as $l) {
            $leads[(string) $l['id']] = $l['title'];
        }
        return ['companies' => Company::options(), 'contacts' => Contact::options(), 'leads' => $leads];
    }
}
