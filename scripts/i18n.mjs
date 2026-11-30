/**
 * Extracts the translatable strings into languages/skaut-drive-documents.pot and compiles the translations.
 *
 * Usage:
 *   node scripts/i18n.mjs pot      – updates the template from the sources
 *   node scripts/i18n.mjs compile  – compiles the .po files into .mo and the JSON files for the scripts in dist/
 */
import { createHash } from 'node:crypto';
import { readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { join, relative } from 'node:path';
import gettextParser from 'gettext-parser';

const DOMAIN = 'skaut-drive-documents';
const LANGUAGES = 'languages';

function files( dir, pattern ) {
	return readdirSync( dir ).flatMap( ( name ) => {
		const path = join( dir, name );
		if ( statSync( path ).isDirectory() ) {
			return files( path, pattern );
		}
		return pattern.test( name ) ? [ path ] : [];
	} );
}

const unescape = ( value, quote ) =>
	value.replaceAll( '\\' + quote, quote ).replaceAll( '\\\\', '\\' );

/**
 * Finds the calls of the translation functions with the text domain of the plugin.
 *
 * @param {string} source The source code.
 * @return {Array<{msgid: string, comment: string, line: number}>} The strings.
 */
function extract( source ) {
	const strings = [];
	const call =
		/(?:\/\*\s*translators:\s*(.*?)\s*\*\/\s*)?\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*(?:'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)")\s*,\s*['"]skaut-drive-documents['"]\s*\)/gs;
	for ( const match of source.matchAll( call ) ) {
		strings.push( {
			msgid:
				match[ 2 ] !== undefined
					? unescape( match[ 2 ], "'" )
					: unescape( match[ 3 ], '"' ),
			comment: match[ 1 ] ?? '',
			line: source.slice( 0, match.index ).split( '\n' ).length,
		} );
	}
	// The translator comments of PHP are written on the line before the call.
	const comments = [
		...source.matchAll(
			/\/\*\s*translators:\s*(.*?)\s*\*\/\s*\n?\s*(?:esc_html__|esc_attr__|__|sprintf\(\s*__|esc_html\(\s*sprintf)/gs
		),
	];
	for ( const comment of comments ) {
		const line = source.slice( 0, comment.index ).split( '\n' ).length;
		const next = strings.find(
			( string ) => string.line >= line && string.line <= line + 3
		);
		if ( next && next.comment === '' ) {
			next.comment = comment[ 1 ];
		}
	}
	return strings;
}

function pot() {
	const translations = { '': {} };
	const add = ( msgid, reference, comment = '', msgctxt = '' ) => {
		translations[ msgctxt ] ??= {};
		const entry = ( translations[ msgctxt ][ msgid ] ??= {
			msgctxt: msgctxt || undefined,
			msgid,
			msgstr: [ '' ],
			comments: { reference: '', extracted: '' },
		} );
		entry.comments.reference = [ entry.comments.reference, reference ]
			.filter( Boolean )
			.join( '\n' );
		if ( comment !== '' ) {
			entry.comments.extracted = 'translators: ' + comment;
		}
	};

	for ( const file of [
		...files( 'src/php', /\.php$/ ),
		...files( 'src', /\.tsx?$/ ),
	] ) {
		for ( const string of extract( readFileSync( file, 'utf8' ) ) ) {
			add( string.msgid, `${ file }:${ string.line }`, string.comment );
		}
	}

	// The fields of block.json are translated by WordPress with these contexts.
	for ( const file of files( 'src/blocks', /^block\.json$/ ) ) {
		const block = JSON.parse( readFileSync( file, 'utf8' ) );
		add( block.title, file, '', 'block title' );
		add( block.description, file, '', 'block description' );
		for ( const keyword of block.keywords ?? [] ) {
			add( keyword, file, '', 'block keyword' );
		}
	}

	delete translations[ '' ][ '' ];
	const output = gettextParser.po.compile( {
		charset: 'utf-8',
		headers: {
			'Project-Id-Version': 'Skaut Drive Documents',
			'Content-Type': 'text/plain; charset=UTF-8',
			'Content-Transfer-Encoding': '8bit',
			'X-Domain': DOMAIN,
		},
		translations,
	} );
	writeFileSync( join( LANGUAGES, `${ DOMAIN }.pot` ), output );
}

function compile() {
	const scripts = files( 'dist/build', /\.js$/ ).map( ( file ) => ( {
		path: relative( 'dist', file ).replaceAll( '\\', '/' ),
		source: readFileSync( file, 'utf8' ),
	} ) );

	for ( const name of readdirSync( LANGUAGES ).filter( ( file ) =>
		file.endsWith( '.po' )
	) ) {
		const locale = name.slice( DOMAIN.length + 1, -3 );
		const po = gettextParser.po.parse(
			readFileSync( join( LANGUAGES, name ) )
		);
		writeFileSync(
			join( 'dist', LANGUAGES, `${ DOMAIN }-${ locale }.mo` ),
			gettextParser.mo.compile( po )
		);

		// One JSON file per script, with the strings used in it, named by the MD5 of the path of the script.
		for ( const script of scripts ) {
			const messages = {};
			for ( const entry of Object.values(
				po.translations[ '' ] ?? {}
			) ) {
				const literal = JSON.stringify( entry.msgid ).slice( 1, -1 );
				if (
					entry.msgid !== '' &&
					entry.msgstr[ 0 ] !== '' &&
					( script.source.includes( `"${ literal }"` ) ||
						script.source.includes( `'${ entry.msgid }'` ) )
				) {
					messages[ entry.msgid ] = entry.msgstr;
				}
			}
			if ( Object.keys( messages ).length === 0 ) {
				continue;
			}
			const hash = createHash( 'md5' )
				.update( script.path )
				.digest( 'hex' );
			writeFileSync(
				join(
					'dist',
					LANGUAGES,
					`${ DOMAIN }-${ locale }-${ hash }.json`
				),
				JSON.stringify( {
					domain: 'messages',
					locale_data: {
						messages: {
							'': {
								domain: 'messages',
								lang: locale,
								'plural-forms':
									po.headers[ 'Plural-Forms' ] ??
									'nplurals=2; plural=(n != 1);',
							},
							...messages,
						},
					},
				} )
			);
		}
	}
}

if ( process.argv[ 2 ] === 'compile' ) {
	compile();
} else {
	pot();
}
