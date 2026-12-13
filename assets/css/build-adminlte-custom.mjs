// Builds assets/css/adminlte-custom.min.css, the theme file the layout loads, from the edited AdminLTE in
// assets/plugins/adminlte4/dist/css/adminlte.css. Run it after every change of that file:
//   node assets/css/build-adminlte-custom.mjs
// (adminlte.min.css next to it is the original release, without the SIAGA changes.)
// Needs Lightning CSS: "npm i -D lightningcss" here, or LIGHTNINGCSS_FROM=<folder of a project that has it>.
import { createRequire } from 'node:module';
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const require = createRequire(import.meta.url);
const lookIn = [here, resolve(here, '../..'), process.env.LIGHTNINGCSS_FROM || ''].filter(Boolean);
let lightning;
for (const dir of lookIn) {
    try { lightning = require(require.resolve('lightningcss', { paths: [dir] })); break; } catch { /* next */ }
}
if (!lightning) {
    console.error('lightningcss not found. Run "npm i -D lightningcss" here, or set LIGHTNINGCSS_FROM to a project that has it.');
    process.exit(1);
}

const src = resolve(here, '../plugins/adminlte4/dist/css/adminlte.css');
const out = join(here, 'adminlte-custom.min.css');
const { code, warnings } = lightning.transform({ filename: src, code: readFileSync(src), minify: true, sourceMap: false, errorRecovery: false });
for (const w of warnings) console.warn('warning:', w.message);
writeFileSync(out, code);
console.log(`${out}: ${readFileSync(src).length} -> ${code.length} bytes`);
