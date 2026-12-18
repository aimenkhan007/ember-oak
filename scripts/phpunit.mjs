// PHPUnit for both plugins (pure PHP, no WordPress) through Playground's PHP 8.3.
// Installs Composer dev dependencies on first run.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { runPhp } from './playground-php.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const composer = path.join(root, 'tools/composer.phar');
if (!fs.existsSync(composer)) {
  fs.mkdirSync(path.dirname(composer), { recursive: true });
  execFileSync('curl', ['-sSL', '-o', composer, 'https://getcomposer.org/download/latest-stable/composer.phar']);
}
let failed = 0;
for (const plugin of ['eo-reservations', 'eo-core']) {
  const dir = `/repo/wordpress/wp-content/plugins/${plugin}`;
  if (!fs.existsSync(path.join(root, `wordpress/wp-content/plugins/${plugin}/vendor/bin/phpunit`))) {
    runPhp(['/repo/tools/composer.phar', `--working-dir=${dir}`, 'install', '--no-interaction', '--no-progress', '-q']);
  }
  console.log(`\n== ${plugin} ==`);
  const r = runPhp([`${dir}/vendor/bin/phpunit`, '-c', `${dir}/phpunit.xml.dist`, '--testdox', ...process.argv.slice(2)]);
  if (r.status !== 0) failed++;
}
process.exit(failed ? 1 : 0);
