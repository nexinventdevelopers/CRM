<?php
/**
 * Route table. All routes require a signed-in user unless marked 'guest'.
 * Admin-only routes are marked ['role' => 'admin']. All POSTs are CSRF-protected.
 *
 * @var \App\Core\Router $router
 */

use App\Controllers\AuthController;
use App\Controllers\AutomationController;
use App\Controllers\CompanyController;
use App\Controllers\ContactController;
use App\Controllers\DashboardController;
use App\Controllers\DocumentController;
use App\Controllers\InteractionController;
use App\Controllers\LeadController;
use App\Controllers\ProfileController;
use App\Controllers\SearchController;
use App\Controllers\SettingsController;
use App\Controllers\StyleguideController;
use App\Controllers\TaskController;
use App\Controllers\UserController;

$admin = ['role' => 'admin'];

// Auth
$router->get('/login', [AuthController::class, 'showLogin'], ['guest' => true]);
$router->post('/login', [AuthController::class, 'login'], ['guest' => true]);
$router->post('/logout', [AuthController::class, 'logout']);

// Dashboard & search
$router->get('/', [DashboardController::class, 'index']);
$router->get('/search', [SearchController::class, 'index']);

// Companies
$router->get('/companies', [CompanyController::class, 'index']);
$router->get('/companies/create', [CompanyController::class, 'create']);
$router->post('/companies', [CompanyController::class, 'store']);
$router->get('/companies/{id}', [CompanyController::class, 'show']);
$router->get('/companies/{id}/edit', [CompanyController::class, 'edit']);
$router->post('/companies/{id}', [CompanyController::class, 'update']);
$router->post('/companies/{id}/delete', [CompanyController::class, 'destroy']);

// Contacts
$router->get('/contacts', [ContactController::class, 'index']);
$router->get('/contacts/create', [ContactController::class, 'create']);
$router->post('/contacts', [ContactController::class, 'store']);
$router->get('/contacts/{id}', [ContactController::class, 'show']);
$router->get('/contacts/{id}/edit', [ContactController::class, 'edit']);
$router->post('/contacts/{id}', [ContactController::class, 'update']);
$router->post('/contacts/{id}/delete', [ContactController::class, 'destroy']);

// Leads & pipeline
$router->get('/leads', [LeadController::class, 'board']);
$router->get('/leads/create', [LeadController::class, 'create']);
$router->post('/leads', [LeadController::class, 'store']);
$router->get('/leads/{id}', [LeadController::class, 'show']);
$router->get('/leads/{id}/edit', [LeadController::class, 'edit']);
$router->post('/leads/{id}', [LeadController::class, 'update']);
$router->post('/leads/{id}/move', [LeadController::class, 'move']);
$router->post('/leads/{id}/delete', [LeadController::class, 'destroy']);

// Interactions
$router->get('/interactions', [InteractionController::class, 'index']);
$router->post('/interactions', [InteractionController::class, 'store']);
$router->post('/interactions/{id}/delete', [InteractionController::class, 'destroy']);

// Tasks
$router->get('/tasks', [TaskController::class, 'index']);
$router->get('/tasks/create', [TaskController::class, 'create']);
$router->post('/tasks', [TaskController::class, 'store']);
$router->get('/tasks/{id}/edit', [TaskController::class, 'edit']);
$router->post('/tasks/{id}', [TaskController::class, 'update']);
$router->post('/tasks/{id}/toggle', [TaskController::class, 'toggle']);
$router->post('/tasks/{id}/delete', [TaskController::class, 'destroy']);

// Quotes & invoices
$router->get('/documents', [DocumentController::class, 'index']);
$router->get('/documents/create', [DocumentController::class, 'create']);
$router->post('/documents', [DocumentController::class, 'store']);
$router->get('/documents/{id}', [DocumentController::class, 'show']);
$router->get('/documents/{id}/edit', [DocumentController::class, 'edit']);
$router->get('/documents/{id}/print', [DocumentController::class, 'print']);
$router->post('/documents/{id}', [DocumentController::class, 'update']);
$router->post('/documents/{id}/status', [DocumentController::class, 'status']);
$router->post('/documents/{id}/convert', [DocumentController::class, 'convert']);
$router->post('/documents/{id}/delete', [DocumentController::class, 'destroy']);

// Profile
$router->get('/profile', [ProfileController::class, 'edit']);
$router->post('/profile', [ProfileController::class, 'update']);

// Admin
$router->get('/users', [UserController::class, 'index'], $admin);
$router->get('/users/create', [UserController::class, 'create'], $admin);
$router->post('/users', [UserController::class, 'store'], $admin);
$router->get('/users/{id}/edit', [UserController::class, 'edit'], $admin);
$router->post('/users/{id}', [UserController::class, 'update'], $admin);
$router->post('/users/{id}/toggle', [UserController::class, 'toggle'], $admin);

$router->get('/settings', [SettingsController::class, 'edit'], $admin);
$router->post('/settings', [SettingsController::class, 'update'], $admin);
$router->post('/settings/logo', [SettingsController::class, 'uploadLogo'], $admin);
$router->post('/settings/logo/delete', [SettingsController::class, 'removeLogo'], $admin);

$router->get('/automation', [AutomationController::class, 'index'], $admin);
$router->post('/automation/run', [AutomationController::class, 'run'], $admin);
$router->get('/automation/emails/{id}', [AutomationController::class, 'preview'], $admin);

$router->get('/styleguide', [StyleguideController::class, 'index'], $admin);
