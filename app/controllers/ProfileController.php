<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Session;

final class ProfileController extends Controller
{
    public function edit(): void
    {
        $this->view('profile/edit', ['title' => 'My profile', 'user' => DB::one('SELECT * FROM users WHERE id = ?', [Auth::id()])]);
    }

    public function update(): void
    {
        $id = (int) Auth::id();
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
        $data = $this->validate([
            'name'             => 'required|max:100',
            'current_password' => 'nullable',
            'new_password'     => 'nullable|min:8|max:72',
        ]);
        $update = ['name' => $data['name']];

        if ($data['new_password']) {
            if (UserController::isProtected($id)) {
                toast('Password changes are disabled for demo accounts.', 'warning');
                redirect('/profile');
            }
            if (!password_verify((string) $data['current_password'], $user['password_hash'])) {
                Session::flash('_errors', ['current_password' => 'Your current password is incorrect.']);
                redirect('/profile');
            }
            $update['password_hash'] = password_hash($data['new_password'], PASSWORD_DEFAULT);
        }
        DB::update('users', $update, $id);
        $this->success('Profile updated.', '/profile');
    }
}
