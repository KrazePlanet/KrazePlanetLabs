FROM eclipse-temurin:11-jre-focal

ENV ACTIVEMQ_VERSION=5.17.3

RUN apt-get update && apt-get install -y --no-install-recommends wget && \
    rm -rf /var/lib/apt/lists/*

# Download the vulnerable 5.17.3 binaries directly from Apache archives.
# apache/activemq-classic on Docker Hub only carries 5.17.6+ (patched).
RUN wget -qO /tmp/activemq.tar.gz \
      https://archive.apache.org/dist/activemq/${ACTIVEMQ_VERSION}/apache-activemq-${ACTIVEMQ_VERSION}-bin.tar.gz && \
    tar xzf /tmp/activemq.tar.gz -C /opt && \
    mv /opt/apache-activemq-${ACTIVEMQ_VERSION} /opt/activemq && \
    rm /tmp/activemq.tar.gz

RUN echo 'FLAG{CVE-2023-46604_activemq_openWire_classInfo_rce}' > /flag.txt && chmod 644 /flag.txt

# Writable web dir so the ClassInfo payload can drop flag.txt here:
#   cp /flag.txt /opt/activemq/webapps/api/flag.txt
#   curl http://activemq.pwnedbox.site/api/flag.txt
RUN mkdir -p /opt/activemq/webapps/api && chmod 777 /opt/activemq/webapps/api

EXPOSE 8161 61616

CMD ["/opt/activemq/bin/activemq", "console"]
