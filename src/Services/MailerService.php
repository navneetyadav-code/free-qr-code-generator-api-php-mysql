<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

final class MailerService
{
    public function send(string $toEmail, string $toName, string $subject, string $html): bool
    {
        if (!config('app.mail.enabled')) {
            return false;
        }

        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = (string) config('app.mail.host');
            $mailer->Port = (int) config('app.mail.port');
            $mailer->SMTPAuth = true;
            $mailer->Username = (string) config('app.mail.username');
            $mailer->Password = (string) config('app.mail.password');
            $mailer->SMTPSecure = (string) config('app.mail.encryption');
            $mailer->setFrom((string) config('app.mail.from_address'), (string) config('app.mail.from_name'));
            $mailer->addAddress($toEmail, $toName);
            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body = $html;
            $mailer->send();

            return true;
        } catch (Exception $exception) {
            Logger::error('Mail send failed', ['message' => $exception->getMessage()]);

            return false;
        }
    }
}
