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

    private const LOGO_MAX_BYTES = 512 * 1024;
    private const LOGO_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    /** Upload / replace the company logo (PNG, JPG or WebP, max 512 KB). */
    public function uploadLogo(): void
    {
        $this->guardPublicDemo();
        $file = $_FILES['logo'] ?? null;
        $error = match (true) {
            !$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE => 'Choose an image to upload.',
            $file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > self::LOGO_MAX_BYTES => 'The logo must be 512 KB or smaller.',
            $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) => 'The upload failed. Please try again.',
            default => null,
        };
        $mime = $error ? null : (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $size = $error ? false : @getimagesize($file['tmp_name']);
        if (!$error && (!isset(self::LOGO_TYPES[$mime]) || !$size)) {
            $error = 'Use a PNG, JPG or WebP image. (SVG is not accepted for security reasons.)';
        } elseif (!$error && ($size[0] > 3000 || $size[1] > 3000)) {
            $error = 'The image is too large — keep it under 3000 × 3000 pixels.';
        }
        if ($error) {
            toast($error, 'error');
            redirect('/settings');
        }

        $name = 'uploads/logo-' . bin2hex(random_bytes(4)) . '.' . self::LOGO_TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], APP_ROOT . '/public/' . $name)) {
            toast('Could not save the file — check that public/uploads is writable.', 'error');
            redirect('/settings');
        }
        $this->deleteUploadedLogo();
        save_setting('company_logo', $name);
        \App\Services\ActivityLogger::log('updated', 'settings', null, 'updated the company logo');
        $this->success('Logo updated. It now appears on quotes, invoices and emails.', '/settings');
    }

    public function removeLogo(): void
    {
        $this->guardPublicDemo();
        $this->deleteUploadedLogo();
        save_setting('company_logo', null);
        $this->success('Logo removed.', '/settings');
    }

    private function deleteUploadedLogo(): void
    {
        $current = (string) setting('company_logo', '');
        // Only ever delete files inside public/uploads
        if (preg_match('#^uploads/logo-[a-f0-9]{8}\.(png|jpg|webp)$#', $current) && is_file(APP_ROOT . '/public/' . $current)) {
            unlink(APP_ROOT . '/public/' . $current);
        }
    }

    /** On the public demo, visitors shouldn't be able to replace the branding. */
    private function guardPublicDemo(): void
    {
        if (demo_mode() && config('app.env') === 'production') {
            throw new \App\Core\HttpException(403, 'Logo changes are disabled on the public demo.');
        }
    }
}
