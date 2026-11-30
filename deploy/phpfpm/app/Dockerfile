FROM php:7.3.4-fpm

# PHP 7.3.4 is vulnerable to CVE-2019-11043 (patched in 7.3.11).
# No config changes needed: the vulnerability is in nginx passing
# PATH_INFO to FPM without stripping the path component.

RUN echo 'FLAG{CVE-2019-11043_nginx_phpfpm_fastcgi_env_underflow_rce}' > /flag.txt && chmod 644 /flag.txt

COPY www/ /var/www/html/

EXPOSE 9000
