# pwnedbox.site self-hosted mail server

Self-hosted SMTP for all KrazePlanet labs + platform, replacing the dead
`kzlabs.store` provider. Labs/platform send OTP + verification mail through this
server, which DKIM-signs and delivers directly to recipient MX servers.

- **Image:** `ghcr.io/docker-mailserver/docker-mailserver:15.0.2`
- **Host:** Contabo VPS `5.189.147.156` (vmi3656916), deployed at `/opt/mailserver/`
- **Hostname / HELO:** `mail.pwnedbox.site`
- **Accounts:** `noreply@pwnedbox.site`, `mail@pwnedbox.site`
- **DKIM:** rspamd, selector `mail`, `d=pwnedbox.site`

The labs/platform are wired to it through the shared [`../config/mail.php`](../config/mail.php)
(`configureKrazeMailer()`), which points at `mail.pwnedbox.site:465` and allows
the server's self-signed cert on the internal docker network.

## Files here

| Path | What |
|---|---|
| `compose.yaml` | The stack. Joins the external `krazeplanet_edge-labs` + `krazeplanet_edge-platform` networks. |
| `dms/config/user-patches.sh` | Boot hook that forces the egress default route via edge-platform (see gotcha below). |
| `setup.sh` | One-time provisioning: self-signed cert, mailboxes, DKIM key. |

Runtime data (mailboxes, state, logs, cert/keys, DKIM private key, account
hashes) lives under `dms/` on the server and is **git-ignored** — it is secret
and/or machine-specific. Only the three files above are tracked.

## Deploy (on the VPS)

```bash
# 1. copy this dir to /opt/mailserver on the VPS, then:
cd /opt/mailserver
docker compose up -d                      # pulls image, starts container

# 2. one-time provisioning (cert + accounts + DKIM). Set the mailbox password
#    to the same value the labs/platform use (LAB_SMTP_PASS / SMTP_PASS in
#    /opt/krazeplanet/deploy/.env) so existing creds keep working:
MAIL_PW='<the existing SMTP password>' bash setup.sh

# 3. restart so the cert is picked up, then verify
docker compose up -d
docker exec mailserver ip route show default      # must be: via 172.20.0.1 dev eth0
docker exec mailserver setup email list           # noreply@ + mail@ present
```

`setup.sh` prints the **DKIM public key** — publish it in DNS (below).

## DNS (Cloudflare zone `pwnedbox.site`)

| Type | Name | Content | Proxy |
|---|---|---|---|
| A | `mail` | `5.189.147.156` | **DNS only (grey cloud)** |
| TXT | `@` | `v=spf1 ip4:5.189.147.156 ~all` | — |
| TXT | `mail._domainkey` | *(DKIM public key from `setup.sh`)* | — |
| TXT | `_dmarc` | `v=DMARC1; p=none; rua=mailto:postmaster@pwnedbox.site; adkim=r; aspf=r` | — |

Notes:
- There must be **exactly one** `v=spf1` record and **one** `_dmarc` record. A
  prior domain-lockdown config had `v=spf1 -all` and a strict `p=reject` DMARC;
  both were deleted.
- No MX — host port 25 belongs to the tempmail container, so `pwnedbox.site`
  does not *receive* mail. Sending OTP doesn't need it.
- The Cloudflare "origin IP exposed" warning on the `mail` A record is expected;
  mail cannot be proxied, so it must stay grey-cloud.
- Once reputation is warm, DMARC can be tightened to `p=reject`.
- Optional: set the IP's rDNS/PTR to `mail.pwnedbox.site` in the Contabo panel
  (current PTR `mail.tempmail.cfd` is valid, just not branded).

## ⚠️ The egress gotcha (important)

The `edge-labs` bridge (`kp-labs0`) is firewalled by an iptables `KP-LABS` chain
(`DOCKER-USER` → `KP-LABS`) that **drops all outbound internet** from lab
containers — a deliberate CTF anti-abuse sandbox.

