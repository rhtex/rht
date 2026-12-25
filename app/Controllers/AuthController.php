<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\AuthService;

class AuthController extends BaseController
{
    protected $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function login()
    {
        if (session()->get('isLoggedIn') || $this->authService->attemptRememberLogin()) {
            return redirect()->to('dashboard'); // Assuming dashboard route exists
        }
        return view('auth/login');
    }

    public function attemptLogin()
    {
        $rules = [
            'email' => 'required|valid_email',
            'password' => 'required|min_length[4]'
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');

        $user = $this->authService->validateLogin($email, $password);

        if ($user) {
            log_message('error', 'Login Successful for: ' . $email);
            $this->authService->loginUser($user);

            if ($this->request->getPost('remember')) {
                $this->authService->issueRememberToken((int) $user['id']);
            }

            // If user is Admin and maintenance mode is active, set bypass cookie
            $flagFile = WRITEPATH . 'maintenance.flag';
            if (file_exists($flagFile)) {
                $raw = @file_get_contents($flagFile);
                $maintData = json_decode((string) $raw, true) ?: [];
                $secret = $maintData['secret'] ?? '';
                if (!empty($secret) && session()->get('role') === 'admin') {
                    setcookie('rht_maintenance_bypass', $secret, [
                        'expires'  => time() + (86400 * 7),
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }
            }

            return redirect()->to('dashboard')->with('success', 'Welcome back!');
        } else {
            log_message('error', 'Login Failed for: ' . $email);
            return redirect()->back()->withInput()->with('error', 'Invalid login credentials or account inactive.');
        }
    }

    public function logout()
    {
        // Clear maintenance bypass cookie upon logout if present
        if (isset($_COOKIE['rht_maintenance_bypass'])) {
            setcookie('rht_maintenance_bypass', '', [
                'expires' => time() - 3600,
                'path'    => '/',
            ]);
            unset($_COOKIE['rht_maintenance_bypass']);
        }

        $this->authService->logout();
        return redirect()->to('/login');
    }

    public function profile()
    {
        $userId = (int) (session()->get('user_id') ?? session()->get('id') ?? 0);
        if ($userId <= 0) {
            return redirect()->to('login');
        }

        $userModel = new \App\Models\UserModel();
        $user = $userModel->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id', 'left')
            ->where('users.id', $userId)
            ->first();

        if (!$user) {
            return redirect()->to('dashboard')->with('error', 'User profile not found.');
        }

        $employee = null;
        if (!empty($user['employee_id'])) {
            $employee = (new \App\Models\EmployeeModel())->find((int) $user['employee_id']);
        }

        return view('auth/profile', [
            'title'    => 'My Profile',
            'user'     => $user,
            'employee' => $employee,
        ]);
    }

    public function changePassword()
    {
        return view('auth/change_password');
    }

    public function updatePassword()
    {
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel = new \App\Models\UserModel();
        $user = $userModel->find(session()->get('id'));

        if (!password_verify($this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Incorrect current password.');
        }

        $userModel->save([
            'id' => $user['id'],
            'password' => $this->request->getPost('new_password')
        ]);

        return redirect()->back()->with('success', 'Password updated successfully.');
    }
}
