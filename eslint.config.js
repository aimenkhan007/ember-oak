import js from '@eslint/js';
import globals from 'globals';

export default [
  { ignores: ['node_modules/', '**/dist/', '**/vendor/', 'static-export/', 'test-results/', 'playwright-report/', '.lighthouse/', 'tools/'] },
  js.configs.recommended,
  {
    files: ['wordpress/**/*.js'],
    languageOptions: { ecmaVersion: 2022, sourceType: 'module', globals: { ...globals.browser } },
  },
  {
    files: ['wordpress/wp-content/plugins/eo-reservations/assets/*.js'],
    languageOptions: { sourceType: 'script' },
  },
  {
    files: ['scripts/**/*.mjs', 'playground/**/*.mjs', 'tests/**/*.js', '*.config.js'],
    languageOptions: { ecmaVersion: 2022, sourceType: 'module', globals: { ...globals.node, ...globals.browser } },
  },
];
