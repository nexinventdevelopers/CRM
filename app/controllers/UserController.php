<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Services\ActivityLogger;

final class UserController extends Controller
{
    /** Seeded demo accounts are protected in demo mode so visitors can always log in. */
    public static function isProtected(int $id): bool
    {
        return demo_mode() && $id <= 3;
    }

    public function index(): void
    {
        $users = DB::all(
            "SELECT u.*,
                (SELECT COUNT(*) FROM leads l JOIN pipeline_stages s ON s.id = l.stage_id WHERE l.owner_id = u.id AND s.is_closed = 0) AS open_deals,
                (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = u.id AND t.status = 'open') AS open_tasks
             FROM users u ORDER BY u.is_active DESC, u.role, u.name"
        );
        $this->view('users/index', ['title' => 'Users', 'users' => $users]);
    }

    public function create(): void
    {
        $this->view('users/form', ['title' => 'New user', 'user' => ['role' => 'staff', 'is_active' => 1]]);
    }

    public function store(): void
    {
        $data = $this->validate([
            'name'      => 'required|max:100',
            'email'     => 'required|email|max:150|unique:users,0',
            'role'      => 'required|in:admin,staff',
            'password'  => 'required|min:8|max:72',
            'is_active' => 'bool',
        ]);
        $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        unset($data['password']);
        $id = DB::insert('users', $data);
        ActivityLogger::log('created', 'user', $id, 'added team member ' . $data['name']);
        $this->success('User created. They can sign in now.', '/users');
    }

    public function edit(int $id): void
    {
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $this->view('users/form', ['title' => 'Edit ' . $user['name'], 'user' => $user]);
    }

    public function update(int $id): void
    {
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $data = $this->validate([
            'name'      => 'required|max:100',
            'email'     => "required|email|max:150|unique:users,$id",
            'role'      => 'required|in:admin,staff',
            'password'  => 'nullable|min:8|max:72',
            'is_active' => 'bool',
        ]);
        if (self::isProtected($id)) {
            // Name only — keep demo logins working.
            $data = ['name' => $data['name']];
            toast('Demo accounts are protected: only the name was updated.', 'warning');
        } else {
            if ($id === Auth::id()) {
                $data['role'] = 'admin';      // can't demote yourself
                $data['is_active'] = 1;       // or lock yourself out
            }
            if ($data['password']) {
                $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            unset($data['password']);
        }
        DB::update('users', $data, $id);
        if (!self::isProtected($id)) {
            toast('User updated.');
        }
        redirect('/users');
    }

    public function toggle(int $id): void
    {
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$id]) ?? throw new HttpException(404);
        if ($id === Auth::id() || self::isProtected($id)) {
            throw new HttpException(403, $id === Auth::id() ? 'You can’t deactivate your own account.' : 'Demo accounts can’t be deactivated.');
        }
        DB::update('users', ['is_active' => $user['is_active'] ? 0 : 1], $id);
        $this->success($user['name'] . ($user['is_active'] ? ' deactivated.' : ' reactivated.'));
    }
}
