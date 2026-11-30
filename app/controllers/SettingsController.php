<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class SettingsController extends Controller
{
    private const KEYS = ['company_name', 'company_email', 'company_phone', 'company_address', 'currency', 'default_tax_rate', 'quote_prefix', 'invoice_prefix', 'reminders_enabled'];

    public function edit(): void
    {
        $values = [];
        foreach (self::KEYS as $k) {
            $values[$k] = setting($k);
        }
        $this->view('settings/edit', ['title' => 'Settings', 's' => $values]);
    }

    public function update(): void
    {
        $data = $this->validate([
            'company_name'      => 'required|max:100',
            'company_email'     => 'nullable|email|max:150',
            'company_phone'     => 'nullable|phone',
            'company_address'   => 'nullable|max:190',
            'currency'          => 'required|in:KES,UGX,TZS,RWF,USD,EUR,GBP',
            'default_tax_rate'  => 'required|numeric|min:0|max:100',
            'quote_prefix'      => 'required|max:6',
            'invoice_prefix'    => 'required|max:6',
            'reminders_enabled' => 'bool',
        ]);
        foreach ($data as $k => $v) {
            save_setting($k, $v === null ? null : (string) $v);
        }
        $this->success('Settings saved.', '/settings');
    }
}
