<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database as DB;

final class Document
{
    public const STATUSES = [
        'quote'   => ['draft', 'sent', 'accepted', 'declined', 'cancelled'],
        'invoice' => ['draft', 'sent', 'paid', 'overdue', 'cancelled'],
    ];

    public static function find(int $id): ?array
    {
        return DB::one(
            "SELECT d.*, co.name AS company_name, co.address AS company_address, co.city AS company_city, co.email AS company_email, co.phone AS company_phone,
                    CONCAT_WS(' ', c.first_name, c.last_name) AS contact_name, c.email AS contact_email,
                    l.title AS lead_title, u.name AS creator_name, src.number AS converted_from_number,
                    (SELECT x.id FROM documents x WHERE x.converted_from_id = d.id LIMIT 1) AS converted_to_id
             FROM documents d
             LEFT JOIN companies co ON co.id = d.company_id
             LEFT JOIN contacts c ON c.id = d.contact_id
             LEFT JOIN leads l ON l.id = d.lead_id
             LEFT JOIN users u ON u.id = d.created_by
             LEFT JOIN documents src ON src.id = d.converted_from_id
             WHERE d.id = ?",
            [$id]
        );
    }

    public static function items(int $id): array
    {
        return DB::all('SELECT * FROM document_items WHERE document_id = ? ORDER BY position, id', [$id]);
    }

    /** QT-2026-0007 style numbering, sequential per type and year. */
    public static function nextNumber(string $type): string
    {
        $prefix = setting($type === 'quote' ? 'quote_prefix' : 'invoice_prefix', $type === 'quote' ? 'QT' : 'INV') . '-' . date('Y') . '-';
        $last = DB::value('SELECT number FROM documents WHERE number LIKE ? ORDER BY number DESC LIMIT 1', [$prefix . '%']);
        $seq = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Normalise posted line items and calculate totals on the server (never trust client maths).
     * @return array{items: array, subtotal: float, tax_amount: float, total: float}
     */
    public static function calculate(array $descriptions, array $quantities, array $prices, float $taxRate): array
    {
        $items = [];
        foreach ($descriptions as $i => $desc) {
            $desc = trim((string) $desc);
            $qty = round((float) ($quantities[$i] ?? 0), 2);
            $price = round((float) ($prices[$i] ?? 0), 2);
            if ($desc === '' && $price == 0.0) {
                continue; // skip blank rows
            }
            $items[] = [
                'description' => mb_substr($desc, 0, 255),
                'quantity'    => max(0, $qty),
                'unit_price'  => max(0, $price),
                'line_total'  => round(max(0, $qty) * max(0, $price), 2),
            ];
        }
        $subtotal = round(array_sum(array_column($items, 'line_total')), 2);
        $tax = round($subtotal * $taxRate / 100, 2);
        return ['items' => $items, 'subtotal' => $subtotal, 'tax_amount' => $tax, 'total' => round($subtotal + $tax, 2)];
    }

    public static function saveItems(int $documentId, array $items): void
    {
        DB::run('DELETE FROM document_items WHERE document_id = ?', [$documentId]);
        foreach ($items as $pos => $item) {
            DB::insert('document_items', $item + ['document_id' => $documentId, 'position' => $pos + 1]);
        }
    }
}
