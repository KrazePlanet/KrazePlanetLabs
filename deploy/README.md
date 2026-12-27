# Production deployment (pwnedbox.site)

```
Cloudflare (proxied *.pwnedbox.site) ──TLS + origin-pull cert──> host nginx :443
  └─> gateway 127.0.0.1:8080
        ├─ pwnedbox.site, www          ──> platform  ──> login.krazeplanetsecurity.com (accounts + progress, HTTPS API)
        └─ <lab>.pwnedbox.site         ──> labs      ──> labs-db       (throwaway lab data)
```

- **Accounts live on the central login server**, shared by every KrazePlanet site.
  Login sends students to `login.krazeplanetsecurity.com` and back; solved labs,
  bookmarks and scoreboard come from its API. This stack stores no
  student data, so if this VPS goes down students carry on at any other site.

- Each lab folder `subdomains/<lab>` is served at `https://<lab>.pwnedbox.site/`
  (`race_condition` becomes `race-condition`). Old `/subdomains/<lab>/...` links 301-redirect there.
  No DNS change is needed per lab: the wildcard record covers them all.
- Labs run in their own container as `www-data` with no Linux capabilities. They
  can't see the platform, its database, the host, or other projects on the VPS
  (`host/firewall.sh`). Their database lives only on the labs container's loopback.
