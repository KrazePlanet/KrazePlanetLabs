FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y \
      wget perl libnet-ssleay-perl openssl libauthen-pam-perl \
      libpam-runtime libio-pty-perl apt-show-versions python3 \
      && rm -rf /var/lib/apt/lists/*

# Install Webmin from official package
RUN wget -qO /tmp/webmin.deb https://www.webmin.com/download/deb/webmin-current.deb && \
    dpkg -i /tmp/webmin.deb && rm /tmp/webmin.deb

# Create the lab user with default password
RUN echo 'root:admin' | chpasswd

RUN echo 'FLAG{webmin_default_credentials_admin_admin_root_access}' > /flag.txt && chmod 644 /flag.txt

# Allow root login for Webmin in the lab
RUN echo 'admin 1 admin' >> /etc/webmin/miniserv.users || true

EXPOSE 10000

CMD ["/etc/webmin/start", "--no-detach"]
