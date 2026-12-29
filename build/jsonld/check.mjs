// Converts JSON-LD documents to RDF with contexts from local files and reports keys lost by the conversion.
// Usage: node check.mjs [directory with documents] [directory with official files]
import {existsSync} from 'node:fs';
import {readFile, readdir} from 'node:fs/promises';
import {dirname, join, resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import jsonld from 'jsonld';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const documents = resolve(process.argv[2] ?? join(root, 'tests/_output/documents'));
const official = resolve(process.argv[3] ?? join(root, 'tests/Support/Data/ofn'));

const knownLosses = {
    // schema of the standard has keys which its context does not know, and the context of "nejbližší_vývoz" is wrong
    'https://ofn.gov.cz/nádoby-na-tříděný-odpad/2022-04-19/kontexty/nádoby-na-tříděný-odpad.jsonld': [
        'invalid property: datum',
        'invalid property: datum_a_čas',
        'invalid property: otevírací_doba',
        'invalid property: vymezení',
        'invalid property: časy_vývozu',
        'relative @type reference: Časový okamžik',
        'relative object reference: undefined',
    ],
    // official examples show by this key that data may contain keys unknown to the context
    'https://ofn.gov.cz/úřední-desky/2021-07-20/kontexty/úřední-deska.jsonld': ['invalid property: odbor'],
};

// jsonld.js looks for the context of a property after the property has been redefined as a prefix in that context,
// e.g. "vstupné"; prefixes replaced by whole addresses have the same meaning
const withoutPrefixes = document => {
    const context = document['@context'];
    const prefixes = Object.entries(context).filter(([, value]) => /^https:\/\/slovník\.gov\.cz\/.*\/$/u.test(value));
    const replace = node => {
        if (typeof node === 'string') {
            const [, address] = prefixes.find(([prefix]) => node.startsWith(`${prefix}:`)) ?? [];
            return address ? address + node.slice(node.indexOf(':') + 1) : node;
        }
        if (Array.isArray(node)) {
            return node.map(replace);
        }
        return node !== null && typeof node === 'object'
            ? Object.fromEntries(Object.entries(node).map(([key, value]) => [key, replace(value)]))
            : node;
    };
    const names = new Set(prefixes.map(([prefix]) => prefix));
    return {'@context': replace(Object.fromEntries(Object.entries(context).filter(([key]) => !names.has(key))))};
};

const documentLoader = async url => {
    const {host, pathname} = new URL(url);
    const file = join(official, host, decodeURIComponent(pathname));
    if (!existsSync(file)) {
        throw new Error(`Context ${url} is missing in ${official}`);
    }
    return {contextUrl: null, documentUrl: url, document: withoutPrefixes(JSON.parse(await readFile(file, 'utf8')))};
};

const check = async file => {
    const document = JSON.parse(await readFile(file, 'utf8'));
    const known = knownLosses[document['@context']] ?? [];
    const lost = new Set();
    const eventHandler = ({event}) => {
        if (event.level === 'warning') {
            const {property, value, type, id, language} = event.details ?? {};
            const message = `${event.code}: ${property ?? type ?? id ?? language ?? JSON.stringify(value)}`;
            if (!known.includes(message)) {
                lost.add(message);
            }
        }
    };
    const quads = await jsonld.toRDF(document, {documentLoader, eventHandler});
    if (quads.length === 0) {
        lost.add('no RDF statements');
    }
    return {lost, count: quads.length};
};

const files = existsSync(documents) ? (await readdir(documents)).filter(name => name.endsWith('.jsonld')).sort() : [];
if (files.length === 0) {
    console.error(`No documents in ${documents}, run tests first`);
    process.exit(2);
}

for (const name of files) {
    try {
        const {lost, count} = await check(join(documents, name));
        console.log(`${lost.size === 0 ? 'OK  ' : 'FAIL'} ${name} (${count} statements)`);
        for (const message of lost) {
            console.log(`     ${message}`);
        }
        process.exitCode ||= lost.size === 0 ? 0 : 1;
    } catch (error) {
        console.log(`FAIL ${name}\n     ${error.message}`);
        process.exitCode = 1;
    }
}
