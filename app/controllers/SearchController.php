<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;

/** Global search (topbar, Ctrl+K). Returns JSON. */
final class SearchController extends Controller
{
    public function index(): void
    {
        $q = trim((string) $this->input('q', ''));
        if (mb_strlen($q) < 2) {
            $this->json(['results' => []]);
        }
        $like = '%' . $q . '%';
        $results = [];

        foreach (DB::all("SELECT c.id, CONCAT_WS(' ', c.first_name, c.last_name) AS name, c.email, co.name AS company FROM contacts c LEFT JOIN companies co ON co.id = c.company_id WHERE CONCAT_WS(' ', c.first_name, c.last_name) LIKE ? OR c.email LIKE ? OR c.phone LIKE ? LIMIT 5", [$like, $like, $like]) as $r) {
            $results[] = ['type' => 'Contact', 'icon' => 'user', 'title' => $r['name'], 'subtitle' => $r['company'] ?: $r['email'], 'url' => url('/contacts/' . $r['id'])];
        }
        foreach (DB::all('SELECT id, name, city FROM companies WHERE name LIKE ? LIMIT 5', [$like]) as $r) {
            $results[] = ['type' => 'Company', 'icon' => 'building', 'title' => $r['name'], 'subtitle' => $r['city'], 'url' => url('/companies/' . $r['id'])];
        }
        foreach (DB::all('SELECT l.id, l.title, l.value, s.name AS stage FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE l.title LIKE ? LIMIT 5', [$like]) as $r) {
            $results[] = ['type' => 'Deal', 'icon' => 'target', 'title' => $r['title'], 'subtitle' => $r['stage'] . ' · ' . money_short($r['value']), 'url' => url('/leads/' . $r['id'])];
        }
        foreach (DB::all('SELECT d.id, d.number, d.type, co.name AS company FROM documents d LEFT JOIN companies co ON co.id = d.company_id WHERE d.number LIKE ? LIMIT 5', [$like]) as $r) {
            $results[] = ['type' => ucfirst($r['type']), 'icon' => $r['type'] === 'quote' ? 'file-text' : 'receipt', 'title' => $r['number'], 'subtitle' => $r['company'], 'url' => url('/documents/' . $r['id'])];
        }
        $this->json(['results' => $results]);
    }
}
