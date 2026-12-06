/**
 * Updates a translation from the template: adds new strings and removes unused ones, keeping the existing translations.
 *
 * Usage: node scripts/i18n-init.mjs cs_CZ [translations.json]
 */
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import gettextParser from 'gettext-parser';

const [ locale, extra ] = process.argv.slice( 2 );
const file = `languages/skaut-drive-documents-${ locale }.po`;
const pot = gettextParser.po.parse(
	readFileSync( 'languages/skaut-drive-documents.pot' )
);
const old = existsSync( file )
	? gettextParser.po.parse( readFileSync( file ) )
	: { translations: {} };
const added = extra ? JSON.parse( readFileSync( extra, 'utf8' ) ) : {};

for ( const [ context, entries ] of Object.entries( pot.translations ) ) {
	for ( const [ msgid, entry ] of Object.entries( entries ) ) {
		if ( msgid === '' ) {
			continue;
		}
		// A plural has one translation per plural form, given as an array in the JSON file.
		const previous = old.translations[ context ]?.[ msgid ]?.msgstr;
		const translated =
			previous !== undefined && previous[ 0 ] !== ''
				? previous
				: [ added[ msgid ] ?? '' ].flat();
		entry.msgstr = translated;
	}
}

pot.headers = {
	...pot.headers,
	Language: locale,
	'Plural-Forms':
		locale.startsWith( 'cs' ) || locale.startsWith( 'sk' )
			? 'nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;'
			: 'nplurals=2; plural=(n != 1);',
};
writeFileSync( file, gettextParser.po.compile( pot ) );

const missing = Object.values( pot.translations )
	.flatMap( ( entries ) => Object.values( entries ) )
	.filter( ( entry ) => entry.msgid !== '' && entry.msgstr[ 0 ] === '' );
process.stdout.write(
	[
		`${ file }: ${ missing.length } untranslated`,
		...missing.map( ( entry ) => '  ' + entry.msgid ),
	].join( '\n' ) + '\n'
);
