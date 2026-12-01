<?php
declare(strict_types=1);

/**
 * Front controller. Every request that isn't a real file comes through here.
 *
 * Locally the app root is the parent folder. On cPanel, copy the contents of
 * public/ into public_html and the rest of the project into ~/crm — the path
 * below finds either layout automatically.
 */
$appRoot = is_dir(__DIR__ . '/../app') ? dirname(__DIR__) : dirname(__DIR__) . '/crm';
require $appRoot . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

// Security headers (also set in .htaccess for static files)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

Session::start();

// First run: no database / no tables yet → show the setup screen instead of an error.
$setup = \App\Services\Installer::status();
if ($setup['state'] !== 'ready') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && current_path() === '/setup' && $setup['state'] === 'no_tables') {
        try {
            \App\Core\Csrf::verify();
            \App\Services\Installer::install();
            toast('All set! Sample data loaded — sign in with a demo account.');
            redirect('/login');
        } catch (\Throwable $e) {
            $setup['error'] = $e->getMessage();
        }
    }
    echo View::partial('setup', ['setup' => $setup]);
    exit;
}

$router = new Router();
require APP_ROOT . '/app/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', current_path());
} catch (HttpException $e) {
    http_response_code($e->status);
    if (wants_json()) {
        header('Content-Type: application/json');
        echo json_encode(['message' => $e->getMessage()]);
    } elseif ($e->status === 419) {
        toast($e->getMessage(), 'error');
        back();
    } else {
        echo View::render('errors/http', ['status' => $e->status, 'message' => $e->getMessage()], \App\Core\Auth::check() ? 'app' : 'auth');
    }
} catch (\Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    if (wants_json()) {
        header('Content-Type: application/json');
        echo json_encode(['message' => config('app.debug') ? $e->getMessage() : 'Server error.']);
    } elseif (config('app.debug')) {
        echo '<pre style="padding:2rem;white-space:pre-wrap;font:13px/1.5 monospace">' . e((string) $e) . '</pre>';
    } else {
        echo View::render('errors/http', ['status' => 500, 'message' => 'Something went wrong on our side. Please try again.'], 'auth');
    }
}
