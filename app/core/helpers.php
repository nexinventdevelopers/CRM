<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;

/* ------------------------------------------------------------------
 | Config & URLs
 * ------------------------------------------------------------------ */

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function demo_mode(): bool
{
    return (bool) config('app.demo_mode', false);
}

/** URL prefix when the app lives in a sub-folder, e.g. "/crm". Empty at the domain root. */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        if ($configured = config('app.url')) {
            $base = rtrim((string) parse_url($configured, PHP_URL_PATH), '/');
        } else {
            $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        }
    }
    return $base;
}

function url(string $path = '/', array $query = []): string
{
    $url = base_path() . '/' . ltrim($path, '/');
    $query = array_filter($query, fn($v) => $v !== null && $v !== '');
    return ($url === '' ? '/' : $url) . ($query ? '?' . http_build_query($query) : '');
}

/** Absolute URL (for emails and CLI). */
function absolute_url(string $path = '/'): string
{
    if ($configured = config('app.url')) {
        return rtrim($configured, '/') . '/' . ltrim($path, '/');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    return "$scheme://$host" . url($path);
}

function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return '/' . trim($path, '/');
}

function nav_active(string $prefix): string
{
    $path = current_path();
    $match = $prefix === '/' ? $path === '/' : ($path === $prefix || str_starts_with($path, $prefix . '/'));
    return $match ? 'is-active' : '';
}

/** Current query string with some keys replaced (for filters / pagination links). */
function query_with(array $changes): string
{
    $q = array_merge($_GET, $changes);
    $q = array_filter($q, fn($v) => $v !== null && $v !== '');
    return url(current_path(), $q);
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target, true, 302);
    exit;
}

function back(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === parse_url('//' . $host, PHP_URL_HOST)) {
        header('Location: ' . $ref, true, 302);
        exit;
    }
    redirect('/');
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

/* ------------------------------------------------------------------
 | Escaping, forms, flash
 * ------------------------------------------------------------------ */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function old(string $key, mixed $default = null): mixed
{
    $old = Session::getFlash('_old');
    return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
}

function field_error(string $key): ?string
{
    return Session::getFlash('_errors', [])[$key] ?? null;
}

function toast(string $message, string $type = 'success'): void
{
    Session::flash('toast', ['type' => $type, 'message' => $message]);
}

/* ------------------------------------------------------------------
 | Auth shortcuts
 * ------------------------------------------------------------------ */

function auth_user(): ?array
{
    return Auth::user();
}

function is_admin(): bool
{
    return Auth::isAdmin();
}

function can_modify(mixed $ownerId): bool
{
    return Auth::canModify($ownerId === null ? null : (int) $ownerId);
}

/* ------------------------------------------------------------------
 | Settings
 * ------------------------------------------------------------------ */

