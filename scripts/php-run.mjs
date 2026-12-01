import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { resolvePhpCommand } from './lib/php-env.mjs';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');
const args = process.argv.slice(2);

if (args.length === 0) {
  console.error('Usage: node scripts/php-run.mjs <php-args...>');
  process.exit(1);
}

const { phpBin, phpArgsPrefix, env } = resolvePhpCommand();
const child = spawn(phpBin, [...phpArgsPrefix, ...args], {
  cwd: rootDir,
  env,
  stdio: 'inherit',
});

child.on('error', (error) => {
  console.error(`Failed to start PHP (${phpBin}): ${error.message}`);
  process.exit(1);
});

child.on('exit', (code, signal) => {
  if (signal) {
    process.kill(process.pid, signal);
    return;
  }
  process.exit(code ?? 1);
});
