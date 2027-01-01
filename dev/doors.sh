#!/usr/bin/env bash
# Every address of KEKA a stranger can reach, with the wrong kind of input: lists where words are expected, nothing at all, no
# rights. The answer must be the expected one; that nothing is written into the error log is looked at by dev/quiet.sh after it.
#   WP_URL=http://localhost:8080 dev/doors.sh
B="${WP_URL:-http://localhost:8080}"; bad=0
ask() { # expected code, name, curl arguments
  local want="$1" name="$2" got; shift 2
  got=$(curl -s -o /dev/null -w '%{http_code}' --globoff "$@")
  if [[ " $want " == *" $got "* ]]; then echo "PASS  $name  ($got)"; else echo "FAIL  $name  ($got instead of $want)"; bad=$((bad + 1)); fi
}
J='Content-Type: application/json'
ask 303 'The newsletter without a script: lists instead of words' -d 'action=keka_subscribe&email[]=a&website[]=b&back[]=c' "$B/wp-admin/admin-post.php"
ask 303 '  a list in a list' -d 'action=keka_subscribe&email[a][b]=a&back[x][y]=c' "$B/wp-admin/admin-post.php"
ask 303 '  nothing' -d 'action=keka_subscribe' "$B/wp-admin/admin-post.php"
ask 400 'The newsletter with a script: lists instead of words' -H "$J" -d '{"email":["a"],"website":{"a":1}}' "$B/wp-json/keka/v1/subscribe"
ask 400 '  nothing' -H "$J" -d '{"email":null}' "$B/wp-json/keka/v1/subscribe"
for q in '/?s[]=x' '/news/?paged[]=2' '/shop/?orderby[]=x' '/shop/?woo-share[a][b]=x' '/about/?signup[]=x' '/collections/?signup[a]=x'; do ask '200 301' "$q" "$B$q"; done
ask 200 'A private link that is a list, in a cookie' -H 'Cookie: woo-share[]=1' "$B/shop/"
ask '401 403' 'Site Health of KEKA is not for strangers' "$B/wp-json/keka/v1/health/forgotten"
ask '401 403' '  nor are the visitors’ pages' "$B/wp-json/keka/v1/health/visitors"
ask '400 401 403' 'The steps of the set-up are not for strangers' -X POST -H "$J" -d '{"step":"pages"}' "$B/wp-json/keka/v1/setup"
for a in keka_pieces image-editor; do ask 400 "admin-ajax.php, $a" "$B/wp-admin/admin-ajax.php?action=$a&postid[]=1"; done
for a in keka_subscribers keka_restore; do ask '400 403' "admin-post.php, $a" "$B/wp-admin/admin-post.php?action=$a"; done
ask '400 401 403' 'Unpublished looks are not told' "$B/wp-json/wp/v2/keka_look?status=draft"
ask '401 403' 'The closed shop tells no prices' "$B/wp-json/wc/store/v1/products"
[ "$bad" = 0 ] && echo 'all passed' || { echo "$bad failed"; exit 1; }
