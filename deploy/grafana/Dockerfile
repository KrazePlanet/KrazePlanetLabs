FROM grafana/grafana:8.3.0

USER root

# Flag at a path reachable from the plugin directory traversal
# 6 levels up from /usr/share/grafana/public/plugins/<any>/ reaches /
RUN echo 'FLAG{CVE-2021-43798_grafana_plugin_path_traversal}' > /flag.txt && chmod 644 /flag.txt

# Seed admin password in grafana.ini so students can discover it via LFI
COPY grafana.ini /etc/grafana/grafana.ini

USER grafana
EXPOSE 3000
