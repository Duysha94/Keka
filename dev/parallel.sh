#!/usr/bin/env bash
# People who sign up to the newsletter at the same moment: 8 processes, 25 addresses each, the first time ever, with a list of
# an earlier version waiting to be taken over. Nobody may be lost. Needs a database server (not SQLite).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
wp() { "$ROOT/dev/wp" eval "add_filter( 'pre_wp_mail', '__return_true' ); use Keka\Core\Subscribers; global \$wpdb; $1"; }
# The stand's own list waits outside, and comes back afterwards.
wp 'if ( Subscribers::count() ) { exit( "the stand has a list of its own\n" ); } $wpdb->query( "DROP TABLE " . Subscribers::table() ); delete_option( "keka_subscribers_table" ); $old = array(); for ( $i = 0; $i < 300; $i++ ) { $old[ "old$i@example.com" ] = gmdate( "c", 1700000000 + $i ); } update_option( Subscribers::OLD, $old, false );'
START=$(( $(date +%s) + 6 ))
for p in 1 2 3 4 5 6 7 8; do
  wp "while ( microtime( true ) < $START ) { usleep( 300 ); } for ( \$i = 0; \$i < 25; \$i++ ) { Keka\Core\Newsletter::subscribe( 'p$p-' . \$i . '@example.com' ); }" &
done
wait
wp '$n = Subscribers::count(); $left = get_option( Subscribers::OLD ); $wpdb->query( "DELETE FROM " . Subscribers::table() ); wp_cache_delete( "keka_sub_letters", "keka" ); delete_transient( "keka_sub_letters" ); echo 500 === $n && false === $left ? "PASS  500 of 500 kept\n" : "FAIL  $n of 500 kept\n"; exit( 500 === $n && false === $left ? 0 : 1 );'
