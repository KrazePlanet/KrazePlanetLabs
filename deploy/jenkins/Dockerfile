FROM jenkins/jenkins:2.332.1-lts-jdk11

# Skip the setup wizard
ENV JAVA_OPTS="-Djenkins.install.runSetupWizard=false"

# Seed a config.xml with security fully disabled.
# The .override suffix means Jenkins copies this over $JENKINS_HOME/config.xml
# on every boot, keeping the lab insecure without any Groovy init-script side-effects.
COPY config.xml /usr/share/jenkins/ref/config.xml.override
