FROM apache/activemq-artemis:latest

USER root
RUN echo 'FLAG{artemis_default_credentials_artemis_artemis_web_console}' > /flag.txt && chmod 644 /flag.txt
USER artemis

# Apache ActiveMQ Artemis (different product from ActiveMQ Classic).
# Default credentials: artemis / artemis
# Web console on port 8161.
EXPOSE 8161 61616
