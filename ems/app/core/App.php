<?php
class App
{
    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = base_url();
        if ($base !== '' && stripos($uri, $base) === 0) $uri = substr($uri, strlen($base));
        $uri = '/' . trim(rawurldecode($uri), '/');
        if ($uri === '/index.php') $uri = '/';

        Auth::enforceSession();
        try { Event::syncCompleted(); } catch (Throwable $e) { /* DB may not be installed yet */ }

        $routes = require APP_PATH . '/config/routes.php';
        foreach ($routes as [$m, $pattern, $handler, $access]) {
            if ($m !== $method) continue;
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(\d+)', $pattern) . '$#';
            if (!preg_match($regex, $uri, $mt)) continue;
            array_shift($mt);
            $this->dispatch($handler, $access, $mt, $method);
            return;
        }
        $this->error(404);
    }

    private function dispatch(string $handler, $access, array $params, string $method): void
    {
        // --- access control ---
        if ($access !== null) {
            if (!Auth::check()) {
                flash('warning', 'Please log in to continue.');
                $_SESSION['_intended'] = $_SERVER['REQUEST_URI'];
                redirect('login');
            }
            if (is_array($access) && !in_array(Auth::role(), $access, true)) {
                Audit::log('access.denied', null, null, $_SERVER['REQUEST_URI']);
                $this->error(403);
                return;
            }
        }
        // --- CSRF on every state-changing request ---
        if ($method === 'POST') {
            $tok = $_POST['_csrf'] ?? '';
            if (!hash_equals($_SESSION['_csrf'] ?? '', $tok)) {
                flash('error', 'Security token expired. Please try again.');
                $this->error(419, 'Your form expired. Go back, refresh the page and try again.');
                return;   // never fall through to the controller
            }
        }
        [$class, $action] = explode('@', $handler);
        // expose flashed form state for this request only
        $_SESSION['_old_now'] = $_SESSION['_old'] ?? [];
        $_SESSION['_errors_now'] = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_old'], $_SESSION['_errors']);

        $c = new $class();
        $c->$action(...array_map('intval', $params));
    }

    private function error(int $code, string $msg = ''): void
    {
        http_response_code($code);
        $message = $msg ?: match ($code) {
            403 => 'You do not have permission to access this page.',
            404 => 'The page you requested could not be found.',
            default => 'Something went wrong.'};
        $view = APP_PATH . '/views/errors/error.php';
        ob_start();
        require $view;
        $content = ob_get_clean();
        require APP_PATH . '/views/layouts/main.php';
    }
}
