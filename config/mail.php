<?php
// config/mail.php - Centralized SMTP Mailer Configuration
// Credentials come from environment variables (Docker .env in production).
// For local XAMPP, put putenv() calls in config/mail.local.php (gitignored).
//
// Mail is delivered by the self-hosted server at mail.pwnedbox.site
// (docker-mailserver on the Contabo VPS). See ../mailserver/README.md for the
// full server setup, DNS records, and the egress-routing gotcha.

if (file_exists(__DIR__ . '/mail.local.php')) {
    include_once __DIR__ . '/mail.local.php';
}

if (!function_exists('configureKrazeMailer')) {
    function configureKrazeMailer($mail, $fromEmail = null, $fromName = 'KrazePlanet') {
        $smtp_host     = getenv('SMTP_HOST')     ?: 'mail.pwnedbox.site';
        $smtp_port     = intval(getenv('SMTP_PORT') ?: 465);
        $smtp_user     = getenv('SMTP_USER')     ?: 'noreply@pwnedbox.site';
        $smtp_pass     = getenv('SMTP_PASS')     ?: '';
        $smtp_secure   = getenv('SMTP_SECURE')   ?: 'ssl';
        $smtp_autotls  = getenv('SMTP_AUTOTLS')  !== 'true';
        $smtp_timeout  = intval(getenv('SMTP_TIMEOUT') ?: 10);
        $mail_from     = $fromEmail ?: (getenv('MAIL_FROM') ?: 'noreply@pwnedbox.site');

        // The previous mail provider (kzlabs.store) is decommissioned. Any env
        // still pointing at it is transparently remapped to the self-hosted
        // pwnedbox.site mail server so existing deployments keep working.
        if ($smtp_host === 'mail.kzlabs.store' || $smtp_host === '') {
            $smtp_host = 'mail.pwnedbox.site';
        }
        if ($smtp_user === 'noreply@kzlabs.store') {
            $smtp_user = 'noreply@pwnedbox.site';
        }
        if (substr(strrchr($mail_from, '@'), 1) === 'kzlabs.store') {
            $mail_from = 'noreply@pwnedbox.site';
        }

        $mail->isSMTP();
        $mail->Host        = $smtp_host;
        $mail->Port        = $smtp_port;
        $mail->SMTPAuth    = (!empty($smtp_user) && !empty($smtp_pass));
        $mail->Username    = $smtp_user;
        $mail->Password    = $smtp_pass;
        $mail->SMTPSecure  = $smtp_secure;
        $mail->SMTPAutoTLS = $smtp_autotls;
        $mail->Timeout     = $smtp_timeout;

        // The self-hosted relay presents a self-signed certificate on the
        // trusted internal docker network. Don't fail peer verification for it.
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ];

        // Use the sending domain as the SMTP HELO/EHLO name and Message-ID host.
        // The machine hostname ("KrazePlanet") is not an FQDN, which makes strict
        // receivers spam/drop the mail; a domain-aligned FQDN fixes both signals.
        $from_domain = substr(strrchr($mail_from, '@'), 1) ?: 'pwnedbox.site';
        $mail->Hostname = $from_domain;
        $mail->MessageID = sprintf('<%s@%s>', bin2hex(random_bytes(16)), $from_domain);

        $mail->setFrom($mail_from, $fromName);
        return $mail;
    }
}
