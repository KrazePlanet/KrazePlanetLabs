FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

# Install all deps (including unzip + shared-mime-info that webmin requires)
# and webmin itself in one layer so apt lists are available during dpkg install.
RUN apt-get update && apt-get install -y --no-install-recommends \
      wget unzip shared-mime-info \
      perl libnet-ssleay-perl openssl libauthen-pam-perl \
      libpam-runtime libio-pty-perl apt-show-versions python3 && \
    wget -qO /tmp/webmin.deb https://www.webmin.com/download/deb/webmin-current.deb && \
    dpkg -i /tmp/webmin.deb && \
    rm /tmp/webmin.deb && \
    rm -rf /var/lib/apt/lists/*

RUN echo 'root:admin' | chpasswd

RUN echo 'FLAG{webmin_default_credentials_root_admin_system_access}' > /flag.txt && chmod 644 /flag.txt

# Default credentials: root / admin
EXPOSE 10000

CMD ["/usr/share/webmin/miniserv.pl", "/etc/webmin/miniserv.conf"]
