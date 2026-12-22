import js from '@eslint/js';
import globals from 'globals';

export default [
  { ignores: ['**/*.min.js', 'concepts/**', 'brand/**', 'rail/**', 'walk/**', 'tilt/**', 'drape/**', 'site/**', 'vendor/**', '.tools/**', '.wp*/**', 'node_modules/**', 'dist/**', '.claude/**', '.impeccable/**'] },
  {
    files: ['themes/keka/assets/js/*.js', 'plugins/keka-core/assets/*.js'],
    ...js.configs.recommended,
    languageOptions: { ecmaVersion: 2023, sourceType: 'script', globals: { ...globals.browser, wp: 'readonly', jQuery: 'readonly' } },
    rules: { ...js.configs.recommended.rules, 'no-shadow': 'error', 'no-var': 'error', eqeqeq: 'error', 'prefer-const': ['error', { destructuring: 'all' }] },
  },
  {
    files: ['dev/*.js', 'dev/*.mjs', 'eslint.config.mjs'],
    ...js.configs.recommended,
    languageOptions: { ecmaVersion: 2023, globals: { ...globals.node, ...globals.browser, wp: 'readonly' } },
  },
];
