<?php
abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = APP_PATH . '/views/' . $view . '.php';
        ob_start();
        require $viewFile;
        $content = ob_get_clean();
        require APP_PATH . '/views/layouts/' . $layout . '.php';
    }

    protected function post(string $k, $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
    protected function input(string $k, $d = ''): string { return trim((string)($_GET[$k] ?? $d)); }

    protected function abort(int $code, string $msg = ''): never
    {
        http_response_code($code);
        $this->view('errors/error', ['code' => $code, 'message' => $msg ?: match ($code) {
            403 => 'You do not have permission to access this page.',
            404 => 'The page you requested could not be found.',
            default => 'Something went wrong.'}]);
        exit;
    }

    protected function back(string $fallback = ''): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = parse_url($ref, PHP_URL_HOST);
        if ($ref && $host === ($_SERVER['HTTP_HOST'] ? explode(':', $_SERVER['HTTP_HOST'])[0] : '')) redirect($ref);
        redirect($fallback);
    }

    protected function failWith(array $data, array $errors, string $to): never
    {
        with_old($data, $errors);
        redirect($to);
    }

    protected function csv(string $filename, array $header, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");                       // BOM so Excel reads UTF-8
        fputcsv($out, $header);
        foreach ($rows as $r) fputcsv($out, array_map(fn($c) => preg_match('/^[=+\-@]/', (string)$c) ? "'" . $c : $c, $r));
        fclose($out);
        exit;
    }
}
