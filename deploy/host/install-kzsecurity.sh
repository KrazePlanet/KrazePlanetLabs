#!/bin/sh
# Adds kzsecurity.com to the shared Caddy (tempmail-caddy-1). Run on the server:
#   sh /opt/krazeplanet/deploy/host/install-kzsecurity.sh [--cloudflare-only]
#
# --cloudflare-only  refuses visitors who do not come through Cloudflare. Use it once
#                    the DNS records are proxied. (mail.kzsecurity.com stays direct.)
#
# Certificate: the Cloudflare Origin Certificate if kz-origin/origin.pem exists next to
# the site files (its key and request are created here), otherwise the one from the
# Collaborator. The other sites are safe: if Caddy refuses the file, everything is put
# back the way it was.
set -eu

CADDY=tempmail-caddy-1
SITES=/var/lib/docker/volumes/tempmail_caddy_data/_data/krazeplanet # /data/krazeplanet in the container
SITE=$SITES/kzsecurity.caddy
ORIGIN=$SITES/kz-origin
SOURCE=$(dirname "$(readlink -f "$0")")/kzsecurity.caddy

in_caddy() { docker exec "$CADDY" caddy "$@" --adapter caddyfile > "$log" 2>&1; }

umask 077
work=$(mktemp -d)
log=$work/caddy.log
trap 'rm -rf "$work"' EXIT

# The private key never leaves this server: Cloudflare signs the request (origin.csr).
mkdir -p "$ORIGIN/web"
if [ ! -f "$ORIGIN/origin.key" ]; then
  openssl req -new -newkey rsa:2048 -nodes -keyout "$ORIGIN/origin.key" -out "$ORIGIN/origin.csr" \
    -subj "/CN=kzsecurity.com" -addext "subjectAltName=DNS:kzsecurity.com,DNS:*.kzsecurity.com" 2> /dev/null
fi

origin=''
if [ -f "$ORIGIN/origin.pem" ]; then
  if [ "$(openssl x509 -in "$ORIGIN/origin.pem" -noout -pubkey)" != "$(openssl pkey -in "$ORIGIN/origin.key" -pubout)" ]; then
    echo "origin.pem does not belong to origin.key. Nothing was changed."; exit 1
  fi
  { cat "$ORIGIN/origin.pem"; echo; cat "$ORIGIN/origin.key"; } > "$ORIGIN/web/origin.pem"
  url=http://127.0.0.1:8099/origin.pem
  # Only programs inside the Caddy container can reach this address.
  origin='http://127.0.0.1:8099 {\n\tbind 127.0.0.1\n\troot * /data/krazeplanet/kz-origin/web\n\tfile_server\n}\n'
  echo "Certificate: Cloudflare Origin Certificate"
else
  token=$(sed -n 's/^CERT_TOKEN=//p' /opt/burpcollab/.env | tail -n 1 | tr -d '\r')
  [ -n "$token" ] || { echo "CERT_TOKEN is missing in /opt/burpcollab/.env"; exit 1; }
  url=http://burpcollab:8081/$token
  docker exec "$CADDY" wget -qO- "$url?server_name=lab.kzsecurity.com" 2>/dev/null \
    | openssl x509 -noout -issuer -ext subjectAltName > "$work/cert" 2>/dev/null || true
  if ! grep -q "Let's Encrypt" "$work/cert" || ! grep -q 'DNS:\*\.kzsecurity\.com' "$work/cert"; then
    echo "The Collaborator has no certificate for *.kzsecurity.com yet. Nothing was changed."
    echo "See: docker logs burpcollab-collaborator-1"
    exit 1
  fi
  echo "Certificate: Let's Encrypt, from the Collaborator"
fi
chown -R 1000:1000 "$ORIGIN"

only=''
if [ "${1:-}" = --cloudflare-only ]; then
  only='@bypass {\n\t\tnot host mail.kzsecurity.com\n\t\tnot remote_ip '$(sed -n 's/^\t@direct not remote_ip //p' "$SOURCE" | tr -d '\r')'\n\t}\n\thandle @bypass {\n\t\tabort\n\t}\n'
fi

# Without its own login client, signing in on kzsecurity.com would fail. Until it is set in
# deploy/.env, the main page says that it is being set up; the labs work either way.
main=''
if ! grep -q '^ALT_SSO_CLIENT_SECRET=.' /opt/krazeplanet/deploy/.env; then
  main='@main host kzsecurity.com\n\thandle @main {\n\t\trespond "KrazePlanet Labs on kzsecurity.com is being set up. Please come back soon." 503\n\t}\n'
  echo "No ALT_SSO_CLIENT_SECRET yet: kzsecurity.com shows a short message. Run this again after setting it."
fi
sed -e "s|CERT_URL\$|$url|" -e "s|^#ORIGIN_CERT\$|$origin|" -e "s|#CLOUDFLARE_ONLY\$|$only|" -e "s|#MAIN_SITE\$|$main|" "$SOURCE" > "$work/new"
[ ! -f "$SITE" ] || cp -p "$SITE" "$work/before"
cp "$work/new" "$SITE"
chown 1000:1000 "$SITE"
if ! in_caddy validate --config /etc/caddy/Caddyfile || ! in_caddy reload --config /etc/caddy/Caddyfile; then
  tail -n 5 "$log"
  if [ -f "$work/before" ]; then cp -p "$work/before" "$SITE"; else rm -f "$SITE"; fi
  echo "Caddy did not accept it. The old configuration is still running."
  exit 1
fi
echo "Caddy now serves kzsecurity.com and *.kzsecurity.com"
