#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
export TZ=UTC
install -m 0644 files_storelab.xml script.php "$work/"
touch -t 202601010000 "$work/"*
package=storelab-1.2.0.zip
(cd "$work" && zip -q -0 -X "$package" files_storelab.xml script.php)
mv "$work/$package" .
sha256sum "$package"
