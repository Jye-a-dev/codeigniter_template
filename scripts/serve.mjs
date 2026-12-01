import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { readDotEnv, resolvePhpCommand } from './lib/php-env.mjs';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');

const dotEnv = readDotEnv(rootDir);
const rawPort = process.env.PORT ?? dotEnv.PORT ?? '3000';
const port = Number.parseInt(rawPort, 10);

if (!Number.isInteger(port) || port < 1 || port > 65535) {
  console.error(`Invalid PORT value "${rawPort}". Expected integer between 1 and 65535.`);
  process.exit(1);
}

const { phpBin, phpArgsPrefix, env } = resolvePhpCommand();
const serverEnv = {
  ...env,
  PORT: String(port),
  CI_PHP_ENABLE_INTL: phpArgsPrefix.includes('extension=intl') ? '1' : '0',
};

console.log(`Starting CodeIgniter 4 server on http://0.0.0.0:${port} ...`);

const child = spawn(
  phpBin,
  [...phpArgsPrefix, 'spark', 'serve', '--host', '0.0.0.0', '--port', String(port)],
  {
    cwd: rootDir,
    env: serverEnv,
    stdio: 'inherit',
  },
);

const shutdown = (signal) => {
  if (!child.killed) {
    child.kill(signal);
  }
};

process.on('SIGINT', () => shutdown('SIGINT'));
process.on('SIGTERM', () => shutdown('SIGTERM'));

child.on('error', (error) => {
  console.error(`Failed to start server: ${error.message}`);
  process.exit(1);
});

child.on('exit', (code, signal) => {
  if (signal) {
    process.exit(0);
  }
  process.exit(code ?? 0);
});
