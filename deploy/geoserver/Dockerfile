FROM docker.osgeo.org/geoserver:2.23.0

USER root
RUN echo 'FLAG{geoserver_default_credentials_admin_geoserver}' > /flag.txt && chmod 644 /flag.txt
USER root

# Default credentials: admin / geoserver
EXPOSE 8080
