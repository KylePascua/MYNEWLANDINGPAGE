<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../PHPMailers/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailers/src/SMTP.php';
require_once __DIR__ . '/../PHPMailers/src/Exception.php';

function cso_send_mail($toEmail, $toName, $subject, $bodyHtml, $bodyText = '')
{
    $config    = include __DIR__ . '/mail.php';
    $fromEmail = $config['from_email'] ?? 'no-reply@example.com';
    $fromName  = $config['from_name']  ?? 'SK Garit Norte';

    if ($bodyText === '') {
        $bodyText = strip_tags(str_replace('<br>', "\n", $bodyHtml));
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host        = $config['smtp']['host']   ?? 'smtp.gmail.com';
        $mail->SMTPAuth    = true;
        $mail->Username    = $config['smtp']['user']   ?? '';
        $mail->Password    = $config['smtp']['pass']   ?? '';
        $mail->SMTPSecure  = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port        = $config['smtp']['port']   ?? 587;
        $mail->CharSet     = 'UTF-8';
        $mail->SMTPAutoTLS = true;

        /* ── Disable SSL verification for localhost ── */
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ];

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName ?: $toEmail);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHtml;
        $mail->AltBody = $bodyText;

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        $_SESSION['mail_debug'] = $mail->ErrorInfo;
        return false;
    }
}