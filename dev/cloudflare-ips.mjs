// The addresses of Cloudflare written in KEKA Core (src/Visitor.php) against the list Cloudflare publishes. Run by GitHub every week:
// the site itself never takes the list from the network, so nobody can slip a wrong one to it.
import { readFileSync } from 'node:fs';

const ours = new Set( readFileSync( 'plugins/keka-core/src/Visitor.php', 'utf8' ).match( /'[0-9a-f.:]+\/\d+'/g ).map( ( s ) => s.slice( 1, -1 ) ) );
const theirs = new Set();
for ( const list of [ 'ips-v4', 'ips-v6' ] ) {
	const answer = await fetch( `https://www.cloudflare.com/${ list }` );
	if ( ! answer.ok ) {
		throw new Error( `${ list }: ${ answer.status }` );
	}
	( await answer.text() ).trim().split( /\s+/ ).forEach( ( n ) => theirs.add( n ) );
}
const gone = [ ...ours ].filter( ( n ) => ! theirs.has( n ) ), fresh = [ ...theirs ].filter( ( n ) => ! ours.has( n ) );
console.log( gone.length || fresh.length ? `to remove: ${ gone.join( ' ' ) || '-' }; to add: ${ fresh.join( ' ' ) || '-' }` : `the same ${ ours.size } networks` );
process.exit( gone.length || fresh.length ? 1 : 0 );
