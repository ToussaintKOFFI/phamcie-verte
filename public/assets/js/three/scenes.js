import * as THREE from '../../vendor/three/three.module.min.js';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const mobile = window.matchMedia('(max-width: 700px)').matches;
const activeScenes = new Set();

function creerGeometrieFeuille() {
  const positions = [];
  const couleurs = [];
  const indices = [];
  const base = new THREE.Color('#39764c');
  const pointe = new THREE.Color('#c3d890');
  const segmentsLongueur = 28;
  const segmentsLargeur = 10;

  for (let ligne = 0; ligne <= segmentsLongueur; ligne += 1) {
    const v = ligne / segmentsLongueur;
    const demiLargeur = Math.pow(Math.sin(Math.PI * v), 0.82) * 0.47;
    const couleur = base.clone().lerp(pointe, v * 0.78);

    for (let colonne = 0; colonne <= segmentsLargeur; colonne += 1) {
      const u = (colonne / segmentsLargeur) * 2 - 1;
      const nervure = (1 - u * u) * 0.12 * Math.sin(Math.PI * v);
      positions.push(
        u * demiLargeur,
        v * 1.7,
        nervure + Math.sin(v * Math.PI * 4) * Math.abs(u) * 0.018
      );
      couleurs.push(couleur.r, couleur.g, couleur.b);

      if (ligne < segmentsLongueur && colonne < segmentsLargeur) {
        const index = ligne * (segmentsLargeur + 1) + colonne;
        indices.push(index, index + segmentsLargeur + 1, index + 1);
        indices.push(index + 1, index + segmentsLargeur + 1, index + segmentsLargeur + 2);
      }
    }
  }

  const geometrie = new THREE.BufferGeometry();
  geometrie.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  geometrie.setAttribute('color', new THREE.Float32BufferAttribute(couleurs, 3));
  geometrie.setIndex(indices);
  geometrie.computeVertexNormals();

  return geometrie;
}

function creerGeometrieNervures() {
  const positions = [];
  const segments = 8;

  for (let index = 1; index <= 8; index += 1) {
    const v = index / 9;
    const largeur = Math.pow(Math.sin(Math.PI * v), 0.82) * 0.47;
    positions.push(0, v * 1.7, 0.13 * Math.sin(Math.PI * v));

    for (const cote of [-1, 1]) {
      positions.push(cote * largeur * 0.84, v * 1.7 + 0.12, 0.025);
      positions.push(0, v * 1.7, 0.13 * Math.sin(Math.PI * v));
      positions.push(cote * largeur * 0.84, v * 1.7 + 0.12, 0.025);
    }
  }

  const geometrie = new THREE.BufferGeometry();
  geometrie.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  return geometrie;
}

function ajouterFeuille(parent, geometrie, nervures, materiau, materiauNervure, position, angle, echelle) {
  const groupe = new THREE.Group();
  groupe.position.copy(position);
  groupe.rotation.set(angle.x, angle.y, angle.z);
  groupe.scale.setScalar(echelle);

  const limbe = new THREE.Mesh(geometrie, materiau);
  limbe.castShadow = true;
  limbe.receiveShadow = true;
  groupe.add(limbe);

  const veines = new THREE.LineSegments(nervures, materiauNervure);
  groupe.add(veines);
  parent.add(groupe);

  return groupe;
}

