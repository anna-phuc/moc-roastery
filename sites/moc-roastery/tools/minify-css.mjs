// Minify the child theme stylesheet (T25): assets/css/main.css -> assets/css/main.min.css.
// No dependencies (Node 18+). Run from the project root after editing main.css:
//   node sites/moc-roastery/tools/minify-css.mjs
// The theme loads main.min.css only when it is at least as new as main.css and SCRIPT_DEBUG is off
// (moc_child_stylesheet() in functions.php), so a stale minified file is never served.
// Same conservative minifier as sites/xe-dich-journal/tools/minify-css.mjs.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const dir = path.join(here, '..', 'wp-content', 'themes', 'moc-child', 'assets', 'css');

// Conservative: drop comments, collapse whitespace (strings kept as they are), trim around { } ; , and drop the last ; of a block.
// Spaces around : + - > ~ / are kept (selectors such as `.a :focus` and calc() depend on them).
function minify(css) {
  const strings = [];
  // Comments first (an apostrophe in a comment must not start a "string"), then protect strings.
  let out = css
    .replace(/\/\*[\s\S]*?\*\//g, '')
    .replace(/"(?:[^"\\\n]|\\.)*"|'(?:[^'\\\n]|\\.)*'/g, (m) => `\u0000${strings.push(m) - 1}\u0000`);
  out = out
    .replace(/\s+/g, ' ')
    .replace(/\s*([{};,])\s*/g, '$1')
    .replace(/;}/g, '}')
    .trim();
  return out.replace(/\u0000(\d+)\u0000/g, (_, i) => strings[Number(i)]) + '\n';
}

for (const name of ['main']) {
  const src = path.join(dir, `${name}.css`);
  const dest = path.join(dir, `${name}.min.css`);
  const css = fs.readFileSync(src, 'utf8');
  const min = minify(css);
  fs.writeFileSync(dest, min);
  console.log(`${name}.css ${Buffer.byteLength(css)} B -> ${name}.min.css ${Buffer.byteLength(min)} B`);
}
