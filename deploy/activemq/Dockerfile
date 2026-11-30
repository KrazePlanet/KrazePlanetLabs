FROM apache/activemq-classic:5.17.3

RUN echo 'FLAG{CVE-2023-46604_activemq_openWire_classInfo_rce}' > /flag.txt && chmod 644 /flag.txt

# Create a writable directory under the web root so the ClassInfo payload
# can copy /flag.txt here and the student reads it over HTTP:
#   cp /flag.txt /opt/activemq/webapps/api/flag.txt
#   curl http://activemq.pwnedbox.site/api/flag.txt
RUN mkdir -p /opt/activemq/webapps/api && chmod 777 /opt/activemq/webapps/api

EXPOSE 8161 61616
