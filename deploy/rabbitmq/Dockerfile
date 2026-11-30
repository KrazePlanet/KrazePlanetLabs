FROM rabbitmq:3.12-management

RUN echo 'FLAG{rabbitmq_default_credentials_guest_guest_management_ui}' > /flag.txt && chmod 644 /flag.txt

# Management UI on port 15672.
# Default credentials: guest / guest
# In production, guest is restricted to localhost-only by default.
# This lab removes that restriction to simulate an exposed staging instance.
RUN echo '[{rabbit, [{loopback_users, []}]}].' > /etc/rabbitmq/rabbitmq.config

EXPOSE 15672 5672
