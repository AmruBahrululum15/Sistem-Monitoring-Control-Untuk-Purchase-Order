const { copyFileSync, mkdirSync, rmSync } = require('node:fs');
const { dirname, join, resolve } = require('node:path');

const root = resolve(__dirname, '..');
const output = join(root, 'vercel-public');
const publicAssets = [
    'logonamura.png',
    'assets/auth-company-exterior.webp',
    'assets/compat/bootstrap4.min.css',
    'assets/fonts/inter-latin.woff2',
    'assets/img/error-404-monochrome.svg',
    'css/account-requests.css',
    'css/auth.css',
    'css/styles.css',
    'css/workspace.css',
    'js/auth.js',
    'js/datatables-simple-demo.js',
    'js/scripts.js',
    'js/workspace.js',
];

rmSync(output, { recursive: true, force: true });
for (const asset of publicAssets) {
    const target = join(output, asset);
    mkdirSync(dirname(target), { recursive: true });
    copyFileSync(join(root, asset), target);
}