function setting(string $key, mixed $default = null): mixed
{
    static $cache = null;
    if ($cache === null || $key === '__refresh') {
        $cache = [];
        foreach (Database::all('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
        if ($key === '__refresh') {
            return null;
        }
    }
    return $cache[$key] ?? $default;
}

function save_setting(string $key, ?string $value): void
{
    Database::run(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
    setting('__refresh');
}

/* ------------------------------------------------------------------
 | Formatting
 * ------------------------------------------------------------------ */

function money(mixed $amount, ?string $currency = null, bool $decimals = false): string
{
    $currency ??= setting('currency', 'KES');
    return $currency . ' ' . number_format((float) $amount, $decimals ? 2 : 0);
}

/** Short money: KES 1.2M, KES 450K */
function money_short(mixed $amount, ?string $currency = null): string
{
    $currency ??= setting('currency', 'KES');
    $a = (float) $amount;
    $s = match (true) {
        $a >= 1_000_000 => rtrim(rtrim(number_format($a / 1_000_000, 1), '0'), '.') . 'M',
        $a >= 1_000     => rtrim(rtrim(number_format($a / 1_000, 1), '0'), '.') . 'K',
        default         => number_format($a),
    };
    return "$currency $s";
}

function fmt_date(?string $date, string $format = 'j M Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

function fmt_datetime(?string $date): string
{
    return $date ? date('j M Y, g:i a', strtotime($date)) : '—';
}

/** "in 3 days", "2 hours ago", "today at 2:30 pm" */
function time_ago(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    $diff = time() - $ts;
    $future = $diff < 0;
    $d = abs($diff);
    $text = match (true) {
        $d < 60      => 'just now',
        $d < 3600    => floor($d / 60) . ' min',
        $d < 86400   => floor($d / 3600) . ' hr',
        $d < 604800  => floor($d / 86400) . ' day' . (floor($d / 86400) > 1 ? 's' : ''),
        $d < 2592000 => floor($d / 604800) . ' wk',
        default      => null,
    };
    if ($text === null) {
        return fmt_date($date);
    }
    if ($text === 'just now') {
        return $text;
    }
    return $future ? "in $text" : "$text ago";
}

function due_label(string $dueAt, string $status = 'open'): array
{
    $ts = strtotime($dueAt);
    $today = strtotime('today');
    if ($status === 'done') {
        return ['label' => fmt_date($dueAt, 'j M'), 'tone' => 'muted'];
    }
    if ($ts < time()) {
        return ['label' => 'Overdue · ' . fmt_date($dueAt, 'j M'), 'tone' => 'danger'];
    }
    if ($ts < $today + 86400) {
        return ['label' => 'Today · ' . date('g:i a', $ts), 'tone' => 'warning'];
    }
    if ($ts < $today + 2 * 86400) {
        return ['label' => 'Tomorrow · ' . date('g:i a', $ts), 'tone' => 'info'];
    }
    return ['label' => fmt_date($dueAt, 'D, j M'), 'tone' => 'neutral'];
}

function initials(?string $name): string
{
    $parts = preg_split('/\s+/', trim((string) $name));
    $i = mb_substr($parts[0] ?? '', 0, 1) . mb_substr(count($parts) > 1 ? end($parts) : '', 0, 1);
    return mb_strtoupper($i ?: '?');
}

/** Stable avatar colour index from a string. */
function avatar_tone(?string $seed): int
{
    return (crc32((string) $seed) % 6) + 1;
}

function str_limit(?string $text, int $limit = 80): string
{
    $text = (string) $text;
    return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 1)) . '…' : $text;
}

function label(string $value): string
{
    return ucfirst(str_replace('_', ' ', $value));
}

/* ------------------------------------------------------------------
 | Views & components
 * ------------------------------------------------------------------ */

function icon(string $name, string $class = ''): string
{
    static $sprite = null;
    $sprite ??= asset('icons/sprite.svg');
    return '<svg class="icon ' . e($class) . '" aria-hidden="true" focusable="false"><use href="' . e($sprite) . '#' . e($name) . '"></use></svg>';
}

function partial(string $view, array $data = []): string
{
    return View::partial($view, $data);
}

/** Render a UI component from app/views/components/{name}.php */
function component(string $name, array $props = []): string
{
    return View::partial('components/' . $name, ['p' => $props]);
}

function status_tone(string $status): string
{
    return match ($status) {
        'paid', 'accepted', 'done', 'sent_ok' => 'success',
        'sent', 'open'                        => 'info',
        'overdue', 'declined', 'failed'       => 'danger',
        'draft', 'cancelled', 'skipped'       => 'neutral',
        default                               => 'neutral',
    };
}

function priority_tone(string $priority): string
{
    return ['high' => 'danger', 'medium' => 'warning', 'low' => 'neutral'][$priority] ?? 'neutral';
}

function interaction_icon(string $type): string
{
    return ['call' => 'phone', 'meeting' => 'users', 'email' => 'mail', 'note' => 'sticky-note'][$type] ?? 'message';
}

/** Options helpers for selects. */
function options_from(array $rows, string $labelKey = 'name', string $valueKey = 'id'): array
{
    $out = [];
    foreach ($rows as $r) {
        $out[(string) $r[$valueKey]] = $r[$labelKey];
    }
    return $out;
}

/**
 * Wrap a form control with label, help text and validation error.
 * Used by the components in app/views/components.
 */
function field_wrap(array $p, string $control): string
{
    $name = $p['name'] ?? '';
    $id = $p['id'] ?? 'f-' . preg_replace('/[^a-z0-9_-]/i', '-', $name);
    $error = $p['error'] ?? field_error(rtrim($name, '[]'));
    $classes = trim('field ' . ($error ? 'has-error ' : '') . (!empty($p['span']) ? 'span-2 ' : '') . ($p['class'] ?? ''));
    $html = '<div class="' . e($classes) . '">';
    if (!empty($p['label'])) {
        $html .= '<label class="field-label" for="' . e($id) . '">' . e($p['label'])
            . (!empty($p['required']) ? ' <span class="req" aria-hidden="true">*</span>' : '')
            . (!empty($p['optional']) ? ' <span class="optional">Optional</span>' : '')
            . '</label>';
    }
    $html .= $control;
    $meta = '';
    if ($error) {
        $meta .= '<p class="field-error" id="' . e($id) . '-error">' . icon('alert-circle') . e($error) . '</p>';
    } elseif (!empty($p['help'])) {
        $meta .= '<p class="field-help" id="' . e($id) . '-help">' . e($p['help']) . '</p>';
    }
    if (!empty($p['counter'])) {
        $meta .= '<span class="char-count"></span>';
    }
    if ($meta) {
        $html .= '<div class="field-meta">' . $meta . '</div>';
    }
    return $html . '</div>';
}

/** Build common HTML attributes for a control. */
function control_attrs(array $p, string $id): string
{
    $name = $p['name'] ?? '';
    $error = $p['error'] ?? field_error(rtrim($name, '[]'));
    $attrs = ['id="' . e($id) . '"', 'name="' . e($name) . '"'];
    foreach (['placeholder', 'maxlength', 'min', 'max', 'step', 'autocomplete', 'inputmode', 'pattern'] as $a) {
        if (isset($p[$a])) {
            $attrs[] = $a . '="' . e($p[$a]) . '"';
        }
    }
    foreach (['required', 'disabled', 'readonly', 'autofocus'] as $a) {
        if (!empty($p[$a])) {
            $attrs[] = $a;
        }
    }
    if ($error) {
        $attrs[] = 'aria-invalid="true" aria-describedby="' . e($id) . '-error"';
    } elseif (!empty($p['help'])) {
        $attrs[] = 'aria-describedby="' . e($id) . '-help"';
    }
    if (!empty($p['counter'])) {
        $attrs[] = 'data-counter';
    }
    return implode(' ', $attrs);
}

function field_id(array $p): string
{
    return $p['id'] ?? 'f-' . preg_replace('/[^a-z0-9_-]/i', '-', rtrim($p['name'] ?? 'x', '[]'));
}

/* ------------------------------------------------------------------
 | Company logo
 * ------------------------------------------------------------------ */

/**
 * Path (relative to public/) of the company logo, or null to use the "N" mark.
 * Order: logo uploaded in Settings → a file committed at assets/img/logo.{png,jpg,webp} → none.
 */
function company_logo_path(): ?string
{
    $candidates = [];
    if ($uploaded = setting('company_logo')) {
        $candidates[] = $uploaded;
    }
    foreach (['png', 'jpg', 'webp'] as $ext) {
        $candidates[] = "assets/img/logo.$ext";
    }
    foreach ($candidates as $rel) {
        if (is_file(APP_ROOT . '/public/' . $rel)) {
            return $rel;
        }
    }
    return null;
}

function company_logo_url(): ?string
{
    $rel = company_logo_path();
    if (!$rel) {
        return null;
    }
    return url($rel) . '?v=' . filemtime(APP_ROOT . '/public/' . $rel);
}

/**
 * Logo as a base64 data URI for emails. The Mailer swaps it for an embedded
 * CID attachment when sending over SMTP, so it shows in Gmail/Outlook without
 * the recipient having to load remote images.
 */
function company_logo_data_uri(): ?string
{
    $rel = company_logo_path();
    if (!$rel) {
        return null;
    }
    $file = APP_ROOT . '/public/' . $rel;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
        return null;
    }
    return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file));
}
