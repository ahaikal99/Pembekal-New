// Salin fail vendor (SweetAlert2 & font) dari node_modules ke public/assets
import { cpSync, mkdirSync } from 'node:fs';

const copies = [
  ['node_modules/sweetalert2/dist/sweetalert2.min.js', 'public/assets/vendor/sweetalert2/sweetalert2.min.js'],
  ['node_modules/sweetalert2/dist/sweetalert2.min.css', 'public/assets/vendor/sweetalert2/sweetalert2.min.css'],
  ['node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2', 'public/assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2'],
];

for (const [from, to] of copies) {
  mkdirSync(to.substring(0, to.lastIndexOf('/')), { recursive: true });
  cpSync(from, to);
  console.log(`copied ${to}`);
}
