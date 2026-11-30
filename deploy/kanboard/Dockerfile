FROM kanboard/kanboard:latest

RUN echo 'FLAG{kanboard_default_credentials_admin_admin}' > /flag.txt && chmod 644 /flag.txt

# Default credentials: admin / admin
# After login: navigate to Settings → About to find the flag path hint,
# or read /flag.txt via the built-in file manager or task attachment feature.
EXPOSE 80
