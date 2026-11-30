import jenkins.model.*
import hudson.security.*

// Simulate a misconfigured Jenkins: security disabled, no authentication required.
// Guard prevents the save() from triggering an infinite restart loop — it only
// runs once (when security is still on after the initial boot).
def instance = Jenkins.getInstance()
if (instance.isUseSecurity()) {
    instance.disableSecurity()
    instance.save()
}
