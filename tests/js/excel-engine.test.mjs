/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 *
 * The formulas the browser calculates to show their result (assets/js/school-test.js, between the fx-engine marks)
 * give what the PHP evaluator gives: both are checked against tests/fixtures/excel-formulas.json
 * (PHP: tests/Task/ExcelFormulaTest::testFixtureOfTheBrowserEngine).
 *
 * Run: npm test
 */
import {readFileSync} from 'node:fs';
import {fileURLToPath} from 'node:url';

const root = fileURLToPath(new URL('../..', import.meta.url));
const source = readFileSync(root + 'assets/js/school-test.js', 'utf8');
const part = (from, to) => {
    const a = source.indexOf(from);
    const b = source.indexOf(to, a);

    if (a < 0 || b < 0) {
        throw new Error(`"${from}" not found in school-test.js`);
    }

    return source.slice(a, b);
};

const code = [
    part('    const colName = (n) => {', '    // The table comes formatted') .split('    /* ---------- Formulas: list of functions')[0],
    part('/* fx-engine:start */', '/* fx-engine:end */'),
    part('    const fmtApply = (code, number) => {', '    // The table comes formatted'),
].join('\n');

const {fxParse, fxSheet, fxShow, fmtApply, FxError} = new Function(`${code}\nreturn {fxParse, fxSheet, fxShow, fmtApply, FxError};`)();
const fixture = JSON.parse(readFileSync(root + 'tests/fixtures/excel-formulas.json', 'utf8'));
let failed = 0;

const fail = (what, want, got) => {
    failed++;
    console.error(`FAIL ${what}\n  expected ${JSON.stringify(want)}\n  got      ${JSON.stringify(got)}`);
};

const same = (a, b) => ('number' === typeof a && 'number' === typeof b ? Math.abs(a - b) <= 1e-9 * Math.max(1, Math.abs(b)) : a === b);

for (const c of fixture.cases) {
    const cells = {};

    for (const [key, v] of Object.entries(fixture.sheets[c.cells])) {
        if (key !== c.without) {
            cells[key] = null !== v && 'object' === typeof v ? {ast: fxParse(v.formula), dr: v.dr} : v;
        }
    }

    let got;

    try {
        got = {value: fxSheet(cells).evaluate(fxParse(c.formula), c.dr)};
    } catch (e) {
        if (!(e instanceof FxError)) {
            throw e;
        }

        got = {error: e.reason};
    }

    // An unknown function: the server also suggests a name (fnmean), the browser only says that it is unknown
    const want = 'fnmean' === c.error ? {error: 'fn'} : ('error' in c ? {error: c.error} : {value: c.value});

    if (('error' in want) !== ('error' in got) || ('error' in want ? want.error !== got.error : !same(got.value, want.value))) {
        fail(`${c.formula} (${c.cells}, dr ${c.dr})`, want, got);
    }
}

for (const s of fixture.shown) {
    if (fxShow(s.v, s.code) !== s.shown) {
        fail(`show ${JSON.stringify(s.v)} as "${s.code}"`, s.shown, fxShow(s.v, s.code));
    }
}

for (const n of fixture.numberFormats) {
    if (fmtApply(n.code, n.v) !== n.shown) {
        fail(`number format ${n.code} for ${n.v}`, n.shown, fmtApply(n.code, n.v));
    }
}

console.log(`${fixture.cases.length} formulas, ${fixture.shown.length} cell formats, ${fixture.numberFormats.length} number formats: ${failed ? failed + ' failed' : 'all as on the server'}`);
process.exit(failed ? 1 : 0);
