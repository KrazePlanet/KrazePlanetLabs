#!/usr/bin/env bash
# Lets the running mail server also send for another domain, next to pwnedbox.site:
#
#   cd /opt/mailserver && bash add-domain.sh kzsecurity.com
#
# Adds the mailbox noreply@<domain> (same password as noreply@pwnedbox.site, read from
# the lab stack's .env), a DKIM key and a HELO name of its own. pwnedbox.site keeps its
# settings. Safe to run again. Prints the DNS records to publish.
set -eu
cd "$(dirname "$0")"

D=${1:-}
echo "$D" | grep -qE '^[a-z0-9-]+(\.[a-z0-9-]+)+$' || { echo "usage: bash add-domain.sh <domain>"; exit 1; }
PW=$(grep -m1 '^LAB_SMTP_PASS=' /opt/krazeplanet/deploy/.env | cut -d= -f2-)
[ -n "$PW" ] || { echo "LAB_SMTP_PASS is missing in /opt/krazeplanet/deploy/.env"; exit 1; }

CONF=dms/config/rspamd/override.d/dkim_signing.conf
KEY=rsa-2048-mail-$D
KEYDIR=dms/config/rspamd/dkim

# 1. mailbox and aliases
grep -q "^noreply@$D|" dms/config/postfix-accounts.cf || docker exec mailserver setup email add "noreply@$D" "$PW"
for name in postmaster abuse; do
  grep -q "^$name@$D " dms/config/postfix-virtual.cf || docker exec mailserver setup alias add "$name@$D" "noreply@$D"
done

# 2. DKIM. The setup command never changes an existing dkim_signing.conf, so add the domain here.
[ -f "$KEYDIR/$KEY.private.txt" ] || docker exec mailserver setup config dkim selector mail domain "$D" > /dev/null
if ! grep -qF "$KEY.private.txt" "$CONF"; then
  cp -p "$CONF" "$CONF.before-$D" && mv "$CONF.before-$D" "dms/config/"
  sed -i "s|^domain {|domain {\n    $D {\n        path = \"/tmp/docker-mailserver/rspamd/dkim/$KEY.private.txt\";\n        selector = \"mail\";\n    }|" "$CONF"
fi
docker exec mailserver cp /tmp/docker-mailserver/rspamd/override.d/dkim_signing.conf /etc/rspamd/override.d/dkim_signing.conf
docker exec mailserver rspamadm configtest
# The mail server also restarts rspamd by itself when it notices the new files, and two
# restarts at once make one of them fail. So let that settle, then try until it runs.
sleep 8
for try in 1 2 3 4 5; do
  docker exec mailserver supervisorctl restart rspamd || true
  sleep 3
  docker exec mailserver supervisorctl status rspamd | grep -q RUNNING && break
done
docker exec mailserver supervisorctl status rspamd | grep RUNNING

# 3. HELO name mail.<domain>, now and at every start of the container
grep -qx "$D" dms/config/extra-domains.txt 2>/dev/null || echo "$D" >> dms/config/extra-domains.txt
docker exec mailserver bash /tmp/docker-mailserver/user-patches.sh
docker exec mailserver postfix reload

echo
echo "DNS records for $D (all DNS only):"
echo "  A    mail             5.189.147.156"
echo "  TXT  @                v=spf1 ip4:5.189.147.156 ~all"
echo "  TXT  _dmarc           v=DMARC1; p=none; adkim=r; aspf=r"
echo "  TXT  mail._domainkey  $(cat "$KEYDIR/$KEY.public.dns.txt")"
