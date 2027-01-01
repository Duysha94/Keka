import js from '@eslint/js';
import globals from 'globals';
import ts from 'typescript-eslint';

export default [
  { ignores: ['themes/keka/assets/js/**', 'concepts/**', 'brand/**', 'rail/**', 'walk/**', 'tilt/**', 'drape/**', 'site/**', 'vendor/**', '.tools/**', '.wp*/**', 'node_modules/**', 'dist/**', '.claude/**', '.impeccable/**'] },
  // The theme's modules: typed, and checked with their types.
  ...ts.configs.strictTypeChecked.map(c => ({ ...c, files: ['src/js/**/*.ts'] })),
  {
    files: ['src/js/**/*.ts'],
    languageOptions: { parserOptions: { projectService: true, tsconfigRootDir: import.meta.dirname } },
    rules: {
      'no-shadow': 'off', '@typescript-eslint/no-shadow': 'error', eqeqeq: 'error',
      // A number in a style or an address is written as it is; a handler may be asynchronous: each one catches its own trouble.
      '@typescript-eslint/restrict-template-expressions': ['error', { allowNumber: true, allowNever: true }],
      '@typescript-eslint/restrict-plus-operands': ['error', { allowNumberAndString: true }],
      '@typescript-eslint/no-misused-promises': ['error', { checksVoidReturn: false }],
      '@typescript-eslint/no-confusing-void-expression': ['error', { ignoreArrowShorthand: true }],
      // "void" before a promise says that nobody waits for it, before a measure that only the asking matters.
      '@typescript-eslint/no-meaningless-void-operator': 'off',
      // Nothing of the page is taken for granted: an empty word counts as a missing one.
      '@typescript-eslint/prefer-nullish-coalescing': 'off',
      // A type of markup the caller knows is named once, by the caller.
      '@typescript-eslint/no-unnecessary-type-parameters': 'off',
    },
  },
  {
    files: ['plugins/keka-core/assets/*.js'],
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
