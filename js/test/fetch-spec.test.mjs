import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { copyFileSync, existsSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { pathToFileURL } from 'node:url';
import test from 'node:test';

test('clona la especificación en un checkout con espacios, # y acentos', (t) => {
  const root = mkdtempSync(join(tmpdir(), 'meidam-fetch-'));
  t.after(() => rmSync(root, { recursive: true, force: true }));
  const upstream = join(root, 'fixture');
  const checkout = join(root, 'MEIDAM AR #1 á');
  const scripts = join(checkout, 'scripts');
  mkdirSync(upstream);
  mkdirSync(scripts, { recursive: true });
  const git = (...args) => execFileSync('git', ['-C', upstream, ...args], { encoding: 'utf8' });
  git('init', '--quiet');
  git('-c', 'user.name=MEIDAM Test', '-c', 'user.email=test@example.invalid',
    '-c', 'commit.gpgsign=false', 'commit', '--quiet', '--allow-empty', '-m', 'fixture');
  git('-c', 'tag.gpgSign=false', 'tag', 'v0.3.0');
  const script = join(scripts, 'fetch-spec.mjs');
  copyFileSync(new URL('../scripts/fetch-spec.mjs', import.meta.url), script);
  writeFileSync(join(checkout, 'package.json'),
    JSON.stringify({ meidam: { repository: pathToFileURL(upstream).href, tag: 'v0.3.0' } }));
  const run = () => execFileSync(process.execPath, [script], { encoding: 'utf8' });
  run();
  assert.equal(existsSync(join(checkout, '.meidam-ar', '.git')), true);
  assert.match(run(), /ya está/);
});
