<?php
/**
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */
namespace App\Core;

/**
 * Base Controller class.
 * All module controllers extend this class.
 */
class Controller
{
    /** @var array Data to pass to views */
    protected array $viewData = [];

    public function __construct()
    {
    }

    /**
     * Render a view file with the layout.
     *
     * @param string $view  View path relative to views/ (e.g. 'patients/index')
     * @param array  $data  Data to extract into the view
     */
    protected function view(string $view, array $data = []): void
    {
        $data = array_merge($this->viewData, $data);
        extract($data);

        $viewFile = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewFile)) {
            http_response_code(500);
            echo "View not found: {$view}";
            return;
        }

        // Capture view content
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Check if layout should be used
        $layoutFile = BASE_PATH . '/views/layouts/app.php';
        if (file_exists($layoutFile)) {
            $pageTitle = $data['pageTitle'] ?? $data['title'] ?? 'HMS';
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    /**
     * Render a view without layout (for AJAX, partials, etc.).
     */
    protected function viewPartial(string $view, array $data = []): void
    {
        extract(array_merge($this->viewData, $data));
        $viewFile = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        }
    }

    /**
     * Redirect to another URL.
     */
    protected function redirect(string $url): void
    {
        header('Location: ' . BASE_URL . '/' . ltrim($url, '/'));
        exit;
    }

    /**
     * Return JSON response.
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Set flash message in session.
     */
    protected function setFlash(string $type, mixed $message): void
    {
        Session::setFlash($type, $message);
    }

    /**
     * Require authentication. Redirects to login if not authenticated.
     */
    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            $this->setFlash('error', 'يجب تسجيل الدخول أولاً');
            $this->redirect('login');
        }
    }

    /**
     * Require specific role(s).
     *
     * @param array|string $roles Allowed role name(s)
     */
    protected function requireRole(array|string $roles): void
    {
        $this->requireAuth();
        $roles = (array) $roles;
        if (!Auth::hasRole($roles)) {
            http_response_code(403);
            $this->view('errors/403', ['pageTitle' => 'Access Denied']);
            exit;
        }
    }

    /**
     * Require specific permission slug.
     */
    protected function requirePermission(string $permissionSlug): void
    {
        $this->requireAuth();
        if (!Auth::can($permissionSlug)) {
            http_response_code(403);
            $this->view('errors/403', ['pageTitle' => 'Access Denied']);
            exit;
        }
    }


    /**
     * Get POST data with optional default.
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Get all GET and POST data.
     */
    protected function allInput(): array
    {
        return array_merge($_GET, $_POST);
    }

    /**
     * Alias of view() for consistency across controllers.
     */
    protected function render(string $view, array $data = []): void
    {
        $this->view($view, $data);
    }

    /**
     * Get GET parameter with optional default.
     */
    protected function get(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get POST parameter with optional default.
     */
    protected function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Require valid CSRF token.
     */
    protected function requireCsrf(): void
    {
        Csrf::check();
    }

    /**
     * Record activity in audit logs.
     */
    protected function logActivity(string $action, string $description): void
    {
        try {
            $userId = Auth::id() ?: null;
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'CLI/Web';
            $db->execute(
                "INSERT INTO audit_logs (user_id, action, module, details, ip_address, user_agent, created_at) VALUES (?, ?, 'System', ?, ?, ?, NOW())",
                [$userId, $action, $description, $ip, $ua]
            );
        } catch (\Throwable $e) {
            // Non-blocking log failure
        }
    }
}
