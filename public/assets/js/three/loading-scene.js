import * as THREE from '../../vendor/three/three.module.min.js';

function creerGeometrieFeuille() {
  const positions = [];
  const couleurs = [];
  const indices = [];
  const base = new THREE.Color('#39764c');
  const pointe = new THREE.Color('#b6ce81');
  const rangs = 20;
  const colonnes = 8;

  for (let rang = 0; rang <= rangs; rang += 1) {
    const v = rang / rangs;
    const demiLargeur = Math.pow(Math.sin(Math.PI * v), 0.82) * 0.46;
    const couleur = base.clone().lerp(pointe, v * 0.78);

    for (let colonne = 0; colonne <= colonnes; colonne += 1) {
      const u = (colonne / colonnes) * 2 - 1;
      const nervure = (1 - u * u) * 0.12 * Math.sin(Math.PI * v);
      positions.push(
        u * demiLargeur,
        v * 1.65,
        nervure + Math.sin(v * Math.PI * 3) * Math.abs(u) * 0.018
      );
      couleurs.push(couleur.r, couleur.g, couleur.b);

      if (rang < rangs && colonne < colonnes) {
        const index = rang * (colonnes + 1) + colonne;
        indices.push(index, index + colonnes + 1, index + 1);
        indices.push(index + 1, index + colonnes + 1, index + colonnes + 2);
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
  const positions = [0, 0.04, 0.045, 0, 1.58, 0.045];

  for (let rang = 2; rang < 9; rang += 1) {
    const v = rang / 10;
    const largeur = Math.pow(Math.sin(Math.PI * v), 0.82) * 0.38;
    const y = v * 1.55;
    positions.push(0, y, 0.045, -largeur, y + 0.11, 0.04);
    positions.push(0, y, 0.045, largeur, y + 0.11, 0.04);
  }

  const geometrie = new THREE.BufferGeometry();
  geometrie.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  return geometrie;
}

function creerTige(parent, courbe, rayon, materiau) {
  const geometrie = new THREE.TubeGeometry(courbe, 24, rayon, 6, false);
  const tige = new THREE.Mesh(geometrie, materiau);
  tige.castShadow = true;
  parent.add(tige);
}

export function creerSceneChargement(container, gsap, lowPower) {
  const scene = new THREE.Scene();
  scene.fog = new THREE.Fog('#f7f6ef', 6, 12);

  const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 40);
  camera.position.set(0, 0.5, 7.4);
  camera.lookAt(0, 0.25, 0);

  const renderer = new THREE.WebGLRenderer({
    alpha: true,
    antialias: !lowPower,
    powerPreference: 'low-power',
    failIfMajorPerformanceCaveat: false
  });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, lowPower ? 1 : 1.4));
  renderer.setClearColor(0x000000, 0);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  renderer.domElement.setAttribute('aria-hidden', 'true');
  renderer.domElement.setAttribute('tabindex', '-1');
  container.appendChild(renderer.domElement);

  scene.add(new THREE.HemisphereLight('#f0f3dc', '#183e2b', 1.7));
  const lumierePrincipale = new THREE.DirectionalLight('#fff0d4', 2.6);
  lumierePrincipale.position.set(-3.2, 5, 5);
  scene.add(lumierePrincipale);
  const lumiereRemplissage = new THREE.PointLight('#a3c77a', 0.9, 10);
  lumiereRemplissage.position.set(3, 1.4, 3);
  scene.add(lumiereRemplissage);

  const groupePlante = new THREE.Group();
  groupePlante.position.y = -1.05;
  scene.add(groupePlante);

  const courbeTige = new THREE.CatmullRomCurve3([
    new THREE.Vector3(0, 0, 0),
    new THREE.Vector3(-0.06, 0.58, 0.02),
    new THREE.Vector3(0.08, 1.3, -0.02),
    new THREE.Vector3(0, 2.15, 0)
  ]);
  const materiauTige = new THREE.MeshStandardMaterial({ color: '#567b46', roughness: 0.72 });
  creerTige(groupePlante, courbeTige, 0.025, materiauTige);

  const geometrieFeuille = creerGeometrieFeuille();
  const geometrieNervures = creerGeometrieNervures();
  const materiauFeuille = new THREE.MeshPhysicalMaterial({
    vertexColors: true,
    roughness: 0.48,
    clearcoat: 0.16,
    side: THREE.DoubleSide
  });
  const materiauNervure = new THREE.LineBasicMaterial({
    color: '#d7e3bd',
    transparent: true,
    opacity: 0.68
  });
  const feuilles = [];
  const arrangements = [
    { progression: 0.24, cote: -1, taille: 0.46 },
    { progression: 0.35, cote: 1, taille: 0.42 },
    { progression: 0.48, cote: -1, taille: 0.54 },
    { progression: 0.6, cote: 1, taille: 0.51 },
    { progression: 0.72, cote: -1, taille: 0.46 },
    { progression: 0.84, cote: 1, taille: 0.4 }
  ];

  arrangements.forEach(({ progression, cote, taille }, index) => {
    const attache = courbeTige.getPointAt(progression);
    const baseFeuille = attache.clone().add(new THREE.Vector3(cote * 0.2, 0.12, 0));
    const courbeBranche = new THREE.CatmullRomCurve3([
      attache,
      attache.clone().lerp(baseFeuille, 0.52).add(new THREE.Vector3(0, 0.05, 0)),
      baseFeuille
    ]);
    creerTige(groupePlante, courbeBranche, 0.012, materiauTige);

    const pivot = new THREE.Group();
    pivot.position.copy(baseFeuille);
    pivot.rotation.set(cote * 0.12, cote * 0.08, cote < 0 ? 0.67 : -0.67);
    groupePlante.add(pivot);
    const tailleFinale = taille * (lowPower ? 0.9 : 1);
    pivot.scale.setScalar(0.001);
    pivot.userData.scaleFinale = tailleFinale;
    pivot.userData.phase = index * 0.6;

    const feuille = new THREE.Mesh(geometrieFeuille, materiauFeuille);
    feuille.castShadow = true;
    pivot.add(feuille);
    const nervures = new THREE.LineSegments(geometrieNervures, materiauNervure);
    nervures.position.z = 0.012;
    pivot.add(nervures);
    feuilles.push(pivot);
  });

  const bourgeon = new THREE.Mesh(
    new THREE.SphereGeometry(0.11, 16, 12),
    new THREE.MeshPhysicalMaterial({ color: '#c6a64b', roughness: 0.36, metalness: 0.16 })
  );
  bourgeon.position.copy(courbeTige.getPointAt(1));
  bourgeon.scale.setScalar(0.001);
  groupePlante.add(bourgeon);

  const nombreParticules = lowPower ? 28 : 110;
  const positionsParticules = new Float32Array(nombreParticules * 3);
  const phases = new Float32Array(nombreParticules);
  for (let index = 0; index < nombreParticules; index += 1) {
    positionsParticules[index * 3] = (Math.random() - 0.5) * 4.8;
    positionsParticules[index * 3 + 1] = Math.random() * 3 - 1.15;
    positionsParticules[index * 3 + 2] = (Math.random() - 0.5) * 2.6;
    phases[index] = Math.random() * Math.PI * 2;
  }
  const geometrieParticules = new THREE.BufferGeometry();
  geometrieParticules.setAttribute(
    'position',
    new THREE.BufferAttribute(positionsParticules, 3)
  );
  const particules = new THREE.Points(
    geometrieParticules,
    new THREE.PointsMaterial({
      color: '#a9b97d',
      size: lowPower ? 0.034 : 0.042,
      transparent: true,
      opacity: 0.65,
      sizeAttenuation: true,
      depthWrite: false
    })
  );
  scene.add(particules);

  let detruite = false;
  let enMarche = !document.hidden;
  let animationFrame = 0;
  let debut = 0;
  let resizeObserver;

  const redimensionner = () => {
    const largeur = Math.max(1, container.clientWidth);
    const hauteur = Math.max(1, container.clientHeight);
    camera.aspect = largeur / hauteur;
    camera.updateProjectionMatrix();
    renderer.setSize(largeur, hauteur, false);
  };

  const dessiner = (temps) => {
    if (detruite || !enMarche || document.hidden) return;
    if (!debut) debut = temps;
    const secondes = (temps - debut) * 0.001;
    camera.position.x = Math.sin(secondes * 0.22) * 0.16;
    camera.position.y = 0.46 + Math.sin(secondes * 0.17) * 0.05;
    camera.lookAt(0, 0.22, 0);
    groupePlante.rotation.z = Math.sin(secondes * 0.52) * 0.018;

    const attribut = geometrieParticules.getAttribute('position');
    for (let index = 0; index < phases.length; index += 1) {
      const positionY = index * 3 + 1;
      attribut.array[positionY] = positionsParticules[positionY]
        + Math.sin(secondes * 0.34 + phases[index]) * 0.1;
    }
    attribut.needsUpdate = true;
    renderer.render(scene, camera);
    animationFrame = window.requestAnimationFrame(dessiner);
  };

  const changementVisibilite = () => {
    enMarche = !document.hidden;
    window.cancelAnimationFrame(animationFrame);
    if (enMarche && !detruite) animationFrame = window.requestAnimationFrame(dessiner);
  };

  const perteContexte = (event) => {
    event.preventDefault();
    container.removeAttribute('data-scene-ready');
    enMarche = false;
    window.cancelAnimationFrame(animationFrame);
    console.warn('La scène de chargement WebGL est indisponible; le dessin botanique reste visible.');
  };

  renderer.domElement.addEventListener('webglcontextlost', perteContexte, false);
  document.addEventListener('visibilitychange', changementVisibilite);
  if ('ResizeObserver' in window) {
    resizeObserver = new ResizeObserver(redimensionner);
    resizeObserver.observe(container);
  } else {
    window.addEventListener('resize', redimensionner, { passive: true });
  }

  redimensionner();
  renderer.render(scene, camera);
  container.dataset.sceneReady = 'true';
  animationFrame = window.requestAnimationFrame(dessiner);

  if (gsap) {
    gsap.fromTo(groupePlante.scale, { y: 0.015 }, {
      y: 1,
      duration: 1.35,
      ease: 'power3.out',
      delay: 0.08
    });
    feuilles.forEach((feuille, index) => {
      const taille = feuille.userData.scaleFinale;
      gsap.to(feuille.scale, {
        x: taille,
        y: taille,
        z: taille,
        duration: 0.62,
        delay: 0.28 + index * 0.075,
        ease: 'back.out(1.7)'
      });
    });
    gsap.fromTo(bourgeon.scale, { x: 0.001, y: 0.001, z: 0.001 }, {
      x: 1,
      y: 1,
      z: 1,
      duration: 0.45,
      delay: 0.85,
      ease: 'back.out(1.8)'
    });
  } else {
    feuilles.forEach((feuille) => feuille.scale.setScalar(feuille.userData.scaleFinale));
    bourgeon.scale.setScalar(1);
  }

  return {
    celebrer() {
      if (!gsap || detruite) return;
      gsap.to(groupePlante.rotation, {
        z: 0.09,
        duration: 0.25,
        yoyo: true,
        repeat: 1,
        ease: 'sine.inOut',
        overwrite: 'auto'
      });
      gsap.to(camera.position, {
        z: 6.7,
        duration: 0.6,
        ease: 'power2.in',
        overwrite: 'auto'
      });
    },
    detruire() {
      if (detruite) return;
      detruite = true;
      enMarche = false;
      window.cancelAnimationFrame(animationFrame);
      document.removeEventListener('visibilitychange', changementVisibilite);
      window.removeEventListener('resize', redimensionner);
      resizeObserver?.disconnect();
      renderer.domElement.removeEventListener('webglcontextlost', perteContexte);
      gsap?.killTweensOf(groupePlante.scale);
      gsap?.killTweensOf(groupePlante.rotation);
      feuilles.forEach((feuille) => gsap?.killTweensOf(feuille.scale));
      gsap?.killTweensOf(bourgeon.scale);
      const geometries = new Set();
      const materiaux = new Set();
      scene.traverse((objet) => {
        if (objet.geometry) geometries.add(objet.geometry);
        if (Array.isArray(objet.material)) objet.material.forEach((materiau) => materiaux.add(materiau));
        else if (objet.material) materiaux.add(objet.material);
      });
      geometries.forEach((geometrie) => geometrie.dispose());
      materiaux.forEach((materiau) => materiau.dispose());
      renderer.dispose();
      renderer.forceContextLoss();
      renderer.domElement.remove();
      container.removeAttribute('data-scene-ready');
    }
  };
}
