<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Sends email through the configured driver and records every message in email_log.
 *   driver 'log'  → writes storage/logs/mail/<timestamp>_<slug>.html (local development)
 *   driver 'smtp' → sends with PHPMailer (Mailpit locally, cPanel mailbox in production)
 */
final class Mailer
{
    /** @return array{status: string, error: ?string} */
    public static function send(string $to, string $subject, string $html, ?int $taskId = null): array
    {
        $driver = config('mail.driver', 'log') === 'smtp' ? 'smtp' : 'log';
        $status = 'sent';
        $error = null;

        try {
            $driver === 'smtp' ? self::viaSmtp($to, $subject, $html) : self::viaLog($to, $subject, $html);
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = $e->getMessage();
        }

        DB::insert('email_log', [
            'task_id'  => $taskId,
            'to_email' => $to,
            'subject'  => mb_substr($subject, 0, 190),
            'body'     => $html,
            'driver'   => $driver,
            'status'   => $status,
            'error'    => $error,
        ]);

        return ['status' => $status, 'error' => $error];
    }

    private static function viaLog(string $to, string $subject, string $html): void
    {
        $dir = APP_ROOT . '/storage/logs/mail';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException("Cannot create $dir");
        }
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($to)), '-');
        $file = $dir . '/' . date('Y-m-d_His') . '_' . $slug . '_' . bin2hex(random_bytes(2)) . '.html';
        $header = "<!--\nTo: $to\nSubject: $subject\nDate: " . date('r') . "\nDriver: log (not actually sent)\n-->\n";
        if (file_put_contents($file, $header . $html) === false) {
            throw new \RuntimeException("Cannot write $file");
        }
    }

    private static function viaSmtp(string $to, string $subject, string $html): void
    {
        $c = config('mail.smtp', []);
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $c['host'] ?? '127.0.0.1';
        $mail->Port = (int) ($c['port'] ?? 1025);
        $mail->SMTPAuth = !empty($c['username']);
        $mail->Username = $c['username'] ?? '';
        $mail->Password = $c['password'] ?? '';
        $mail->SMTPSecure = match ($c['encryption'] ?? '') {
            'ssl'   => PHPMailer::ENCRYPTION_SMTPS,
            'tls'   => PHPMailer::ENCRYPTION_STARTTLS,
            default => '',
        };
        if (($c['encryption'] ?? '') === '') {
            $mail->SMTPAutoTLS = false;
        }
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(config('mail.from_address', 'crm@example.test'), config('mail.from_name', 'CRM'));
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = self::embedInlineImages($mail, $html);
        $mail->AltBody = trim(html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/tr|\/h\d)>/i', "\n", $html))));
        try {
            $mail->send();
        } catch (MailException $e) {
            throw new \RuntimeException($mail->ErrorInfo ?: $e->getMessage());
        }
    }

    /**
     * Gmail and Outlook block data: URIs, so swap each inline image for a CID
     * attachment. The logo then shows without the reader having to "load images".
     */
    private static function embedInlineImages(PHPMailer $mail, string $html): string
    {
        $n = 0;
        return preg_replace_callback(
            '#src="data:(image/(?:png|jpeg|webp));base64,([A-Za-z0-9+/=]+)"#',
            function (array $m) use ($mail, &$n): string {
                $cid = 'inline-' . (++$n) . '@crm';
                $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'][$m[1]];
                $mail->addStringEmbeddedImage((string) base64_decode($m[2]), $cid, "logo.$ext", PHPMailer::ENCODING_BASE64, $m[1]);
                return 'src="cid:' . $cid . '"';
            },
            $html
        ) ?? $html;
    }
}
