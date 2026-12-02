<?php
/** XAMPP has no mail server by default, so messages are written to storage/mail.log (and sent via mail() if enabled in config). */
class Mailer
{
    public static function send(string $to, string $subject, string $body): void
    {
        $dir = ROOT_PATH . '/storage';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir . '/mail.log', '[' . date('c') . "] TO: $to\nSUBJECT: $subject\n$body\n" . str_repeat('-', 60) . "\n", FILE_APPEND | LOCK_EX);
        if (config('mail.enabled')) @mail($to, $subject, $body, 'From: ' . config('mail.from'));
    }
}
