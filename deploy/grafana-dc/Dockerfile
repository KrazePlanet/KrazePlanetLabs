FROM grafana/grafana:9.5.0

USER root
RUN echo 'FLAG{grafana_default_credentials_admin_prom_operator}' > /flag.txt && chmod 644 /flag.txt
USER grafana

# Default credentials set by the Prometheus Operator Helm chart: admin / prom-operator
# (kube-prometheus-stack sets grafana.adminPassword=prom-operator by default)
# Env var sets the initial admin password — simulates the Helm-chart default.
ENV GF_SECURITY_ADMIN_PASSWORD=prom-operator
EXPOSE 3000
