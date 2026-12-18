// Start WordPress Playground CLI with the theme and both plugins mounted from this repo,
// WooCommerce installed and demo content seeded. http://127.0.0.1:9400 (PORT to change).
import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const port = process.env.PORT || '9400';
const wpc = path.join(root, 'wordpress/wp-content');
const blueprint = process.env.BLUEPRINT || path.join(root, 'playground/blueprint.local.json');
const args = [
  path.join(root, 'node_modules/@wp-playground/cli/wp-playground.js'),
  'server',
  `--port=${port}`,
  `--site-url=http://127.0.0.1:${port}`,
  '--php=8.3',
  `--mount-before-install=${wpc}/themes/ember-oak:/wordpress/wp-content/themes/ember-oak`,
  `--mount-before-install=${wpc}/plugins/eo-core:/wordpress/wp-content/plugins/eo-core`,
  `--mount-before-install=${wpc}/plugins/eo-reservations:/wordpress/wp-content/plugins/eo-reservations`,
  `--blueprint=${blueprint}`,
  ...process.argv.slice(2),
];
if (process.env.EO_WEB3FORMS_KEY) args.push('--define', 'EO_WEB3FORMS_KEY', process.env.EO_WEB3FORMS_KEY);
const child = spawn(process.execPath, args, { stdio: 'inherit', cwd: root });
const stop = () => child.kill('SIGTERM');
process.on('SIGINT', stop);
process.on('SIGTERM', stop);
child.on('exit', (code) => process.exit(code ?? 0));
