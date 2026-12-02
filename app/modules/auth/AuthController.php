<?php

/**
 * Auth Controller
 * 
 * Handles authentication (login, logout, password reset)
 */

class AuthController extends Controller
{

    public function login()
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }

        $data = [
            'title' => 'Login - SIMRS',
            'timeout' => isset($_GET['timeout']) ? true : false
        ];

        $this->view('auth/views/login', $data, false);
    }

    public function doLogin()
    {
        if (!isPost()) {
            $this->redirect('auth/login');
        }

        $this->requireCsrf();

        $username = $this->post('username');
        $password = $this->post('password');
        $remember = $this->post('remember');

        $errors = $this->validate([
            'username' => $username,
            'password' => $password
        ], [
            'username' => 'required',
            'password' => 'required'
        ]);

        if (!empty($errors)) {
            flashOld($_POST);
            $this->setFlash('error', 'Username dan password wajib diisi');
            $this->redirect('auth/login');
        }

        $result = Auth::attempt($username, $password);

        if ($result['success']) {
            $intendedUrl = Session::get('intended_url', 'dashboard');
            Session::remove('intended_url');

            $this->setFlash('success', 'Login berhasil');
            $this->redirect($intendedUrl);
        } else {
            flashOld($_POST);
            $this->setFlash('error', $result['message']);
            $this->redirect('auth/login');
        }
    }

    public function logout()
    {
        Auth::logout();
        $this->setFlash('success', 'Anda telah logout');
        $this->redirect('auth/login');
    }

    public function forgotPassword()
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }

        $data = [
            'title' => 'Lupa Password - SIMRS'
        ];

        $this->view('auth/views/forgot-password', $data, false);
    }

    public function doForgotPassword()
    {
        if (!isPost()) {
            $this->redirect('auth/forgot-password');
        }

        $this->requireCsrf();

        $email = $this->post('email');

        $errors = $this->validate([
            'email' => $email
        ], [
            'email' => 'required|email'
        ]);

        if (!empty($errors)) {
            flashOld($_POST);
            $this->setFlash('error', 'Email tidak valid');
            $this->redirect('auth/forgot-password');
        }

        // Mail transport is not configured in this installation; avoid claiming an email was sent
        $this->setFlash(
            'error',
            'Layanan pengiriman email reset password belum dikonfigurasi. Silakan hubungi administrator sistem untuk reset password.'
        );

        $this->redirect('auth/forgot-password');
    }

    public function resetPassword()
    {
        $token = $this->get('token');

        if (empty($token)) {
            $this->setFlash('error', 'Token tidak valid');
            $this->redirect('auth/forgot-password');
        }

        $user = Auth::verifyPasswordResetToken($token);

        if (!$user) {
            $this->setFlash('error', 'Token tidak valid atau sudah kadaluarsa');
            $this->redirect('auth/forgot-password');
        }

        $data = [
            'title' => 'Reset Password - SIMRS',
            'token' => $token
        ];

        $this->view('auth/views/reset-password', $data, false);
    }

    public function doResetPassword()
    {
        if (!isPost()) {
            $this->redirect('auth/forgot-password');
        }

        $this->requireCsrf();

        $token = $this->post('token');
        $password = $this->post('password');
        $passwordConfirm = $this->post('password_confirm');

        $errors = $this->validate([
            'password' => $password,
            'password_confirm' => $passwordConfirm
        ], [
            'password' => 'required|min:8',
            'password_confirm' => 'required|matches:password'
        ]);

        if (!empty($errors)) {
            flashOld($_POST);
            $this->setFlash('error', 'Password minimal 8 karakter dan harus sama');
            $this->redirect('auth/reset-password?token=' . $token);
        }

        $result = Auth::resetPassword($token, $password);

        if ($result) {
            $this->setFlash('success', 'Password berhasil direset. Silakan login');
            $this->redirect('auth/login');
        } else {
            $this->setFlash('error', 'Token tidak valid atau sudah kadaluarsa');
            $this->redirect('auth/forgot-password');
        }
    }

    public function changePassword()
    {
        $this->requireAuth();

        $data = [
            'title' => 'Ubah Password - SIMRS'
        ];

        $this->view('auth/views/change-password', $data);
    }

    public function doChangePassword()
    {
        $this->requireAuth();

        if (!isPost()) {
            $this->redirect('auth/change-password');
        }

        $this->requireCsrf();

        $currentPassword = $this->post('current_password');
        $newPassword = $this->post('new_password');
        $newPasswordConfirm = $this->post('new_password_confirm');

        $errors = $this->validate([
            'current_password' => $currentPassword,
            'new_password' => $newPassword,
            'new_password_confirm' => $newPasswordConfirm
        ], [
            'current_password' => 'required',
            'new_password' => 'required|min:8',
            'new_password_confirm' => 'required|matches:new_password'
        ]);

        if (!empty($errors)) {
            $this->setFlash('error', 'Password tidak valid');
            $this->redirect('auth/change-password');
        }

        $userId = Auth::id();
        $user = Database::fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);

        if (!Auth::verifyPassword($currentPassword, $user['password'])) {
            $this->setFlash('error', 'Password lama tidak sesuai');
            $this->redirect('auth/change-password');
        }

        $hashedPassword = Auth::hashPassword($newPassword);
        Database::update('users', [
            'password' => $hashedPassword,
            'updated_at' => date('Y-m-d H:i:s')
        ], ['id' => $userId]);

        $this->logAudit('update', 'auth', 'users', $userId, 'Ubah password');

        $this->setFlash('success', 'Password berhasil diubah');
        $this->redirect('dashboard');
    }
}
