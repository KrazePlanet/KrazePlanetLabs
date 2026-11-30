FROM sonatype/nexus3:3.16.2

USER root
RUN echo 'FLAG{nexus_default_credentials_admin_admin123}' > /flag.txt && chmod 644 /flag.txt
USER nexus

# Default credentials: admin / admin123
# Version 3.16.2 — last version using admin123 as the default admin password
# (3.17+ generates a random password in /nexus-data/admin.password).
EXPOSE 8081
