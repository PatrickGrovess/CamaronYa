import { access } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const frontend = path.join(root, 'frontend');
try { await access(path.join(frontend, 'node_modules')); }
catch {
  const install = spawn('npm', ['install'], { cwd: frontend, stdio: 'inherit', shell: process.platform === 'win32' });
  install.on('exit', code => { if (code !== 0) process.exit(code ?? 1); });
  const code = await new Promise(resolve => install.on('close', resolve));
  if (code !== 0) process.exit(code ?? 1);
}
const dev = spawn('npm', ['run', 'dev', '--', '--host', '0.0.0.0'], { cwd: frontend, stdio: 'inherit', shell: process.platform === 'win32' });
dev.on('exit', code => process.exit(code ?? 0));
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => dev.kill(signal));
