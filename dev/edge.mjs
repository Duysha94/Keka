/**
 * A network in front of a stand, as strict as the live one was found to be (January 2027): it keeps every page a visitor asks for,
 * 404 included, even when the site asks it not to, and forgets only what it is told to. It does not keep pages with a query,
 * the bag, checkout and the account, nor anything asked for with a sign-in or bag cookie.
 *
 *   node dev/edge.mjs [port] [site]      e.g. node dev/edge.mjs 8095 http://localhost:8085
 *
 * POST /__edge/purge {"files":[…]} or {"purge_everything":true}, GET /__edge/log, POST /__edge/mode {"down":true} (refuses) or
 * {"deaf":true} (says it is done and forgets nothing).
 */
import http from 'node:http';

const port = Number( process.argv[ 2 ] || 8095 );
const site = new URL( process.argv[ 3 ] || 'http://localhost:8085' );
const kept = new Map();
const log = [];
let down = false;
let deaf = false;
const own = /^\/(?:cart|bag|checkout|my-account|wp-admin|wp-login\.php|wp-json|wc-api|sitemap|feed)/;
const personal = /wordpress_logged_in|woocommerce_items_in_cart|woocommerce_cart_hash|wp-postpass/;

const body = ( req ) =>
	new Promise( ( done ) => {
		const parts = [];
		req.on( 'data', ( d ) => parts.push( d ) );
		req.on( 'end', () => done( Buffer.concat( parts ) ) );
	} );

http.createServer( async ( req, res ) => {
	const sent = await body( req );
	const json = ( code, data ) => {
		res.writeHead( code, { 'content-type': 'application/json' } );
		res.end( JSON.stringify( data ) );
	};
	if ( req.url.startsWith( '/__edge/' ) ) {
		const data = sent.length ? JSON.parse( sent ) : {};
		if ( req.url === '/__edge/mode' ) {
			down = Boolean( data.down );
			deaf = Boolean( data.deaf );
			return json( 200, { down, deaf } );
		}
		if ( req.url === '/__edge/log' ) {
			return json( 200, { log, kept: [ ...kept.keys() ] } );
		}
		log.push( { time: Date.now(), down, ...data } );
		if ( down ) {
			return json( 500, { success: false } );
		}
		if ( deaf ) {
			return json( 200, { success: true } );
		}
		if ( data.purge_everything ) {
			kept.clear();
		}
		for ( const url of data.files || [] ) {
			kept.delete( new URL( url ).pathname );
		}
		return json( 200, { success: true } );
	}
	const can = req.method === 'GET' && ! req.url.includes( '?' ) && ! own.test( req.url ) && ! personal.test( req.headers.cookie || '' );
	if ( can && kept.has( req.url ) ) {
		const page = kept.get( req.url );
		res.writeHead( page.code, { ...page.headers, 'cf-cache-status': 'HIT', age: Math.round( ( Date.now() - page.time ) / 1000 ) } );
		return res.end( page.data );
	}
	const ask = http.request( { host: '127.0.0.1', port: site.port, path: req.url, method: req.method, headers: { ...req.headers, host: site.host, 'accept-encoding': 'identity' } }, async ( got ) => {
		const data = await body( got );
		const headers = { ...got.headers };
		delete headers[ 'transfer-encoding' ];
		if ( can && /html/.test( headers[ 'content-type' ] || '' ) && [ 200, 301, 404 ].includes( got.statusCode ) ) {
			kept.set( req.url, { code: got.statusCode, headers, data, time: Date.now() } );
		}
		res.writeHead( got.statusCode, { ...headers, 'cf-cache-status': can ? 'MISS' : 'DYNAMIC' } );
		res.end( data );
	} );
	ask.on( 'error', () => json( 502, {} ) );
	ask.end( sent );
} ).listen( port, '127.0.0.1', () => console.log( `edge on ${ port } in front of ${ site.origin }` ) );
