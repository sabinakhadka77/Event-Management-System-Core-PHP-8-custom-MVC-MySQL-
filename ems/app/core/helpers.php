<?php
function config(string $key = null, $default = null)
{
    static $cfg = null;
    $cfg ??= require APP_PATH . '/config/config.php';
    if ($key === null) return $cfg;
    $v = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) return $default;
        $v = $v[$part];
    }
    return $v;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');                 // e.g. /ems/public
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    // Reached through the root .htaccess rewrite -> URL does not contain /public
    if ($dir !== '' && stripos($uri, $dir) !== 0) $dir = rtrim(dirname($dir), '/');
    return $base = $dir;
}

function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }
function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }
function upload_url(?string $file): string { return url('uploads/' . $file); }

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function flash(string $type, string $msg): void { $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg]; }
function get_flash(): array { $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f; }

function with_old(array $data, array $errors = []): void { $_SESSION['_old'] = $data; $_SESSION['_errors'] = $errors; }
function old(string $key, $default = '')
{
    return $_SESSION['_old_now'][$key] ?? $default;
}
function error_for(string $key): string
{
    $m = $_SESSION['_errors_now'][$key] ?? null;
    return $m ? '<span class="field-error">' . e($m) . '</span>' : '';
}

function csrf_token(): string
{
    return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }

function fmt_dt(?string $dt, string $f = 'D, d M Y · h:i A'): string { return $dt ? date($f, strtotime($dt)) : '—'; }
function fmt_d(?string $dt): string { return $dt ? date('d M Y', strtotime($dt)) : '—'; }
function dt_local(?string $dt): string { return $dt ? date('Y-m-d\TH:i', strtotime($dt)) : ''; }

function badge(string $text, string $kind = 'gray'): string
{
    return '<span class="badge badge-' . e($kind) . '">' . e(ucfirst($text)) . '</span>';
}
function status_badge(string $s): string
{
    $map = ['published' => 'green', 'draft' => 'gray', 'scheduled' => 'blue', 'ongoing' => 'orange',
            'completed' => 'purple', 'cancelled' => 'red', 'registered' => 'green', 'present' => 'green',
            'absent' => 'red', 'pending' => 'gray', 'active' => 'green', 'inactive' => 'red',
            'admin' => 'purple', 'organizer' => 'blue', 'participant' => 'gray', 'full' => 'red', 'open' => 'green'];
    return badge($s, $map[$s] ?? 'gray');
}

function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

function paginate_links(int $page, int $pages, array $query = []): string
{
    if ($pages <= 1) return '';
    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $q = http_build_query(array_merge($query, ['page' => $i]));
        $html .= '<a class="' . ($i === $page ? 'active' : '') . '" href="?' . e($q) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

function capacity_bar(int $registered, int $capacity): string
{
    $pct = $capacity > 0 ? min(100, (int)round($registered / $capacity * 100)) : 0;
    $cls = $pct >= 100 ? 'full' : ($pct >= 80 ? 'warn' : '');
    return '<div class="cap"><div class="cap-bar"><span class="' . $cls . '" style="width:' . $pct . '%"></span></div><small>'
        . $registered . ' / ' . $capacity . ' seats (' . $pct . '%)</small></div>';
}
function selected($a, $b): string { return (string)$a === (string)$b ? ' selected' : ''; }
function checked($c): string { return $c ? ' checked' : ''; }