function ajouterPlante(parent, ressources, options = {}) {
  const { geometriqueFeuille, geometrieNervures, materiauFeuille, materiauNervure, materiauTige } = ressources;
  const groupe = new THREE.Group();
  groupe.position.set(options.x ?? 0, options.y ?? 0, options.z ?? 0);
  groupe.scale.setScalar(options.echelle ?? 1);
  groupe.rotation.y = options.rotation ?? 0;

  const hauteur = options.hauteur ?? 3.6;
  const courbe = new THREE.CatmullRomCurve3([
    new THREE.Vector3(0, 0, 0),
    new THREE.Vector3(-0.2, hauteur * 0.33, 0.04),
    new THREE.Vector3(0.18, hauteur * 0.68, -0.02),
    new THREE.Vector3(0, hauteur, 0)
  ]);
  const tige = new THREE.Mesh(new THREE.TubeGeometry(courbe, 48, 0.018, 8, false), materiauTige);
  tige.castShadow = true;
  groupe.add(tige);

  const nombrePaires = mobile ? 4 : 7;
  for (let index = 0; index < nombrePaires; index += 1) {
    const progression = 0.16 + (index / nombrePaires) * 0.68;
    const point = courbe.getPointAt(progression);
    const taille = (0.62 + Math.sin((index / nombrePaires) * Math.PI) * 0.42) * (options.echelleFeuille ?? 1);
    const rotationX = (index % 2 === 0 ? 1 : -1) * 0.16;
    const gauche = ajouterFeuille(
      groupe,
      geometriqueFeuille,
      geometrieNervures,
      materiauFeuille,
      materiauNervure,
      point.clone(),
      new THREE.Euler(rotationX, -0.24, 2.35),
      taille
    );
    const droite = ajouterFeuille(
      groupe,
      geometriqueFeuille,
      geometrieNervures,
      materiauFeuille,
      materiauNervure,
      point.clone(),
      new THREE.Euler(-rotationX, 0.28, 0.78),
      taille * 0.9
    );
    gauche.userData.phase = index * 0.4;
    droite.userData.phase = index * 0.4 + 0.2;
  }

  const bourgeon = new THREE.Mesh(
    new THREE.SphereGeometry(0.075, 16, 12),
    new THREE.MeshPhysicalMaterial({ color: '#c6a64b', roughness: 0.32, metalness: 0.28 })
  );
  bourgeon.position.set(0, hauteur, 0);
  bourgeon.castShadow = true;
  groupe.add(bourgeon);
  parent.add(groupe);

  return groupe;
}

function ajouterLivre(parent, options = {}) {
  const groupe = new THREE.Group();
  groupe.position.set(options.x ?? 0, options.y ?? 0, options.z ?? 0);
  groupe.rotation.set(options.rotationX ?? -0.18, options.rotationY ?? 0, options.rotationZ ?? 0);
  groupe.scale.setScalar(options.echelle ?? 1);

  const couverture = new THREE.MeshStandardMaterial({ color: options.couleur ?? '#315d42', roughness: 0.7 });
  const pages = new THREE.MeshStandardMaterial({ color: '#efe9d8', roughness: 0.9 });
  const dorure = new THREE.MeshStandardMaterial({ color: '#c6a64b', roughness: 0.45, metalness: 0.5 });
  const blocPages = new THREE.Mesh(new THREE.BoxGeometry(1.04, 1.48, 0.22), pages);
  blocPages.castShadow = true;
  groupe.add(blocPages);

  for (const profondeur of [-0.14, 0.14]) {
    const plat = new THREE.Mesh(new THREE.BoxGeometry(1.16, 1.62, 0.045), couverture);
    plat.position.z = profondeur;
    plat.castShadow = true;
    groupe.add(plat);
  }

  const dos = new THREE.Mesh(new THREE.BoxGeometry(0.16, 1.62, 0.32), couverture);
  dos.position.x = -0.5;
  dos.castShadow = true;
  groupe.add(dos);

  for (const x of [-0.45, 0.45]) {
    const trait = new THREE.Mesh(new THREE.BoxGeometry(0.012, 1.3, 0.012), dorure);
    trait.position.set(x, 0, 0.17);
    groupe.add(trait);
  }
  for (const y of [-0.64, 0.64]) {
    const trait = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.012, 0.012), dorure);
    trait.position.set(0, y, 0.17);
    groupe.add(trait);
  }
  for (const y of [0.34, 0.26, -0.38]) {
    const trait = new THREE.Mesh(new THREE.BoxGeometry(0.38, 0.016, 0.012), dorure);
    trait.position.set(0, y, 0.17);
    groupe.add(trait);
  }

  parent.add(groupe);
  return groupe;
}