The mailserver must be ON `edge-labs` so sandboxed labs can reach it, but if its
**default route** is via `edge-labs` it cannot deliver mail (Gmail:25 times out
from the container while the host reaches it fine). Fix: also attach to
`edge-platform` (not firewalled, normal egress) and make it the default gateway
via `gw_priority: 100` (vs `0` on edge-labs). `dms/config/user-patches.sh` is a
belt-and-suspenders that re-asserts the route on every boot.

Verify after any recreate:

```bash
docker exec mailserver ip route show default   # expect: default via 172.20.0.1 dev eth0
```

## Second domain (kzsecurity.com)

The same server also sends for `kzsecurity.com`, so each lab domain has its own sender, DKIM key and
HELO name and keeps working if the other one expires. `config/mail.php` picks the sender from the
domain the student opened. The labs connect to `mailserver`, its name inside Docker.

- Added with `bash add-domain.sh kzsecurity.com`, which also prints the DNS records.
- `dms/config/user-patches.sh` sets the HELO names from `extra-domains.txt` at every start.
## Verify end-to-end

```bash
# send a test via the exact labs code path, then read the result:
docker cp mailtest.php krazeplanet-labs-1:/tmp/mailtest.php   # a tiny PHPMailer script
docker exec krazeplanet-labs-1 php /tmp/mailtest.php you@gmail.com
docker exec mailserver grep 'status=sent' /var/log/mail/mail.log | tail -1
# good line looks like:
#   to=<you@gmail.com>, relay=gmail-smtp-in.l.google.com[...]:25, status=sent (250 2.0.0 OK ... gsmtp)
```

## Moving to a new VPS

Everything needed to rebuild is in this directory + `../config/mail.php`. On a
fresh server, after copying this `mailserver/` folder over:

1. **Networks must exist first.** `compose.yaml` joins the *external* networks
   `krazeplanet_edge-labs` and `krazeplanet_edge-platform` — bring up the main
   krazeplanet stack before this one. If the new host has no KP-LABS egress
   firewall, the `gw_priority` / `user-patches.sh` route trick is simply a no-op
   (harmless).
2. **These regenerate automatically** (not committed because they're secret or
   host-specific) — just run `setup.sh`:
   - TLS cert (`dms/config/ssl/`) — new self-signed cert.
   - DKIM keypair — a **new** key, so you must publish the **new** DKIM TXT that
     `setup.sh` prints (the old one won't match).
   - Mailboxes — recreated with `MAIL_PW` (set it to the deploy `.env` password).
3. **These you update by hand** (they encode the old IP `5.189.147.156`):
   - DNS A record `mail` → *new server IP*.
   - DNS SPF `v=spf1 ip4:<new IP> ~all`.
   - `user-patches.sh` `PLAT_GW` — only if the new edge-platform subnet differs
     from `172.20.0.0/16` (check `docker network inspect krazeplanet_edge-platform`).
4. **Confirm outbound port 25 is open** from the host (`nc -vz aspmx.l.google.com 25`).
   Some providers block it; if so you need a smarthost relay instead of direct
   delivery.

Nothing else is required — the repo holds the complete source.

## Persistence caveat

The labs' `config/mail.php` is currently **live-patched via `docker cp`** into
`krazeplanet-labs-1` — it reverts if the `krazeplanet/labs` image is rebuilt.
The **platform** container could not be live-patched (read-only rootfs), so it
still needs a rebuild to switch off the dead kzlabs host. Durable fix: commit
this `config/mail.php` into the production repo (`/opt/krazeplanet`), set
`LAB_SMTP_HOST`/`LAB_SMTP_USER`/`LAB_MAIL_FROM` (+ platform equivalents) in
`/opt/krazeplanet/deploy/.env` to the pwnedbox values, and rebuild — coordinated
with committing any other uncommitted live-patched lab work.
