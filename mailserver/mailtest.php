<?php
// Standalone deliverability test. Copy into the labs container and run:
//   docker cp mailtest.php krazeplanet-labs-1:/tmp/mailtest.php
//   docker exec krazeplanet-labs-1 php /tmp/mailtest.php you@example.com
// Then check the result:
//   docker exec mailserver grep 'status=sent' /var/log/mail/mail.log | tail -1
//
// Uses the labs' own PHPMailer + the shared config/mail.php, so it exercises the
// exact same code path as the real OTP / verification mail.
$base = '/opt/lampp/htdocs';                 // labs container docroot
require $base.'/subdomains/PHPMailer/Exception.php';
require $base.'/subdomains/PHPMailer/PHPMailer.php';
require $base.'/subdomains/PHPMailer/SMTP.php';
require $base.'/config/mail.php';
use PHPMailer\PHPMailer\PHPMailer;

$to = $argv[1] ?? '';
if ($to === '') { fwrite(STDERR, "usage: mailtest.php <to>\n"); exit(2); }

$mail = new PHPMailer(true);
$mail->SMTPDebug = 0;                          // keep AUTH creds out of output
configureKrazeMailer($mail, 'noreply@pwnedbox.site', 'PwnedBox Labs');
echo "HOST=".$mail->Host." PORT=".$mail->Port." USER=".$mail->Username." SECURE=".$mail->SMTPSecure."\n";
$mail->addAddress($to);
$mail->Subject = 'pwnedbox.site mail test '.date('H:i:s');
$mail->isHTML(false);
$mail->Body = "If you received this, the self-hosted pwnedbox.site SMTP server works end to end.";
try {
    $mail->send();
    echo "SENT_OK\n";
} catch (Throwable $e) {
    echo "SEND_FAIL: ".$e->getMessage()."\n";
}