function ajouterFlacon(parent, options = {}) {
  const groupe = new THREE.Group();
  groupe.position.set(options.x ?? 0, options.y ?? 0, options.z ?? 0);
  groupe.scale.setScalar(options.echelle ?? 1);

  const profil = [
    new THREE.Vector2(0, 0),
    new THREE.Vector2(0.32, 0),
    new THREE.Vector2(0.38, 0.1),
    new THREE.Vector2(0.38, 0.62),
    new THREE.Vector2(0.31, 0.76),
    new THREE.Vector2(0.16, 0.84),
    new THREE.Vector2(0.14, 1.02),
    new THREE.Vector2(0, 1.02)
  ];
  const verre = new THREE.MeshPhysicalMaterial({
    color: '#d9e6ce',
    roughness: 0.18,
    metalness: 0.02,
    transparent: true,
    opacity: 0.48,
    side: THREE.DoubleSide
  });
  const flacon = new THREE.Mesh(new THREE.LatheGeometry(profil, 32), verre);
  flacon.castShadow = true;
  flacon.receiveShadow = true;
  groupe.add(flacon);

  const liquide = new THREE.Mesh(
    new THREE.LatheGeometry([
      new THREE.Vector2(0, 0.08),
      new THREE.Vector2(0.33, 0.08),
      new THREE.Vector2(0.34, 0.42),
      new THREE.Vector2(0, 0.42)
    ], 32),
    new THREE.MeshPhysicalMaterial({ color: '#bd9e52', roughness: 0.3, transparent: true, opacity: 0.82 })
  );
  groupe.add(liquide);

  const col = new THREE.Mesh(
    new THREE.CylinderGeometry(0.14, 0.14, 0.16, 24),
    new THREE.MeshStandardMaterial({ color: '#6f5430', roughness: 0.5, metalness: 0.16 })
  );
  col.position.y = 1.06;
  col.castShadow = true;
  groupe.add(col);
  parent.add(groupe);
  return groupe;
}

function ajouterParticules(scene, nombre) {
  const positions = new Float32Array(nombre * 3);
  const phases = new Float32Array(nombre);

  for (let index = 0; index < nombre; index += 1) {
    positions[index * 3] = (Math.random() - 0.5) * 10;
    positions[index * 3 + 1] = Math.random() * 6 - 1;
    positions[index * 3 + 2] = (Math.random() - 0.5) * 4;
    phases[index] = Math.random() * Math.PI * 2;
  }

  const geometrie = new THREE.BufferGeometry();
  geometrie.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  geometrie.userData.phases = phases;
  geometrie.userData.positionsInitiales = positions.slice();
  const materiau = new THREE.PointsMaterial({
    color: '#d9dfaa',
    size: mobile ? 0.025 : 0.035,
    transparent: true,
    opacity: 0.7,
    sizeAttenuation: true,
    depthWrite: false
  });
  const particules = new THREE.Points(geometrie, materiau);
  scene.add(particules);
  return particules;
}