- The platform's code is read-only, it can't run shell commands, its session cookie
  is `__Host-` (labs can't plant or overwrite it), and there is no phpMyAdmin.
- `host/nightly-update.sh` runs every night: it updates the code, then deletes **every** lab
  container with its data and creates it again from its image. So a hacked lab is clean again
  the next morning. `host/reset-labs.sh` does only the lab part, for cleaning them right now.

## First deployment

On the VPS, as root:

1. **Move this site's students to the central server.** Dump them here, then
   import on the central server (see its README, "Bringing in the existing sites"):
   ```bash
   /opt/lampp/bin/mysqldump -uroot KrazePlanet users user_solved_labs user_bookmarks > /root/pwnedbox.sql
   ```
2. **Retire XAMPP** and close MySQL's port:
   ```bash
   /opt/lampp/lampp stop
   ufw delete allow 3306/tcp
   ```
   Also remove whatever starts XAMPP at boot (e.g. an `/etc/rc.local` line or a systemd unit).
3. **Install Docker and nginx** if they aren't there already (`apt install nginx`, plus Docker from docs.docker.com).
4. **Register this site on the central server** (run there):
   ```bash
   docker compose exec app php bin/site.php add pwnedbox.site https://pwnedbox.site
   ```
   It prints `SSO_CLIENT_ID` and `SSO_CLIENT_SECRET` for the next step.
5. **Get the code and configure it:**
   ```bash
   git clone https://github.com/KrazePlanet/KrazePlanetCTF.git /opt/krazeplanet
   cd /opt/krazeplanet/deploy
   cp .env.example .env && chmod 600 .env
   nano .env        # domain, SSO_CLIENT_ID / SSO_CLIENT_SECRET, mail settings
   ```
6. **Start the stack:**
   ```bash
   docker compose up -d --build
   ```
7. **Fence in the labs** (also installs a boot-time unit):
   ```bash
   sh host/firewall.sh
   ```
8. **TLS and the host proxy.** Create a Cloudflare Origin Certificate for
   `pwnedbox.site, *.pwnedbox.site`, save it to `/etc/ssl/cloudflare/`, then:
   ```bash
   curl -o /etc/ssl/cloudflare/origin-pull-ca.pem https://developers.cloudflare.com/ssl/static/authenticated_origin_pull_ca.pem
   cp host/nginx-pwnedbox.conf /etc/nginx/sites-available/pwnedbox.site
   ln -s /etc/nginx/sites-available/pwnedbox.site /etc/nginx/sites-enabled/
   nginx -t && systemctl reload nginx
   ```
   If the other projects on this VPS use Caddy, Traefik or Apache instead, route
   `pwnedbox.site` and `*.pwnedbox.site` to `127.0.0.1:8080`. Set header `X-KP-Client-IP`
   to the `CF-Connecting-IP` value and `X-Forwarded-Proto` to `https`.
9. **Cloudflare dashboard:**
   - SSL/TLS mode: **Full (strict)**
   - SSL/TLS → Origin Server → **Authenticated Origin Pulls: On**
   - SSL/TLS → Edge Certificates → **Always Use HTTPS: On**
   - Keep the existing DNS records (`*` and `@` proxied).
10. **Nightly update and lab reset:** install the script, then add the line with `crontab -e`:
    ```bash
    install -m 755 host/nightly-update.sh /usr/local/sbin/kp-nightly-update.sh
    30 0,1 * * * [ "$(TZ=Asia/Kolkata date +\%H)" = 05 ] && /usr/local/sbin/kp-nightly-update.sh
    ```
    This runs at 05:00 India time all year. The server is on Berlin time, where that is
    00:30 in winter and 01:30 in summer, so cron tries both and the check picks the right one.
    The About page shows this time too (`navbar/about.php`).
    The result is in the last lines of `deploy/nightly-update.log`.

## Second domain (kzsecurity.com)

The same site and labs also open on `kzsecurity.com` and `<lab>.kzsecurity.com`. Accounts and
progress are shared, because both domains use the central login server.

1. **DNS in Cloudflare** (zone `kzsecurity.com`): `A` `@` and `A` `*` -> `5.189.147.156`, proxied.
   These must stay **DNS only**: `A` `burpcollab-ns` and `A` `mail` -> `5.189.147.156`, and the `NS`
   record `burpcollab`. Without its own `burpcollab-ns` record the Collaborator stops working.
   SSL/TLS mode: **Full (strict)**.
2. **Certificate:** `host/install-kzsecurity.sh` creates a key and `kz-origin/origin.csr`. Let Cloudflare
   sign it (SSL/TLS -> Origin Server -> Create Certificate -> own CSR), save the answer as
   `kz-origin/origin.pem` and run the script again.
3. **Login:** on the central server run
   `docker compose exec app php bin/site.php add kzsecurity.com https://kzsecurity.com`, then set
   `ALT_DOMAIN`, `ALT_SSO_CLIENT_ID` and `ALT_SSO_CLIENT_SECRET` in `deploy/.env` here and run
   `docker compose up -d --build --no-deps platform`.
4. **Web server:** `sh host/install-kzsecurity.sh --cloudflare-only`

## Updating

```bash
cd /opt/krazeplanet && git pull && cd deploy && docker compose up -d --build
```

Only the main site or the gateway changed? Always update these two together (the login
check for the labs is in both):

```bash
docker compose up -d --build --no-deps platform gateway
```

## Labs need a login

The gateway checks every lab request with the main site (`gateway/lab-gate.inc` ->
`sso/lab-check.php`), so a copied lab link also asks for a login.

- Visitors without a pass go to `open.php` on the central login server. Update that
  server first if it does not have `open.php` yet.
- Signing in and the labs pages set the `kp_lab` cookie for all lab subdomains (24 hours).
  The gateway removes it before the request reaches the lab.
- Tools without the cookie (ffuf, curl, sqlmap) work from the address where the student
  opened a lab. Opening a page in a browser always needs the cookie.
- If the main site is down, the labs do not open.
- ActiveMQ's port 61616 is not HTTP and does not go through the gateway, so it is not checked.

## Student database

There is none here. Accounts and progress are on the central login server; see
`login.krazeplanetsecurity.com/README.md`.

## Testing locally

Run the central login server locally first (its README, "Testing locally"), then
set these in `.env` and run `docker compose up -d --build`:
```
LAB_BASE_DOMAIN=pwnedbox.localhost
APP_URL=http://pwnedbox.localhost:8080
PHP_SESSION_NAME=KPSESSID
PHP_COOKIE_SECURE=0
SSO_URL=http://login.localhost:8081
SSO_API_URL=http://host.docker.internal:8081
SSO_CLIENT_ID=pwnedbox.localhost
SSO_CLIENT_SECRET=<from bin/site.php add pwnedbox.localhost http://pwnedbox.localhost:8080>
```
Open `http://pwnedbox.localhost:8080`. Labs open at `http://<lab>.pwnedbox.localhost:8080`.

## Known caveats

- Cloudflare's WAF may block some students' payloads on lab subdomains. If that
  happens, check Security → Events and add an exception for `*.pwnedbox.site`.
- Cloudflare appends the real client IP to `X-Forwarded-For`. Labs that teach
  spoofing that header see `<spoofed>, <real ip>`.
