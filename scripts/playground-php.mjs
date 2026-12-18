// Run a PHP script with WordPress Playground's PHP runtime (no local PHP needed).
// Usage: node scripts/playground-php.mjs /repo/path/to/script.php [args...]
import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const cli = path.join(root, 'node_modules/@wp-playground/cli/wp-playground.js');

export function runPhp(args, opts = {}) {
  const r = spawnSync(process.execPath, [cli, 'php', `--mount=${root}:/repo`, '--wordpress-install-mode=do-not-attempt-installing', '--verbosity=quiet', '--', ...args], { encoding: 'utf8', stdio: opts.capture ? 'pipe' : 'inherit', timeout: 600000 });
  return r;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const r = runPhp(process.argv.slice(2));
  process.exit(r.status ?? 1);
}
