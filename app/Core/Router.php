<?php
/**
 * System design and analysis: Saeed Abdulqader Al-Sabry (سعيد عبدالقادر الصبري).
 */
namespace App\Core;

/**
 * Simple URL Router for the HMS application.
 * Parses the URL and dispatches to the appropriate controller/action.
 */
class Router
{
    /** @var array Registered routes grouped by HTTP method */
    private array $routes = [];

    /** @var array Named route parameters */
    private array $params = [];

    /**
     * Register a GET route.
     */
    public function get(string $path, string $controller, string $action): self
    {
        return $this->addRoute('GET', $path, $controller, $action);
    }

    /**
     * Register a POST route.
     */
    public function post(string $path, string $controller, string $action): self
    {
        return $this->addRoute('POST', $path, $controller, $action);
    }

    /**
     * Add a route to the routing table.
     */
    private function addRoute(string $method, string $path, string $controller, string $action): self
    {
        $pattern = $this->convertPathToRegex($path);
        $this->routes[$method][] = [
            'pattern'    => $pattern,
            'controller' => $controller,
            'action'     => $action,
            'path'       => $path,
        ];
        return $this;
    }

    /**
     * Convert a route path like /patients/{id} to a regex pattern.
     */
    private function convertPathToRegex(string $path): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * Dispatch the current request to the matching controller/action.
     */
    public function dispatch(string $url, string $method = 'GET'): void
    {
        $url = $this->sanitizeUrl($url);
        $method = strtoupper($method);

        if (!isset($this->routes[$method])) {
            $this->sendError(404, 'Page Not Found');
            return;
        }

        foreach ($this->routes[$method] as $route) {
            if (preg_match($route['pattern'], $url, $matches)) {
                $this->params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $controllerName = 'App\\Controllers\\' . $route['controller'];
                $action = $route['action'];

                if (!class_exists($controllerName)) {
                    $this->sendError(500, "Controller not found: {$route['controller']}");
                    return;
                }

                $controller = new $controllerName();

                if (!method_exists($controller, $action)) {
                    $this->sendError(500, "Action not found: {$action}");
                    return;
                }

                call_user_func_array([$controller, $action], $this->params);
                return;
            }
        }

        $this->sendError(404, 'Page Not Found');
    }

    /**
     * Clean and sanitize the URL.
     */
    private function sanitizeUrl(string $url): string
    {
        $url = filter_var(trim($url, '/'), FILTER_SANITIZE_URL);
        $url = strtok($url, '?'); // remove query string
        return '/' . ($url ?: '');
    }

    /**
     * Get the current route parameters.
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * Send an error response.
     */
    private function sendError(int $code, string $message): void
    {
        http_response_code($code);
        if (file_exists(__DIR__ . '/../../views/errors/' . $code . '.php')) {
            $errorMessage = $message;
            require __DIR__ . '/../../views/errors/' . $code . '.php';
        } else {
            echo "<h1>Error {$code}</h1><p>{$message}</p>";
        }
    }
}
