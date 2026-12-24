<?php
// config/mail.php - Centralized SMTP Mailer Configuration
// Credentials come from environment variables (Docker .env in production).
// For local XAMPP, put putenv() calls in config/mail.local.php (gitignored).
//
// One self-hosted mail server (docker-mailserver, see ../mailserver/README.md) sends
// for both lab domains. A lab opened on kzsecurity.com sends as noreply@kzsecurity.com
// and one opened on pwnedbox.site as noreply@pwnedbox.site, so if one of the domains
// ever expires, the other keeps working completely.

if (file_exists(__DIR__ . '/mail.local.php')) {
    include_once __DIR__ . '/mail.local.php';
}

if (!function_exists('krazeMailDomain')) {
    // The domain the student is using: "shop.kzsecurity.com" -> "kzsecurity.com".
    // Only the domains listed here count, whatever the Host header says.
    function krazeMailDomain() {
        $domains = ['pwnedbox.site', 'kzsecurity.com'];
        $host = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
        foreach ($domains as $domain) {
            if ($host === $domain || substr($host, -strlen($domain) - 1) === '.' . $domain) return $domain;
        }
        return $domains[0];
    }
}

if (!function_exists('configureKrazeMailer')) {
    // $fromEmail is what the lab asks for. The self-hosted server can only sign mail from
    // its own domains, so there the sender is always noreply@<the student's domain>.
    function configureKrazeMailer($mail, $fromEmail = null, $fromName = 'KrazePlanet') {
        $smtp_host     = getenv('SMTP_HOST')     ?: '';
        $smtp_port     = intval(getenv('SMTP_PORT') ?: 465);
        $smtp_user     = getenv('SMTP_USER')     ?: '';
        $smtp_pass     = getenv('SMTP_PASS')     ?: '';
        $smtp_secure   = getenv('SMTP_SECURE')   ?: 'ssl';
        $smtp_autotls  = getenv('SMTP_AUTOTLS')  !== 'true';
        $smtp_timeout  = intval(getenv('SMTP_TIMEOUT') ?: 10);
        $mail_from     = $fromEmail ?: (getenv('MAIL_FROM') ?: $smtp_user);

        // Any other SMTP_HOST is a different provider with its own login and sender.
        // "mailserver" is the server's name inside Docker. Do not use mail.<domain> here:
        // its public address answers on the same ports with the Collaborator.
        if (in_array($smtp_host, ['', 'mailserver', 'mail.pwnedbox.site', 'mail.kzsecurity.com', 'mail.kzlabs.store'], true)) {
            $smtp_host = 'mailserver';
            $smtp_user = $mail_from = 'noreply@' . krazeMailDomain();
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
