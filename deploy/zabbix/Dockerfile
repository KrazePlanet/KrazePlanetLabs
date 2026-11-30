FROM zabbix/zabbix-appliance:ubuntu-6.4-latest

RUN echo 'FLAG{zabbix_default_credentials_Admin_zabbix}' > /flag.txt && chmod 644 /flag.txt

# Default credentials: Admin / zabbix  (capital A)
# All-in-one appliance: web UI + Zabbix server + MySQL in one container.
EXPOSE 80 10051
