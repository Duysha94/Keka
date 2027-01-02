#!/usr/bin/env bash
# A stand as visitors of keka.design get it: HTTPS, HTTP/2 and compressed text, before a stand that serves plain HTTP/1.1.
# Without this a measurement of speed on a stand is worse than life (docs/PHOTOS.md). Needs Apache 2.4 with its usual modules.
#
#   dev/front.sh 8085 8443            https://localhost:8443 in front of http://localhost:8085
#   dev/front.sh stop 8443
#   NODE_EXTRA_CA_CERTS=$PWD/.tools/front/cert.pem WP_URL=https://localhost:8443 node dev/lighthouse.js
set -euo pipefail
# Settings, the key and the process number lie in the checkout (.tools/ is not in git), where only its owner writes.
MODULES="${MODULES:-/usr/lib/apache2/modules}" HOME_DIR="$(cd "$(dirname "$0")/.." && pwd)/.tools/front"
umask 077
mkdir -p "$HOME_DIR"
if [ -L "$HOME_DIR" ] || [ ! -O "$HOME_DIR" ]; then echo "$HOME_DIR belongs to somebody else" >&2; exit 1; fi
if [ "${1:-}" = stop ]; then kill "$(cat "$HOME_DIR/$2/httpd.pid")"; exit; fi
BACK="${1:?port of the stand}" FRONT="${2:-8443}" AT="$HOME_DIR/${2:-8443}"
mkdir -p "$AT"
[ -f "$HOME_DIR/cert.pem" ] || openssl req -x509 -newkey rsa:2048 -nodes -days 30 -subj /CN=localhost -addext subjectAltName=DNS:localhost -keyout "$HOME_DIR/key.pem" -out "$HOME_DIR/cert.pem" 2>/dev/null
{
  for m in mpm_event authz_core mime headers filter deflate substitute env setenvif proxy proxy_http ssl http2 socache_shmcb; do echo "LoadModule ${m}_module $MODULES/mod_$m.so"; done
  cat <<CONF
User www-data
Group www-data
ServerRoot $AT
PidFile $AT/httpd.pid
ErrorLog $AT/error.log
ServerName localhost
TypesConfig /etc/mime.types
Listen 127.0.0.1:$FRONT
<VirtualHost 127.0.0.1:$FRONT>
  Protocols h2 http/1.1
  SSLEngine on
  SSLCertificateFile $HOME_DIR/cert.pem
  SSLCertificateKeyFile $HOME_DIR/key.pem
  ProxyPass / http://localhost:$BACK/
  ProxyPassReverse / http://localhost:$BACK/
  SubstituteMaxLineLength 20m
  # A stand may compress by itself: undone, the address changed, compressed again.
  AddOutputFilterByType INFLATE;SUBSTITUTE;DEFLATE text/html
  Substitute "s#http:(.?/.?/)localhost:$BACK#https:\$1localhost:$FRONT#"
  AddOutputFilterByType DEFLATE text/css text/javascript application/javascript application/json image/svg+xml
</VirtualHost>
CONF
} > "$AT/httpd.conf"
apache2 -t -f "$AT/httpd.conf" 2>/dev/null && apache2 -f "$AT/httpd.conf"
sleep 1
curl -sk -o /dev/null -w "https://localhost:$FRONT %{http_code}, HTTP/%{http_version}\n" --compressed "https://localhost:$FRONT/"