function creerScene(element) {
  const racine = element.closest('[data-three-root]') || element.parentElement;
  const type = element.dataset.threeScene || 'home-hero';
  const scene = new THREE.Scene();
  const sceneClaire = type === 'pharmacy-story' || type === 'pharmacy-values';
  scene.fog = new THREE.FogExp2(sceneClaire ? '#f7f8f2' : '#104a32', 0.035);

  const cibleCameraX = type === 'home-hero' ? 1.5 : 0;
  const positionCameraX = type === 'home-hero' ? 1.75 : type === 'pharmacy-story' ? 0 : 0.25;
  const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 50);
  camera.position.set(positionCameraX, 2.3, 10.6);
  const cibleCamera = new THREE.Vector3(cibleCameraX, 1.7, 0);
  camera.lookAt(cibleCamera);

  const renderer = new THREE.WebGLRenderer({
    alpha: true,
    antialias: !mobile,
    powerPreference: 'low-power',
    failIfMajorPerformanceCaveat: false
  });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1 : 1.5));
  renderer.setClearColor(0x000000, 0);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  renderer.shadowMap.enabled = !mobile;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.domElement.className = 'three-canvas';
  renderer.domElement.setAttribute('aria-hidden', 'true');
  element.appendChild(renderer.domElement);

  scene.add(new THREE.HemisphereLight('#e5f1d8', '#173d2b', 2.05));
  const soleil = new THREE.DirectionalLight('#fff4d8', 3.1);
  soleil.position.set(-3.5, 7, 5);
  soleil.castShadow = !mobile;
  soleil.shadow.mapSize.set(768, 768);
  soleil.shadow.camera.near = 0.5;
  soleil.shadow.camera.far = 18;
  soleil.shadow.bias = -0.00015;
  scene.add(soleil);

  const remplissage = new THREE.PointLight('#93bd79', 1.2, 12);
  remplissage.position.set(4, 2, 4);
  scene.add(remplissage);

  const geometrieFeuille = creerGeometrieFeuille();
  const geometrieNervures = creerGeometrieNervures();
  const ressources = {
    geometriqueFeuille: geometrieFeuille,
    geometrieNervures,
    materiauFeuille: new THREE.MeshPhysicalMaterial({
      vertexColors: true,
      roughness: 0.42,
      metalness: 0.02,
      clearcoat: 0.18,
      side: THREE.DoubleSide
    }),
    materiauNervure: new THREE.LineBasicMaterial({ color: '#c2d49a', transparent: true, opacity: 0.56 }),
    materiauTige: new THREE.MeshStandardMaterial({ color: '#567b46', roughness: 0.7 })
  };
  const composition = new THREE.Group();
  scene.add(composition);
  const parallaxe = new THREE.Group();
  composition.add(parallaxe);
  const objetsNarratifs = [];

  if (type === 'pharmacy-story') {
    for (const [index, x] of [-3.1, 0, 3.1].entries()) {
      ajouterPlante(parallaxe, ressources, {
        x,
        y: -0.8,
        z: index % 2 ? -0.2 : 0.25,
        echelle: mobile ? 0.62 : 0.82,
        hauteur: 3.2,
        rotation: (index - 1) * 0.28
      });
    }
  } else {
    const heroAccueil = type === 'home-hero';
    const sceneClient = type === 'client-dashboard';
    const sceneBibliotheque = type === 'home-library';
    const principale = sceneClient
      ? (mobile ? 1.1 : 3.2)
      : heroAccueil ? 2.5 : type === 'home-botanical' || type === 'shop-catalogue' ? 2.9 : 2.7;
    if (!sceneBibliotheque) {
      ajouterPlante(parallaxe, ressources, {
        x: mobile ? 1.15 : principale,
        y: -0.72,
        z: 0,
        echelle: sceneClient
          ? (mobile ? 0.4 : 0.48)
          : type === 'home-news'
            ? (mobile ? 0.4 : 0.62)
            : mobile ? 0.75 : heroAccueil ? 1.1 : 1.05,
        hauteur: 4.1
      });
    }
    if (!sceneClient && !sceneBibliotheque && type !== 'home-news') {
      ajouterPlante(parallaxe, ressources, {
        x: mobile ? -1.2 : principale + (heroAccueil ? 1.3 : 1.65),
        y: -0.9,
        z: -0.8,
        echelle: mobile ? 0.48 : 0.68,
        hauteur: 3.3,
        rotation: -0.35
      });
    }

    if (type === 'shop-catalogue') {
      const flacon = ajouterFlacon(parallaxe, {
        x: mobile ? 0.55 : 4.1,
        y: -0.92,
        z: 0.65,
        echelle: mobile ? 0.62 : 0.92
      });
      objetsNarratifs.push({ objet: flacon, rotationY: flacon.rotation.y + 0.72 });
    }

    if (['home-academy', 'home-library', 'home-news'].includes(type)) {
      const pile = new THREE.Group();
      pile.position.set(
        mobile ? 0.35 : sceneBibliotheque ? 4 : 3.35,
        sceneBibliotheque ? (mobile ? 0.3 : 1.35) : -0.56,
        0.45
      );
      const livrePrincipal = ajouterLivre(pile, {
        echelle: sceneBibliotheque ? (mobile ? 0.88 : 1.12) : mobile ? 0.68 : 0.86,
        couleur: type === 'home-news' ? '#765f3d' : '#315d42',
        rotationZ: -0.12
      });
      if (type === 'home-library') {
        ajouterLivre(pile, {
          x: -0.1,
          y: -0.84,
          z: -0.18,
          echelle: mobile ? 0.62 : 0.78,
          couleur: '#8a6345',
          rotationZ: 0.08
        });
      }
      parallaxe.add(pile);
      objetsNarratifs.push({ objet: pile, rotationY: pile.rotation.y + 0.38 });
      if (type === 'home-academy') {
        objetsNarratifs.push({ objet: livrePrincipal, rotationZ: livrePrincipal.rotation.z + 0.08 });
      }
    }
  }

  const halo = new THREE.Mesh(
    new THREE.TorusGeometry(type === 'pharmacy-hero' ? 2.1 : 2.5, 0.012, 8, 100),
    new THREE.MeshStandardMaterial({ color: '#c6a64b', roughness: 0.4, metalness: 0.55, transparent: true, opacity: 0.65 })
  );
  halo.position.set(mobile ? 0.2 : 2.9, 1.7, -1.2);
  halo.rotation.set(0.72, 0.18, -0.22);
  parallaxe.add(halo);

  const particules = ajouterParticules(scene, mobile ? 150 : 520);
  const mouvementSouris = new THREE.Vector2();
  const horloge = new THREE.Clock();
  const ressourcesAnimees = [];
  parallaxe.traverse((objet) => {
    if (objet.userData.phase !== undefined) {
      ressourcesAnimees.push({ feuille: objet, rotationInitiale: objet.rotation.z });
    }
  });

  let visible = false;
  let detruit = false;
  let animationFrame = 0;
  let scrollAnimation = null;
  let scrollMedia = null;
  let observerVisibilite = null;
  let resizeObserver = null;

  const redimensionner = () => {
    const largeur = Math.max(1, element.clientWidth);
    const hauteur = Math.max(1, element.clientHeight);
    camera.aspect = largeur / hauteur;
    camera.updateProjectionMatrix();
    renderer.setSize(largeur, hauteur, false);
  };

  const afficherScene = () => {
    if (detruit || !visible || document.hidden) return;
    animationFrame = window.requestAnimationFrame(afficherScene);
    const temps = horloge.getElapsedTime();
    camera.lookAt(cibleCamera);
    parallaxe.rotation.y += (mouvementSouris.x * 0.055 - parallaxe.rotation.y) * 0.025;
    parallaxe.rotation.x += (mouvementSouris.y * 0.035 - parallaxe.rotation.x) * 0.025;

    if (!reducedMotion) {
      for (const { feuille, rotationInitiale } of ressourcesAnimees) {
        feuille.rotation.z = rotationInitiale + Math.sin(temps * 0.6 + feuille.userData.phase) * 0.018;
      }
      halo.rotation.z = Math.sin(temps * 0.14) * 0.08;
      const attribut = particules.geometry.getAttribute('position');
      const phases = particules.geometry.userData.phases;
      const positionsInitiales = particules.geometry.userData.positionsInitiales;
      for (let index = 0; index < phases.length; index += 1) {
        const indexY = index * 3 + 1;
        attribut.array[indexY] = positionsInitiales[indexY] + Math.sin(temps * 0.25 + phases[index]) * 0.12;
      }
      attribut.needsUpdate = true;
    }

    renderer.render(scene, camera);
  };

  const demarrer = () => {
    if (visible || detruit) return;
    visible = true;
    horloge.start();
    afficherScene();
  };

  const arreter = () => {
    visible = false;
    window.cancelAnimationFrame(animationFrame);
  };

  const suivreSouris = (event) => {
    const rectangle = racine.getBoundingClientRect();
    mouvementSouris.set(
      ((event.clientX - rectangle.left) / rectangle.width) * 2 - 1,
      ((event.clientY - rectangle.top) / rectangle.height) * 2 - 1
    );
  };

  const scrollTrigger = window.ScrollTrigger;
  const gsap = window.gsap;
  if (!reducedMotion && gsap && scrollTrigger) {
    gsap.registerPlugin(scrollTrigger);
    const profils = {
      'home-hero': { camera: { x: 1.05, y: 2.45, z: 8.55 }, focus: { x: 0.95, y: 1.75, z: 0 }, composition: { x: -0.08, y: 0.68 }, parallax: { z: 0.14 }, halo: { y: 0.7 }, scrub: 0.65 },
      'home-botanical': { camera: { x: -0.42, y: 2.05, z: 9.2 }, focus: { x: -0.25, y: 1.52, z: 0 }, composition: { x: 0.11, y: -0.52 }, parallax: { z: -0.1 }, halo: { y: -0.48 }, scrub: 0.9 },
      'home-academy': { camera: { x: -0.3, y: 2.55, z: 9.1 }, focus: { x: 0.2, y: 1.45, z: 0 }, composition: { x: -0.12, y: 0.48 }, parallax: { z: 0.08 }, halo: { y: 0.45 }, scrub: 0.85 },
      'home-library': { camera: { x: 0.55, y: 2.05, z: 8.7 }, focus: { x: 0.45, y: 1.4, z: 0 }, composition: { x: 0.08, y: -0.62 }, parallax: { z: -0.08 }, halo: { y: -0.36 }, scrub: 1 },
      'home-news': { camera: { x: -0.38, y: 2.3, z: 9.05 }, focus: { x: -0.2, y: 1.48, z: 0 }, composition: { x: 0.1, y: 0.5 }, parallax: { z: 0.1 }, halo: { y: 0.52 }, scrub: 0.85 },
      'shop-catalogue': { camera: { x: -0.15, y: 2.1, z: 8.9 }, focus: { x: 0.5, y: 1.5, z: 0 }, composition: { x: -0.08, y: 0.62 }, parallax: { z: 0.06 }, halo: { y: 0.4 }, scrub: 0.8 },
      'client-dashboard': { camera: { x: 0.55, y: 2.25, z: 9.7 }, focus: { x: 0.6, y: 1.55, z: 0 }, composition: { x: -0.05, y: 0.35 }, parallax: { z: 0.04 }, halo: { y: 0.25 }, scrub: 1 },
      'pharmacy-hero': { camera: { x: -0.48, y: 2.15, z: 8.6 }, focus: { x: -0.2, y: 1.6, z: 0 }, composition: { x: 0.08, y: -0.62 }, parallax: { z: -0.12 }, halo: { y: -0.55 }, scrub: 0.7 },
      'pharmacy-story': { camera: { x: 0.65, y: 2.05, z: 9.3 }, focus: { x: 0.25, y: 1.55, z: 0 }, composition: { x: -0.08, y: 0.58 }, parallax: { z: 0.14 }, halo: { y: 0.5 }, scrub: 1 },
      'pharmacy-vision': { camera: { x: -0.4, y: 2.4, z: 8.95 }, focus: { x: -0.2, y: 1.7, z: 0 }, composition: { x: 0.12, y: -0.48 }, parallax: { z: -0.08 }, halo: { y: -0.42 }, scrub: 0.85 },
      'pharmacy-values': { camera: { x: 0.42, y: 2.15, z: 9.2 }, focus: { x: 0.15, y: 1.6, z: 0 }, composition: { x: -0.08, y: 0.48 }, parallax: { z: 0.09 }, halo: { y: 0.45 }, scrub: 0.9 },
      'footer': { camera: { x: -0.25, y: 2.2, z: 9.6 }, focus: { x: -0.15, y: 1.55, z: 0 }, composition: { x: 0.08, y: 0.42 }, parallax: { z: 0.1 }, halo: { y: 0.38 }, scrub: 1 }
    };
    const profil = profils[type] || profils['home-botanical'];
    scrollMedia = gsap.matchMedia();
    scrollMedia.add({
      desktop: '(min-width: 901px)',
      compact: '(max-width: 900px)'
    }, (context) => {
      const epingler = Boolean(context.conditions.desktop && racine.hasAttribute('data-three-pin'));
      const timeline = gsap.timeline({
        scrollTrigger: {
          trigger: racine,
          start: epingler ? 'top top' : 'top 78%',
          end: epingler ? '+=95%' : 'bottom 22%',
          scrub: profil.scrub,
          pin: epingler ? racine : false,
          pinSpacing: epingler,
          anticipatePin: epingler ? 1 : 0,
          invalidateOnRefresh: true
        }
      });
      timeline
        .to(camera.position, { ...profil.camera, ease: 'none' }, 0)
        .to(cibleCamera, { ...profil.focus, ease: 'none' }, 0)
        .to(composition.rotation, { ...profil.composition, ease: 'none' }, 0)
        .to(parallaxe.rotation, { ...profil.parallax, ease: 'none' }, 0)
        .to(halo.rotation, { ...profil.halo, ease: 'none' }, 0.18);
      for (const objet of objetsNarratifs) {
        timeline.to(objet.objet.rotation, {
          ...(objet.rotationY !== undefined ? { y: objet.rotationY } : {}),
          ...(objet.rotationZ !== undefined ? { z: objet.rotationZ } : {}),
          ease: 'none'
        }, 0.28);
      }
      scrollAnimation = timeline;
      return () => {
        timeline.scrollTrigger?.kill();
        timeline.kill();
      };
    });
  }

  if (!reducedMotion) racine.addEventListener('pointermove', suivreSouris, { passive: true });
  resizeObserver = new ResizeObserver(redimensionner);
  resizeObserver.observe(element);
  observerVisibilite = new IntersectionObserver((entrees) => {
    const entree = entrees[0];
    if (!entree) return;
    if (entree.isIntersecting) demarrer();
    else arreter();
  }, { rootMargin: '120px 0px' });
  observerVisibilite.observe(racine);

  const changementVisibilite = () => {
    if (document.hidden) arreter();
    else if (racine.getBoundingClientRect().bottom > 0 && racine.getBoundingClientRect().top < window.innerHeight) demarrer();
  };
  document.addEventListener('visibilitychange', changementVisibilite);

  const perteContexte = (event) => {
    event.preventDefault();
    arreter();
    racine.dataset.sceneStatus = 'fallback';
    racine.removeAttribute('data-scene-ready');
    console.warn('Le contexte WebGL a été interrompu ; la composition statique est conservée.');
  };
  renderer.domElement.addEventListener('webglcontextlost', perteContexte, false);

  const sceneActive = {
    destroy() {
      if (detruit) return;
      detruit = true;
      arreter();
      observerVisibilite?.disconnect();
      resizeObserver?.disconnect();
      document.removeEventListener('visibilitychange', changementVisibilite);
      racine.removeEventListener('pointermove', suivreSouris);
      renderer.domElement.removeEventListener('webglcontextlost', perteContexte);
      scrollMedia?.revert();
      scrollAnimation?.scrollTrigger?.kill();
      scrollAnimation?.kill();
      scene.traverse((objet) => {
        objet.geometry?.dispose();
        if (Array.isArray(objet.material)) objet.material.forEach((materiau) => materiau.dispose());
        else objet.material?.dispose();
      });
      renderer.dispose();
      renderer.domElement.remove();
      racine.removeAttribute('data-scene-ready');
    }
  };

  activeScenes.add(sceneActive);
  redimensionner();
  renderer.render(scene, camera);
  racine.dataset.sceneReady = 'true';
  racine.dataset.sceneStatus = 'ready';
  const limites = racine.getBoundingClientRect();
  if (!document.hidden && limites.bottom > 0 && limites.top < window.innerHeight) demarrer();
}

function initialiserScene(element) {
  const racine = element.closest('[data-three-root]') || element.parentElement;
  const creer = () => {
    try {
      creerScene(element);
    } catch (erreur) {
      racine.dataset.sceneStatus = 'fallback';
      console.warn('La scène 3D ne peut pas être initialisée ; la version statique reste visible.', erreur);
    }
  };

  if (reducedMotion || !('IntersectionObserver' in window)) {
    if (reducedMotion) {
      racine.dataset.sceneStatus = 'motion-reduced';
      return;
    }
    creer();
    return;
  }

  const observateur = new IntersectionObserver((entrees, observer) => {
    if (!entrees.some((entree) => entree.isIntersecting)) return;
    observer.disconnect();
    creer();
  }, { rootMargin: '180px 0px' });
  observateur.observe(racine);
}

const initialiserScenes = () => {
  for (const element of document.querySelectorAll('[data-three-scene]')) {
    initialiserScene(element);
  }

  window.addEventListener('pagehide', () => {
    for (const scene of activeScenes) scene.destroy();
    activeScenes.clear();
  }, { once: true });
};

if (window.siteLoadingReady) window.siteLoadingReady.then(initialiserScenes);
else initialiserScenes();
