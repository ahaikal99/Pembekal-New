// Salin JS aplikasi ke public/assets/js (tiada bundler diperlukan buat masa ini)
import { cpSync, mkdirSync, readdirSync } from 'node:fs';

mkdirSync('public/assets/js', { recursive: true });
for (const f of readdirSync('resources/js').filter((f) => f.endsWith('.js'))) {
  cpSync(`resources/js/${f}`, `public/assets/js/${f}`);
  console.log(`copied public/assets/js/${f}`);
}
