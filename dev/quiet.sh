#!/usr/bin/env bash
# The error log of a stand after the checks: anything from the code of KEKA fails, the rest is listed.
#   dev/quiet.sh [debug.log]
LOG="${1:-${WP_DIR:-.wp-ci}/site/wp-content/debug.log}"
[ -s "$LOG" ] || { echo "the log is empty"; exit 0; }
# The name of a database (keka_a) is not the code of KEKA.
text=$(sed -E "s/Table 'keka[a-z0-9_]*\./Table '/g" "$LOG")
own=$(grep -E "PHP (Fatal|Parse|Warning|Notice|Deprecated|Recoverable)|database error" <<<"$text" | grep -E "/(themes/keka|plugins/keka-core)/|Keka\\\\|keka_" || true)
echo "others:"; grep -E "PHP (Fatal|Warning|Notice|Deprecated)|database error" <<<"$text" | grep -vE "/(themes/keka|plugins/keka-core)/|Keka\\\\|keka_" | sed 's/^\[[^]]*\] //' | cut -c1-170 | sort | uniq -c | sort -rn | head -12
if [ -n "$own" ]; then echo "KEKA:"; echo "$own" | cut -c1-400 | sort -u | head -20; exit 1; fi
echo "nothing from KEKA"
