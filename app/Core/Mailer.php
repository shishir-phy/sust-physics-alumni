<?php
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    /** Send a simple HTML email built from a template in Views/emails. */
    public static function send(string $to, string $subject, string $template, array $data = []): bool
    {
        $body = View::capture('emails/' . $template, $data + ['subject' => $subject]);
        $html = View::capture('emails/layout', ['body' => $body, 'subject' => $subject]);

        $fromName = (string) config('mail.from_name');
        $from = (string) config('mail.from');
        $subjectEnc = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <$from>",
            "Reply-To: $from",
        ];

        if (config('mail.driver') === 'log') {
            $entry = sprintf("[%s] To: %s\nSubject: %s\n%s\n\n", now(), $to, $subject, strip_tags($body));
            file_put_contents(BASE_PATH . '/storage/logs/mail.log', $entry, FILE_APPEND);
            return true;
        }

        $ok = @mail($to, $subjectEnc, $html, implode("\r\n", $headers), '-f' . $from);
        if (!$ok) {
            error_log("Mail to $to failed: $subject");
        }
        return $ok;
    }

    public static function toAdmins(string $subject, string $template, array $data = []): void
    {
        $to = (string) config('mail.admin_to');
        if ($to !== '') {
            self::send($to, $subject, $template, $data);
        }
    }
}
