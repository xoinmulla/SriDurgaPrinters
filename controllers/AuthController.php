<?php

class AuthController extends Controller
{
    private AuthOps $authOps;

    public function __construct()
    {
        $database = new Database();

        $this->authOps = new AuthOps(
            $database->connect()
        );
    }

    // LOGIN PAGE

    public function login()
    {
        if (!empty($_SESSION['auth_user']['id'])) {
            $this->redirect('/customers');
        }

        $this->view('auth/login', [
            'pageTitle' => 'Login',
            'error' => '',
            'username' => ''
        ]);
    }

    // AUTHENTICATE USER

    public function authenticate()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);

            die('Invalid form token. Refresh and try again.');
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            http_response_code(422);

            $this->view('auth/login', [
                'pageTitle' => 'Login',
                'error' => 'Please enter your username and password.',
                'username' => $username
            ]);

            return;
        }

        $user = $this->authOps->verifyCredentials(
            $username,
            $password
        );

        if (!$user) {
            http_response_code(401);

            $this->view('auth/login', [
                'pageTitle' => 'Login',
                'error' => 'Invalid username or password.',
                'username' => $username
            ]);

            return;
        }

        // Regenerate session ID after successful authentication.

        session_regenerate_id(true);

        $_SESSION['auth_user'] = $user;

        $_SESSION['flash_success'] =
            'Welcome back, ' . $user['full_name'] . '!';

        $this->redirect('/customers');
    }

    // LOGOUT

    public function logout()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);

            die('Invalid form token. Refresh and try again.');
        }

        unset($_SESSION['auth_user']);

        session_regenerate_id(true);

        $this->redirect('/login');
    }

    // CSRF VALIDATION

    private function verifyCsrf(): bool
    {
        return isset(
            $_POST['csrf_token'],
            $_SESSION['csrf_token']
        ) && hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        );
    }
}