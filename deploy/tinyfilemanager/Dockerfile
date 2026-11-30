FROM php:8.2-apache

WORKDIR /var/www/html

# Download the real Tiny File Manager single-file PHP app.
# Default credentials: admin / admin@123
RUN curl -fsSL https://raw.githubusercontent.com/prasathmani/tinyfilemanager/master/tinyfilemanager.php \
      -o index.php && chmod 644 index.php

RUN echo 'FLAG{tinyfilemanager_default_credentials_admin_admin123}' > /flag.txt && chmod 644 /flag.txt

EXPOSE 80
