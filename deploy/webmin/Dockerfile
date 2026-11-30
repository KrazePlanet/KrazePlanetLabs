FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

# apt-show-versions is only a Recommends (not Depends) for webmin, but its
# post-install script initializes a large cache and gets OOM-killed inside
# Docker. Skip it entirely by pre-installing the actual Depends, then using
# dpkg -i + apt-get -f --no-install-recommends to resolve only hard deps.
RUN apt-get update && \
    apt-get install -y --no-install-recommends \
      wget unzip shared-mime-info \
      perl libnet-ssleay-perl openssl libauthen-pam-perl \
      libpam-runtime libio-pty-perl python3 && \
    wget -qO /tmp/webmin.deb https://www.webmin.com/download/deb/webmin-current.deb && \
    dpkg -i /tmp/webmin.deb || true && \
    apt-get install -fy --no-install-recommends && \
    rm /tmp/webmin.deb && \
    rm -rf /var/lib/apt/lists/*

RUN echo 'root:admin' | chpasswd

RUN echo 'FLAG{webmin_default_credentials_root_admin_system_access}' > /flag.txt && chmod 644 /flag.txt

# Default credentials: root / admin
EXPOSE 10000

CMD ["/usr/share/webmin/miniserv.pl", "/etc/webmin/miniserv.conf"]
