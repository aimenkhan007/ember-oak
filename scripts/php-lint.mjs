import { runPhp } from './playground-php.mjs';
const r = runPhp(['/repo/scripts/php-lint.php']);
process.exit(r.status ?? 1);
