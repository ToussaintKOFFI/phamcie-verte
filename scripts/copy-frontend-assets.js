const fs = require('node:fs');
const path = require('node:path');

const racine = path.resolve(__dirname, '..');
const modules = path.join(racine, 'node_modules');
const assets = path.join(racine, 'public', 'assets');

function copier(origine, destination) {
  fs.mkdirSync(path.dirname(destination), { recursive: true });
  fs.cpSync(origine, destination, { recursive: true });
}

copier(
  path.join(modules, 'bootstrap', 'dist', 'css', 'bootstrap.min.css'),
  path.join(assets, 'vendor', 'bootstrap', 'bootstrap.min.css')
);
copier(
  path.join(modules, 'bootstrap-icons', 'font', 'bootstrap-icons.min.css'),
  path.join(assets, 'vendor', 'bootstrap-icons', 'bootstrap-icons.min.css')
);
copier(
  path.join(modules, 'bootstrap-icons', 'font', 'fonts'),
  path.join(assets, 'vendor', 'bootstrap-icons', 'fonts')
);
copier(
  path.join(modules, 'gsap', 'dist', 'gsap.min.js'),
  path.join(assets, 'js', 'vendor', 'gsap.min.js')
);
copier(
  path.join(modules, 'gsap', 'dist', 'ScrollTrigger.min.js'),
  path.join(assets, 'js', 'vendor', 'ScrollTrigger.min.js')
);
copier(
  path.join(modules, 'chart.js', 'dist', 'chart.umd.js'),
  path.join(assets, 'js', 'vendor', 'chart.umd.js')
);
copier(
  path.join(modules, 'three', 'build', 'three.module.min.js'),
  path.join(assets, 'vendor', 'three', 'three.module.min.js')
);
copier(
  path.join(modules, 'three', 'build', 'three.core.min.js'),
  path.join(assets, 'vendor', 'three', 'three.core.min.js')
);
for (const [famille, poids] of [['inter', [400, 500, 600, 700]], ['poppins', [400, 500, 600, 700]]]) {
  for (const valeur of poids) {
    const nom = `${famille}-latin-${valeur}-normal.woff2`;
    copier(
      path.join(modules, '@fontsource', famille, 'files', nom),
      path.join(assets, 'fonts', famille, nom)
    );
  }
}
