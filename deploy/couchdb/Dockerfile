FROM couchdb:1.6.1

# Flag retrievable via RCE through the config API query server injection
RUN echo 'FLAG{CVE-2017-12636_couchdb_query_server_config_rce}' > /flag.txt && chmod 644 /flag.txt

EXPOSE 5984
