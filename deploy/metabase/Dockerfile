FROM metabase/metabase:v0.44.6

# Metabase starts in pre-setup (uninitialized) mode on a fresh container —
# that is the vulnerable state for CVE-2023-38646.
# No volume: container restart resets to pre-setup, keeping the lab usable.

USER root
RUN echo 'FLAG{CVE-2023-38646_metabase_preauth_h2_jdbc_rce}' > /flag.txt && chmod 644 /flag.txt

EXPOSE 3000
