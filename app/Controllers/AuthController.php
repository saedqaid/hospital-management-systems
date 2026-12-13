<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\Validator;

/**
 * AuthController
 * Manages user authentication: displaying the login form, handling login requests,
 * validating CSRF tokens and user credentials, and managing user logout.
 */
class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function loginForm(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }

        $this->viewPartial('auth/login', [
            'pageTitle' => 'تسجيل الدخول - ' . (defined('APP_NAME_AR') ? APP_NAME_AR : 'نظام إدارة المستشفى'),
        ]);
    }

    /**
     * Process login submission.
     */
    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }

        // Validate CSRF token
        if (!Csrf::validate()) {
            Session::setFlash('error', 'انتهت صلاحية جلسة الأمان (CSRF). يرجى إعادة المحاولة.');
            $this->redirect('login');
        }

        // Validate input fields
        $validator = Validator::make($_POST);
        $validator->required('email', 'البريد الإلكتروني')
            ->email('email', 'البريد الإلكتروني')
            ->required('password', 'كلمة المرور');

        if ($validator->fails()) {
            Session::setFlash('error', $validator->firstError() ?? 'يرجى إدخال البريد الإلكتروني وكلمة المرور بشكل صحيح.');
            $this->redirect('login');
        }

        $email = trim((string) $this->input('email', ''));
        $password = (string) $this->input('password', '');

        // Verify credentials with Auth helper
        if (Auth::attempt($email, $password)) {
            Session::setFlash('success', 'تم تسجيل الدخول بنجاح. أهلاً بك في النظام.');
            $this->redirect('dashboard');
        }

        Session::setFlash('error', 'البريد الإلكتروني أو كلمة المرور غير صحيحة، أو أن الحساب معطل.');
        $this->redirect('login');
    }

    /**
     * Terminate the authenticated session and redirect to login page.
     */
    public function logout(): void
    {
        Auth::logout();
        Session::start();
        Session::setFlash('success', 'تم تسجيل الخروج بنجاح.');
        $this->redirect('login');
    }
}
