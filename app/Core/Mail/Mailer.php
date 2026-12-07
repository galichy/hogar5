<?php
declare(strict_types=1);

namespace App\Core\Mail;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envío de email. MAIL_DRIVER=smtp (producción) | log (desarrollo: escribe en storage/logs/mail.log).
 * El From técnico es siempre el dominio verificado del SaaS; el nombre y el
 * Reply-To son los del mediador (marca blanca sin romper SPF/DKIM).
 */
final class Mailer
{
    public static function send(
        string $to,
        string $subject,
        string $html,
        ?string $fromName = null,
        ?string $replyTo = null,
    ): void {
        $fromName ??= (string) env('MAIL_FROM_NAME', 'App');
        $text = trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>|</p>#i', "\n", $html) ?? ''), ENT_QUOTES));

        if (env('MAIL_DRIVER', 'smtp') === 'log') {
            $entry = sprintf(
                "==== %s ====\nTo: %s\nFrom: %s\nReply-To: %s\nSubject: %s\n\n%s\n\n",
                date('c'), $to, $fromName, $replyTo ?? '-', $subject, $text
            );
            file_put_contents(storage_path('logs/mail.log'), $entry, FILE_APPEND | LOCK_EX);
            return;
        }

        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host       = (string) env('MAIL_HOST');
        $m->Port       = (int) env('MAIL_PORT', 465);
        $m->SMTPAuth   = true;
        $m->Username   = (string) env('MAIL_USERNAME');
        $m->Password   = (string) env('MAIL_PASSWORD');
        $m->SMTPSecure = env('MAIL_ENCRYPTION', 'ssl') === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $m->CharSet    = 'UTF-8';
        $m->Timeout    = 20;
        $m->setFrom((string) env('MAIL_FROM_ADDRESS'), $fromName);
        if ($replyTo) {
            $m->addReplyTo($replyTo, $fromName);
        }
        $m->addAddress($to);
        $m->Subject = $subject;
        $m->isHTML(true);
        $m->Body    = $html;
        $m->AltBody = $text;
        $m->send();
    }
}
