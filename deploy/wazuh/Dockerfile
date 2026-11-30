FROM wazuh/wazuh-manager:4.7.0

RUN echo 'FLAG{wazuh_default_credentials_wazuh_wazuh_api_access}' > /flag.txt && chmod 644 /flag.txt

# Disable HTTPS on the API so the gateway can reverse-proxy it over plain HTTP.
COPY api.yaml /var/ossec/api/configuration/api.yaml
RUN mkdir -p /var/ossec/api/configuration/security && \
    chown -R wazuh:wazuh /var/ossec/api/configuration/

# Port 55000: Wazuh REST API (HTTP after config override).
# Default credentials: wazuh:wazuh
# Flag retrieval:
#   1. POST /security/user/authenticate?raw=true  -> JWT token
#   2. GET  /manager/files?path=/flag.txt  with Bearer token
EXPOSE 55000
