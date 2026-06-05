<?php
/**
 * Envio de e-mail com QR Code do ticket usando PHPMailer (empacotado em lib/).
 * As credenciais SMTP são configuráveis pelo admin (tela de Configurações).
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

require_once APP_ROOT . '/lib/PHPMailer/src/Exception.php';
require_once APP_ROOT . '/lib/PHPMailer/src/PHPMailer.php';
require_once APP_ROOT . '/lib/PHPMailer/src/SMTP.php';

/**
 * Envia o comprovante/QR Code do ticket por e-mail.
 *
 * @throws RuntimeException quando o envio está desabilitado ou faltam dados.
 * @throws MailException    em erros de SMTP.
 */
function send_ticket_email(array $ticket, string $toEmail): void
{
    if (setting('mail_enabled', '0') !== '1') {
        throw new RuntimeException('Envio de e-mail desativado. Configure o SMTP em Configurações.');
    }
    $toEmail = trim($toEmail);
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail do destinatário inválido.');
    }

    $mail = new PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host       = (string) setting('smtp_host', '');
    $mail->Port       = (int) setting('smtp_port', 587);
    $secure           = (string) setting('smtp_secure', 'tls');
    if ($secure === 'ssl') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($secure === 'tls') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    } else {
        $mail->SMTPSecure = false;
        $mail->SMTPAutoTLS = false;
    }
    $user = (string) setting('smtp_user', '');
    $pass = (string) setting('smtp_pass', '');
    if ($user !== '') {
        $mail->SMTPAuth = true;
        $mail->Username = $user;
        $mail->Password = $pass;
    }

    $fromEmail = setting('smtp_from_email', $user ?: 'no-reply@localhost');
    $fromName  = setting('smtp_from_name', setting('company_name', 'Estacionamento'));
    $mail->setFrom($fromEmail, $fromName);
    $mail->addAddress($toEmail);

    // QR Code embutido (cid)
    $publicUrl = ticket_public_url($ticket['code']);
    $qrPng = qr_png_data($publicUrl, 6, 2);
    $mail->addStringEmbeddedImage($qrPng, 'qrticket', 'qrcode.png', 'base64', 'image/png');

    $company = e(setting('company_name', 'Estacionamento'));
    $mail->isHTML(true);
    $mail->Subject = "Ticket de estacionamento {$ticket['code']} - {$company}";

    $statusTxt = e(status_label($ticket['status']));
    $entry = e(dt($ticket['entry_at']));
    $exit  = $ticket['exit_at'] ? e(dt($ticket['exit_at'])) : '—';
    $amount = $ticket['amount'] !== null ? e(money($ticket['amount'])) : '—';
    $plate = e($ticket['plate']);

    $mail->Body = "
        <div style='font-family:Arial,sans-serif;max-width:520px;margin:auto'>
            <h2 style='color:#0d6efd'>{$company}</h2>
            <p>Olá! Segue o seu ticket de estacionamento.</p>
            <table style='width:100%;border-collapse:collapse'>
                <tr><td style='padding:6px;color:#666'>Código</td><td style='padding:6px'><b>{$ticket['code']}</b></td></tr>
                <tr><td style='padding:6px;color:#666'>Placa</td><td style='padding:6px'>{$plate}</td></tr>
                <tr><td style='padding:6px;color:#666'>Entrada</td><td style='padding:6px'>{$entry}</td></tr>
                <tr><td style='padding:6px;color:#666'>Saída</td><td style='padding:6px'>{$exit}</td></tr>
                <tr><td style='padding:6px;color:#666'>Valor</td><td style='padding:6px'><b>{$amount}</b></td></tr>
                <tr><td style='padding:6px;color:#666'>Status</td><td style='padding:6px'>{$statusTxt}</td></tr>
            </table>
            <p style='text-align:center;margin-top:18px'>
                <img src='cid:qrticket' alt='QR Code' style='width:180px;height:180px'><br>
                <small>Apresente este QR Code ou consulte em:<br>{$publicUrl}</small>
            </p>
        </div>";
    $mail->AltBody = "Ticket {$ticket['code']} - Placa {$ticket['plate']} - Consulte: {$publicUrl}";

    $mail->send();
}
