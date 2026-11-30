FROM python:3.9-slim

WORKDIR /app

RUN pip install --no-cache-dir flask==2.1.0 werkzeug==2.1.0

COPY app.py .

RUN echo 'FLAG{werkzeug_debug_console_no_pin_rce}' > /flag.txt && chmod 644 /flag.txt

# WERKZEUG_DEBUG_PIN=off disables PIN protection on /console,
# replicating the real-world misconfiguration described in the lab.
ENV WERKZEUG_DEBUG_PIN=off

EXPOSE 5000

CMD ["python", "app.py"]
