import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

/**
 * Resolve the real PHP executable and environment needed on Windows/Unix.
 * On Windows WinGet installs, Links\php.exe fails unless the real directory
 * containing php8ts.dll is prepended to PATH. Also enables ext-intl dynamically
 * via `-d extension=intl` only when not already loaded and the DLL/SO exists.
 */
export function resolvePhpCommand() {
  const isWin = process.platform === 'win32';
  let phpBin = process.env.PHP_BIN || '';

  if (!phpBin || !fs.existsSync(phpBin)) {
    phpBin = findPhpInPath(isWin);
  }

  if (phpBin && fs.existsSync(phpBin)) {
    try {
      phpBin = fs.realpathSync(phpBin);
    } catch {
      // Keep resolved path as-is if realpathSync fails.
    }
  } else {
    phpBin = 'php';
  }

  const env = { ...process.env };
  if (phpBin !== 'php') {
    const phpDir = path.dirname(phpBin);
    const pathKey = Object.keys(env).find((k) => k.toLowerCase() === 'path') || 'PATH';
    const currentPath = env[pathKey] || '';
    const segments = currentPath.split(path.delimiter).filter(Boolean);
    if (!segments.some((seg) => seg.toLowerCase() === phpDir.toLowerCase())) {
      env[pathKey] = [phpDir, currentPath].filter(Boolean).join(path.delimiter);
    }
  }

  const phpArgsPrefix = [];
  if (!isIntlLoaded(phpBin, env) && hasBundledIntlExtension(phpBin, isWin)) {
    phpArgsPrefix.push('-d', 'extension=intl');
  }

  return { phpBin, phpArgsPrefix, env };
}

function findPhpInPath(isWin) {
  const locator = isWin ? 'where.exe' : 'which';
  try {
    const output = execFileSync(locator, ['php'], {
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'ignore'],
    });
    const candidates = output
      .split(/\r?\n/)
      .map((line) => line.trim())
      .filter(Boolean);

    for (const candidate of candidates) {
      if (fs.existsSync(candidate)) {
        return candidate;
      }
    }
  } catch {
    // Fallback to bare `php` command.
  }

  return '';
}

function isIntlLoaded(phpBin, env) {
  try {
    const out = execFileSync(phpBin, ['-r', "echo extension_loaded('intl') ? '1' : '0';"], {
      env,
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'ignore'],
    });
    return out.trim() === '1';
  } catch {
    return false;
  }
}

function hasBundledIntlExtension(phpBin, isWin) {
  if (phpBin === 'php') {
    return false;
  }
  const phpDir = path.dirname(phpBin);
  const extCandidates = isWin
    ? [path.join(phpDir, 'ext', 'php_intl.dll')]
    : [path.join(phpDir, 'ext', 'intl.so')];

  return extCandidates.some((extPath) => fs.existsSync(extPath));
}

/**
 * Parse key=value pairs from .env without overriding process.env.
 */
export function readDotEnv(rootDir) {
  const envPath = path.join(rootDir, '.env');
  if (!fs.existsSync(envPath)) {
    return {};
  }

  const content = fs.readFileSync(envPath, 'utf8');
  const vars = {};

  for (const rawLine of content.split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith('#')) {
      continue;
    }

    const eqIndex = line.indexOf('=');
    if (eqIndex <= 0) {
      continue;
    }

    const key = line.slice(0, eqIndex).trim();
    let value = line.slice(eqIndex + 1).trim();

    if (
      (value.startsWith("'") && value.endsWith("'")) ||
      (value.startsWith('"') && value.endsWith('"'))
    ) {
      value = value.slice(1, -1);
    } else {
      const commentIdx = value.indexOf(' #');
      if (commentIdx !== -1) {
        value = value.slice(0, commentIdx).trim();
      }
    }

    vars[key] = value;
  }

  return vars;
}
