// Usage (from the theme folder): node deploy.mjs
// Builds the theme, then creates deploy/<timestamp>/<theme-name>.zip
import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { fileURLToPath } from 'node:url';
import AdmZip from 'adm-zip';

const themeDir = path.dirname(fileURLToPath(import.meta.url));
const themeName = path.basename(themeDir);
// Staged outside the theme: a folder can't be copied into itself
const outDir = fs.mkdtempSync(path.join(os.tmpdir(), 'theme-deploy-'));
// Local time, e.g. 2026-12-30_16-17-05 (no colons, Windows forbids them)
const now = new Date();
const pad = (n) => String(n).padStart(2, '0');
const stamp = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}_` +
    `${pad(now.getHours())}-${pad(now.getMinutes())}-${pad(now.getSeconds())}`;
const zipPath = path.join(themeDir, 'deploy', stamp, `${themeName}.zip`);

// Skipped wherever they appear
const skipAnywhere = [
    /^node_modules$/, /^\.(?!vite$)/, // keeps Vite's .vite/manifest.json
    /\.map$/, /\.(scss|sass|less|ts|tsx)$/,
    /\.log$/, /\.md$/i, /^Thumbs\.db$/,
];
// Skipped only in the theme's top folder
const skipAtRoot = [
    /^vendor$/, /^tests?$/, /^deploy$/, /^deploy\.mjs$/,
    /^package(-lock)?\.json$/, /^yarn\.lock$/, /^pnpm-lock\.yaml$/,
    /^(ts|js)config.*\.json$/,
    /\.config\.(js|cjs|mjs|ts)$/, /^gulpfile\./i, /^phpcs\.xml/, /^phpunit\.xml/,
];

// 1. Build. A failed build throws here, so nothing gets copied.
console.log('Building...');
const run = (cmd, cwd = themeDir) => execSync(cmd, { cwd, stdio: 'inherit' });
run('npm run build');
run('npm run blocks:build');

// 2. Copy what's needed
fs.cpSync(themeDir, outDir, {
    recursive: true,
    filter: (source) => {
        const rel = path.relative(themeDir, source);
        if (!rel) return true;
        const name = path.basename(source);
        if (skipAnywhere.some((r) => r.test(name))) return false;
        const atRoot = !rel.includes(path.sep);
        return !(atRoot && skipAtRoot.some((r) => r.test(name)));
    },
});

// 3. Install production PHP dependencies into the copy
run('composer install --no-dev --optimize-autoloader', outDir);
for (const file of ['composer.json', 'composer.lock']) {
    fs.rmSync(path.join(outDir, file), { force: true });
}

// 4. Zip it, with the theme folder at the top level of the archive
const zip = new AdmZip();
zip.addLocalFolder(outDir, themeName);
zip.writeZip(zipPath);
fs.rmSync(outDir, { recursive: true, force: true });

console.log(`Done. Upload this file: ${zipPath}`);