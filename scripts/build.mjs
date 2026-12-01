import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { resolvePhpCommand } from './lib/php-env.mjs';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');
const assetsOnly = process.argv.includes('--assets-only');

const SWAGGER_ASSETS = [
  'swagger-ui.css',
  'swagger-ui.css.map',
  'swagger-ui-bundle.js',
  'swagger-ui-bundle.js.map',
  'swagger-ui-standalone-preset.js',
  'swagger-ui-standalone-preset.js.map',
  'favicon-16x16.png',
  'favicon-32x32.png',
  'oauth2-redirect.html',
  'oauth2-redirect.js',
];

function syncSwaggerAssets() {
  const srcDir = path.join(rootDir, 'node_modules', 'swagger-ui-dist');
  const destDir = path.join(rootDir, 'public', 'swagger-ui');

  if (!fs.existsSync(srcDir)) {
    throw new Error('node_modules/swagger-ui-dist not found. Run npm install first.');
  }

  fs.mkdirSync(destDir, { recursive: true });

  for (const file of SWAGGER_ASSETS) {
    const srcFile = path.join(srcDir, file);
    if (fs.existsSync(srcFile)) {
      fs.copyFileSync(srcFile, path.join(destDir, file));
    }
  }

  console.log(`Synced Swagger UI assets to ${path.relative(rootDir, destDir)}`);
}

function runSpark(phpBin, phpArgsPrefix, env, sparkArgs) {
  const result = spawnSync(phpBin, [...phpArgsPrefix, 'spark', ...sparkArgs], {
    cwd: rootDir,
    env,
    stdio: 'inherit',
  });

  if (result.error) {
    throw result.error;
  }

  if (result.status !== 0) {
    process.exit(result.status ?? 1);
  }
}

syncSwaggerAssets();

if (!assetsOnly) {
  const { phpBin, phpArgsPrefix, env } = resolvePhpCommand();
  runSpark(phpBin, phpArgsPrefix, env, ['cache:clear']);
  runSpark(phpBin, phpArgsPrefix, env, ['routes']);
  console.log('Build and configuration verification completed successfully.');
}
