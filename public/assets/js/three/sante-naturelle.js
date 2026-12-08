import * as THREE from '../../vendor/three/three.module.min.js';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const mobile = window.matchMedia('(max-width: 700px)').matches;
const activeScenes = new Set();

function creerGeometrieFeuille() {
  const positions = [];
  const couleurs = [];
  const indices = [];
  const base = new THREE.Color('#285d3b');
  const pointe = new THREE.Color('#b6ce81');
  const rangs = 24;
  const colonnes = 8;

  for (let rang = 0; rang <= rangs; rang += 1) {
    const v = rang / rangs;
    const largeur = Math.pow(Math.sin(Math.PI * v), 0.78) * 0.48;
    const couleur = base.clone().lerp(pointe, v * 0.72);
    for (let colonne = 0; colonne <= colonnes; colonne += 1) {
      const u = colonne / colonnes * 2 - 1;
      const nervure = (1 - u * u) * 0.11 * Math.sin(Math.PI * v);
      positions.push(
        u * largeur,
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

function ajouterFeuille(parent, ressources, position, angle, taille) {
  const pivot = new THREE.Group();
  pivot.position.copy(position);
  pivot.rotation.set(angle.x, angle.y, angle.z);
  pivot.scale.setScalar(taille);
  const feuille = new THREE.Mesh(ressources.feuille, ressources.materiauFeuille);
  feuille.castShadow = true;
  feuille.receiveShadow = true;
  pivot.add(feuille);
  const nervure = new THREE.Mesh(ressources.nervure, ressources.materiauNervure);
  nervure.position.z = 0.018;
  pivot.add(nervure);
  parent.add(pivot);
  ressources.feuillesAnimees.push({ pivot, rotation: pivot.rotation.z, phase: Math.random() * Math.PI * 2 });
  return pivot;
}

function ajouterFleur(parent, ressources, position, couleur) {
  const fleur = new THREE.Group();
  fleur.position.copy(position);
  const petaleGeometrie = new THREE.SphereGeometry(0.13, 16, 10);
  petaleGeometrie.scale(0.7, 1.8, 0.28);
  const petaleMateriau = new THREE.MeshPhysicalMaterial({
    color: couleur,
    roughness: 0.46,
    clearcoat: 0.2,
    side: THREE.DoubleSide
  });
  const nombrePetales = mobile ? 8 : 11;
  for (let index = 0; index < nombrePetales; index += 1) {
    const angle = index / nombrePetales * Math.PI * 2;
    const petale = new THREE.Mesh(petaleGeometrie, petaleMateriau);
    petale.position.set(Math.cos(angle) * 0.22, Math.sin(angle) * 0.22, 0);
    petale.rotation.z = angle - Math.PI / 2;
    fleur.add(petale);
  }
  const coeur = new THREE.Mesh(
    new THREE.SphereGeometry(0.17, 18, 12),
    new THREE.MeshStandardMaterial({ color: '#c29c3e', roughness: 0.42, metalness: 0.08 })
  );
  coeur.position.z = 0.04;
  coeur.castShadow = true;
  fleur.add(coeur);
  parent.add(fleur);
  return fleur;
}

function ajouterPlante(parent, ressources, options = {}) {
  const groupe = new THREE.Group();
  groupe.position.set(options.x ?? 0, options.y ?? -1.5, options.z ?? 0);
  groupe.rotation.y = options.rotation ?? 0;
  groupe.scale.setScalar(options.echelle ?? 1);
  const hauteur = options.hauteur ?? 3.8;
  const courbe = new THREE.CatmullRomCurve3([
    new THREE.Vector3(0, 0, 0),
    new THREE.Vector3(-0.15, hauteur * 0.32, 0.04),
    new THREE.Vector3(0.17, hauteur * 0.68, -0.02),
    new THREE.Vector3(0, hauteur, 0)
  ]);
  const tige = new THREE.Mesh(
    new THREE.TubeGeometry(courbe, 38, 0.025, 8, false),
    ressources.materiauTige
  );
  tige.castShadow = true;
  groupe.add(tige);
  const paires = mobile ? 4 : 6;

  for (let index = 0; index < paires; index += 1) {
    const progression = 0.13 + index / paires * 0.72;
    const point = courbe.getPointAt(progression);
    const taille = 0.52 + Math.sin(index / paires * Math.PI) * 0.34;
    ajouterFeuille(
      groupe,
      ressources,
      point.clone(),
      new THREE.Euler((index % 2 ? -1 : 1) * 0.17, -0.2, 2.26),
      taille
    );
    ajouterFeuille(
      groupe,
      ressources,
      point.clone(),
      new THREE.Euler((index % 2 ? 1 : -1) * 0.14, 0.28, 0.82),
      taille * 0.88
    );
  }

  const sommet = courbe.getPointAt(0.98);
  ajouterFleur(groupe, ressources, sommet, options.couleurFleur ?? '#eee5c8');
  if (!options.sansBourgeons) {
    ajouterFleur(groupe, ressources, sommet.clone().add(new THREE.Vector3(-0.35, -0.2, 0.08)), '#d9c68a');
  }
  parent.add(groupe);
  return groupe;
}

function ajouterPollen(scene, quantite) {
  const positions = new Float32Array(quantite * 3);
  const initiales = new Float32Array(quantite * 3);
  const phases = new Float32Array(quantite);
  for (let index = 0; index < quantite; index += 1) {
    positions[index * 3] = (Math.random() - 0.5) * 8;
    positions[index * 3 + 1] = Math.random() * 5 - 1;
    positions[index * 3 + 2] = (Math.random() - 0.5) * 3;
    phases[index] = Math.random() * Math.PI * 2;
  }
  initiales.set(positions);
  const geometrie = new THREE.BufferGeometry();
  geometrie.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  geometrie.userData.initiales = initiales;
  geometrie.userData.phases = phases;
  const materiau = new THREE.PointsMaterial({
    color: '#f0d995',
    size: mobile ? 0.035 : 0.045,
    transparent: true,
    opacity: 0.72,
    depthWrite: false,
    sizeAttenuation: true
  });
  const pollen = new THREE.Points(geometrie, materiau);
  scene.add(pollen);
  return pollen;
}

function creerScene(element) {
  const racine = element.closest('[data-health-scene-root]') || element.parentElement;
  const interactive = element.dataset.healthScene === 'interactive';
  const scene = new THREE.Scene();
  scene.fog = new THREE.FogExp2(interactive ? '#eef2e9' : '#103d2b', 0.045);
  const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 40);
  camera.position.set(interactive ? 0 : 1.7, 1.55, interactive ? 8.8 : 10.4);
  const cibleCamera = new THREE.Vector3(0, 1.35, 0);
  camera.lookAt(cibleCamera);
  const renderer = new THREE.WebGLRenderer({
    alpha: true,
    antialias: !mobile,
    powerPreference: 'low-power',
    failIfMajorPerformanceCaveat: false
  });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1 : 1.4));
  renderer.setClearColor(0x000000, 0);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;
  renderer.shadowMap.enabled = !mobile;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.domElement.className = 'health-webgl-canvas';
  renderer.domElement.setAttribute('aria-hidden', 'true');
  renderer.domElement.tabIndex = interactive ? 0 : -1;
  element.appendChild(renderer.domElement);

  scene.add(new THREE.HemisphereLight('#f0f3dc', '#183e2b', 2));
  const lumierePrincipale = new THREE.DirectionalLight('#fff0cd', 3.1);
  lumierePrincipale.position.set(-4, 7, 5);
  lumierePrincipale.castShadow = !mobile;
  lumierePrincipale.shadow.mapSize.set(512, 512);
  scene.add(lumierePrincipale);
  const lumiereRemplissage = new THREE.PointLight('#a3c77a', 1.2, 13);
  lumiereRemplissage.position.set(3.8, 2.4, 3.4);
  scene.add(lumiereRemplissage);

  const ressources = {
    feuille: creerGeometrieFeuille(),
    nervure: new THREE.CylinderGeometry(0.006, 0.01, 1.42, 5),
    materiauFeuille: new THREE.MeshPhysicalMaterial({
      vertexColors: true,
      roughness: 0.42,
      metalness: 0.015,
      clearcoat: 0.24,
      side: THREE.DoubleSide
    }),
    materiauNervure: new THREE.MeshStandardMaterial({ color: '#d2dda0', roughness: 0.54 }),
    materiauTige: new THREE.MeshStandardMaterial({ color: '#426943', roughness: 0.72 }),
    feuillesAnimees: []
  };
  const composition = new THREE.Group();
  scene.add(composition);
  ajouterPlante(composition, ressources, {
    x: interactive ? 0 : 1.85,
    y: -1.38,
    z: 0,
    echelle: interactive ? 1.05 : mobile ? 0.74 : 0.98,
    hauteur: 3.9,
    couleurFleur: '#f1ead3'
  });
  if (!interactive) {
    ajouterPlante(composition, ressources, {
      x: mobile ? -1.25 : -1.85,
      y: -1.45,
      z: -0.85,
      echelle: mobile ? 0.53 : 0.72,
      hauteur: 3.25,
      rotation: -0.38,
      couleurFleur: '#d8d8a4'
    });
    ajouterPlante(composition, ressources, {
      x: mobile ? 2.1 : 3.7,
      y: -1.55,
      z: -1.1,
      echelle: mobile ? 0.42 : 0.55,
      hauteur: 2.9,
      rotation: 0.4,
      couleurFleur: '#ead7bf'
    });
  }
  const halo = new THREE.Mesh(
    new THREE.TorusGeometry(interactive ? 2.45 : 3.1, 0.012, 8, 100),
    new THREE.MeshStandardMaterial({
      color: '#c6a64b',
      roughness: 0.38,
      metalness: 0.5,
      transparent: true,
      opacity: 0.56
    })
  );
  halo.position.set(interactive ? 0 : 2, 1.7, -1.4);
  halo.rotation.set(0.65, 0.18, -0.2);
  composition.add(halo);
  const pollen = ajouterPollen(scene, mobile ? 95 : 300);
  const clock = new THREE.Clock();
  let visible = false;
  let detruit = false;
  let animationFrame = 0;
  let resizeObserver = null;
  let intersectionObserver = null;
  let ecouteRedimensionnement = false;
  let scrollAnimation = null;
  let distanceInitiale = camera.position.z;
  let rotationInitiale = composition.rotation.clone();
  let glissementActif = false;
  let dernierX = 0;
  let dernierY = 0;

  const redimensionner = () => {
    const largeur = Math.max(1, element.clientWidth);
    const hauteur = Math.max(1, element.clientHeight);
    camera.aspect = largeur / hauteur;
    camera.updateProjectionMatrix();
    renderer.setSize(largeur, hauteur, false);
  };
  const dessiner = () => {
    if (detruit || !visible || document.hidden) return;
    camera.lookAt(cibleCamera);
    renderer.render(scene, camera);
    if (reducedMotion) return;
    animationFrame = window.requestAnimationFrame(dessiner);
    const temps = clock.getElapsedTime();
    for (const feuille of ressources.feuillesAnimees) {
      feuille.pivot.rotation.z = feuille.rotation + Math.sin(temps * 0.65 + feuille.phase) * 0.018;
    }
    if (!interactive) {
      halo.rotation.z = Math.sin(temps * 0.14) * 0.08;
      if (!scrollAnimation) {
        composition.rotation.y += (-0.08 - composition.rotation.y) * 0.009;
      }
    }
    const positions = pollen.geometry.getAttribute('position');
    const initiales = pollen.geometry.userData.initiales;
    const phases = pollen.geometry.userData.phases;
    for (let index = 0; index < phases.length; index += 1) {
      const positionY = index * 3 + 1;
      positions.array[positionY] = initiales[positionY] + Math.sin(temps * 0.28 + phases[index]) * 0.13;
    }
    positions.needsUpdate = true;
  };
  const demarrer = () => {
    if (visible || detruit) return;
    visible = true;
    clock.start();
    dessiner();
  };
  const arreter = () => {
    visible = false;
    window.cancelAnimationFrame(animationFrame);
  };
  const zoomer = (delta) => {
    camera.position.z = THREE.MathUtils.clamp(camera.position.z + delta, 5.2, 13);
    renderer.render(scene, camera);
  };
  const reinitialiser = () => {
    composition.rotation.copy(rotationInitiale);
    camera.position.z = distanceInitiale;
    camera.lookAt(0, 1.35, 0);
    renderer.render(scene, camera);
  };
  const commencerGlissement = (event) => {
    if (!interactive || event.button > 0) return;
    glissementActif = true;
    dernierX = event.clientX;
    dernierY = event.clientY;
    renderer.domElement.setPointerCapture(event.pointerId);
  };
  const poursuivreGlissement = (event) => {
    if (!glissementActif) return;
    const deltaX = event.clientX - dernierX;
    const deltaY = event.clientY - dernierY;
    dernierX = event.clientX;
    dernierY = event.clientY;
    composition.rotation.y += deltaX * 0.008;
    composition.rotation.x = THREE.MathUtils.clamp(composition.rotation.x + deltaY * 0.005, -0.45, 0.45);
    renderer.render(scene, camera);
  };
  const terminerGlissement = () => { glissementActif = false; };
  const zoomerMolette = (event) => {
    if (!interactive) return;
    event.preventDefault();
    zoomer(event.deltaY * 0.012);
  };
  const commandesClavier = (event) => {
    if (!interactive) return;
    if (event.key === 'ArrowLeft') composition.rotation.y -= 0.08;
    else if (event.key === 'ArrowRight') composition.rotation.y += 0.08;
    else if (event.key === '+' || event.key === '=') zoomer(-0.6);
    else if (event.key === '-') zoomer(0.6);
    else if (event.key === 'Home') reinitialiser();
    else return;
    event.preventDefault();
    renderer.render(scene, camera);
  };
  const changementVisibilite = () => {
    if (document.hidden) arreter();
    else {
      const rectangle = racine.getBoundingClientRect();
      if (rectangle.bottom > 0 && rectangle.top < window.innerHeight) demarrer();
    }
  };
  const perteContexte = (event) => {
    event.preventDefault();
    arreter();
    racine.dataset.healthSceneStatus = 'fallback';
    renderer.domElement.remove();
  };

  renderer.domElement.addEventListener('pointerdown', commencerGlissement);
  renderer.domElement.addEventListener('pointermove', poursuivreGlissement);
  renderer.domElement.addEventListener('pointerup', terminerGlissement);
  renderer.domElement.addEventListener('pointercancel', terminerGlissement);
  renderer.domElement.addEventListener('wheel', zoomerMolette, { passive: false });
  renderer.domElement.addEventListener('keydown', commandesClavier);
  renderer.domElement.addEventListener('webglcontextlost', perteContexte);
  for (const bouton of racine.querySelectorAll('[data-health-zoom]')) {
    bouton.addEventListener('click', () => zoomer(bouton.dataset.healthZoom === 'in' ? -0.8 : 0.8));
  }
  for (const bouton of racine.querySelectorAll('[data-health-reset]')) {
    bouton.addEventListener('click', reinitialiser);
  }

  const gsap = window.gsap;
  const scrollTrigger = window.ScrollTrigger;
  if (!reducedMotion && !interactive && gsap && scrollTrigger) {
    gsap.registerPlugin(scrollTrigger);
    scrollAnimation = gsap.timeline({
      scrollTrigger: {
        trigger: racine,
        start: 'top 80%',
        end: 'bottom 20%',
        scrub: 0.8
      }
    })
      .to(composition.rotation, { y: 0.5, x: -0.08, ease: 'none' }, 0)
      .to(camera.position, { y: 1.8, z: 8.9, ease: 'none' }, 0)
      .to(halo.rotation, { y: 0.52, ease: 'none' }, 0.18);
  }
  if ('ResizeObserver' in window) {
    resizeObserver = new ResizeObserver(redimensionner);
    resizeObserver.observe(element);
  } else {
    window.addEventListener('resize', redimensionner);
    ecouteRedimensionnement = true;
  }
  if ('IntersectionObserver' in window) {
    intersectionObserver = new IntersectionObserver((entrees) => {
      const entree = entrees[0];
      if (entree?.isIntersecting) demarrer();
      else arreter();
    }, { rootMargin: '120px 0px' });
    intersectionObserver.observe(racine);
  } else {
    demarrer();
  }
  document.addEventListener('visibilitychange', changementVisibilite);

  const instance = {
    destroy() {
      if (detruit) return;
      detruit = true;
      arreter();
      intersectionObserver?.disconnect();
      resizeObserver?.disconnect();
      if (ecouteRedimensionnement) window.removeEventListener('resize', redimensionner);
      document.removeEventListener('visibilitychange', changementVisibilite);
      renderer.domElement.removeEventListener('pointerdown', commencerGlissement);
      renderer.domElement.removeEventListener('pointermove', poursuivreGlissement);
      renderer.domElement.removeEventListener('pointerup', terminerGlissement);
      renderer.domElement.removeEventListener('pointercancel', terminerGlissement);
      renderer.domElement.removeEventListener('wheel', zoomerMolette);
      renderer.domElement.removeEventListener('keydown', commandesClavier);
      renderer.domElement.removeEventListener('webglcontextlost', perteContexte);
      scrollAnimation?.scrollTrigger?.kill();
      scrollAnimation?.kill();
      scene.traverse((objet) => {
        objet.geometry?.dispose();
        if (Array.isArray(objet.material)) objet.material.forEach((materiau) => materiau.dispose());
        else objet.material?.dispose();
      });
      renderer.dispose();
      renderer.domElement.remove();
      delete racine.dataset.healthSceneStatus;
    }
  };
  activeScenes.add(instance);
  redimensionner();
  renderer.render(scene, camera);
  racine.dataset.healthSceneStatus = 'ready';
  const rectangle = racine.getBoundingClientRect();
  if (!document.hidden && rectangle.bottom > 0 && rectangle.top < window.innerHeight) demarrer();
}

function initialiserScene(element) {
  const racine = element.closest('[data-health-scene-root]') || element.parentElement;
  const creer = () => {
    try {
      creerScene(element);
    } catch (erreur) {
      racine.dataset.healthSceneStatus = 'fallback';
      console.warn('La scène botanique 3D est indisponible; le fond statique reste visible.', erreur);
    }
  };
  if (!('IntersectionObserver' in window)) {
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

function initialiserRevelations() {
  const elements = document.querySelectorAll('.health-reveal');
  if (reducedMotion) return;
  if (window.gsap && window.ScrollTrigger) {
    window.gsap.registerPlugin(window.ScrollTrigger);
    window.gsap.utils.toArray('.health-reveal').forEach((element) => {
      window.gsap.fromTo(element, { y: 18, autoAlpha: 0 }, {
        y: 0,
        autoAlpha: 1,
        duration: 0.7,
        delay: parseInt(getComputedStyle(element).getPropertyValue('--health-delay'), 10) / 1000 || 0,
        ease: 'power2.out',
        scrollTrigger: { trigger: element, start: 'top 88%', once: true }
      });
    });
  } else {
    elements.forEach((element) => element.classList.add('is-health-visible'));
  }
}

const initialiserExperienceSante = () => {
  initialiserRevelations();
  document.querySelectorAll('[data-health-scene]').forEach(initialiserScene);
  window.addEventListener('pagehide', () => {
    for (const scene of activeScenes) scene.destroy();
    activeScenes.clear();
  }, { once: true });
};

if (window.siteLoadingReady) window.siteLoadingReady.then(initialiserExperienceSante);
else initialiserExperienceSante();
