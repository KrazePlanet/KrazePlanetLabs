#!/usr/bin/env bash
# One-time provisioning for the pwnedbox.site mail server.
# Run on the VPS from /opt/mailserver after `docker compose up -d`.
#
#   MAIL_PW='<existing SMTP password>' bash setup.sh
#
# MAIL_PW must match LAB_SMTP_PASS / SMTP_PASS in /opt/krazeplanet/deploy/.env
# so the labs/platform keep authenticating. The password is never written to a
# tracked file. If MAIL_PW is unset, it is read from that .env.
set -e
cd "$(dirname "$0")"

if [ -z "$MAIL_PW" ]; then
  MAIL_PW=$(grep -m1 '^LAB_SMTP_PASS=' /opt/krazeplanet/deploy/.env 2>/dev/null | cut -d= -f2-)
fi
if [ -z "$MAIL_PW" ]; then
  echo "ERROR: set MAIL_PW (the SMTP mailbox password)"; exit 1
fi

# 1. self-signed TLS cert (SSL_TYPE=manual expects these to exist)
SSLDIR=dms/config/ssl
mkdir -p "$SSLDIR"
if [ ! -f "$SSLDIR/cert.pem" ]; then
  echo "--- generating self-signed cert ---"
  openssl req -x509 -newkey rsa:2048 -nodes -days 3650 \
    -keyout "$SSLDIR/key.pem" -out "$SSLDIR/cert.pem" \
    -subj "/CN=mail.pwnedbox.site" \
    -addext "subjectAltName=DNS:mail.pwnedbox.site,DNS:mailserver,DNS:mail.tempmail.cfd"
  chmod 600 "$SSLDIR/key.pem"
fi

# 2. mailboxes
echo "--- creating mailboxes ---"
docker exec mailserver setup email add noreply@pwnedbox.site "$MAIL_PW" || true
docker exec mailserver setup email add mail@pwnedbox.site    "$MAIL_PW" || true

# 3. internal aliases (silence postmaster/root bounce noise)
docker exec mailserver setup alias add postmaster@pwnedbox.site noreply@pwnedbox.site || true
docker exec mailserver setup alias add abuse@pwnedbox.site      noreply@pwnedbox.site || true

# 4. DKIM (selector "mail")
echo "--- generating DKIM key ---"
docker exec mailserver setup config dkim selector mail domain pwnedbox.site || true

echo
echo "================ PUBLISH THIS DKIM TXT RECORD ================"
echo "Name: mail._domainkey.pwnedbox.site"
docker exec mailserver cat /tmp/docker-mailserver/rspamd/dkim/rsa-2048-mail-pwnedbox.site.public.dns.txt 2>/dev/null \
  || echo "(key file not found; run: docker exec mailserver setup config dkim selector mail domain pwnedbox.site)"
echo "============================================================="
echo
echo "Now restart to load the cert:  docker compose up -d"
