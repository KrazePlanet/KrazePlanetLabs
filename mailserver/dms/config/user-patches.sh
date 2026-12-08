#!/bin/bash
# Ensure the mailserver's default route egresses via edge-platform (172.20.0.1),
# which has normal internet access. The edge-labs bridge (kp-labs0) is firewalled
# by the KP-LABS chain (drops all outbound), so a default route via edge-labs
# would block outbound mail delivery. gw_priority in compose should already do
# this; this is a guaranteed fallback that runs on every container start.
# Requires cap_add: NET_ADMIN (set in compose.yaml).
PLAT_GW=172.20.0.1
if ip route show | grep -q "172.20.0.0/16"; then
  cur=$(ip route show default | awk '{print $3}' | head -1)
  if [ "$cur" != "$PLAT_GW" ]; then
    ip route replace default via "$PLAT_GW" && echo "[user-patches] default route -> $PLAT_GW (was $cur)"
  else
    echo "[user-patches] default route already $PLAT_GW"
  fi
fi
