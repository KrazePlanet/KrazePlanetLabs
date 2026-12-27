#!/bin/sh
# Clean every lab right now, without updating the code: deletes each lab container
# with its data and creates it again from its image. The same happens every night
# in nightly-update.sh. Result: last lines of deploy/nightly-update.log
exec sh "$(dirname "$(readlink -f "$0")")/nightly-update.sh" --labs-only
