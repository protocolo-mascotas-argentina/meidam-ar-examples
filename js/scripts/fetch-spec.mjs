// Clona en .meidam-ar/ el tag de MEIDAM-AR que indica package.json (meidam.tag).
// Si ya está ese tag, no hace nada. Para cambiar de versión, se cambia el tag y se vuelve a correr.
import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync, rmSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = new URL('..', import.meta.url);
const { meidam } = JSON.parse(readFileSync(new URL('package.json', root), 'utf8'));
const target = fileURLToPath(new URL('.meidam-ar/', root));

const current = () => {
  try {
    return execFileSync('git', ['-C', target, 'describe', '--tags', '--exact-match'], { encoding: 'utf8' }).trim();
  } catch {
    return null;
  }
};

if (existsSync(target) && current() === meidam.tag) {
  console.log(`MEIDAM-AR ${meidam.tag} ya está en .meidam-ar/`);
} else {
  rmSync(target, { recursive: true, force: true });
  execFileSync('git', ['-c', 'advice.detachedHead=false', 'clone', '--quiet', '--depth', '1', '--branch', meidam.tag, meidam.repository, target], { stdio: 'inherit' });
  console.log(`MEIDAM-AR ${meidam.tag} clonado en .meidam-ar/`);
}
