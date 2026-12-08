import * as THREE from '../../vendor/three/three.module.min.js';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const mobile = window.matchMedia('(max-width: 700px)').matches;
const activeScenes = new Set();

function creerFeuille() {
  const geometrie = new THREE.SphereGeometry(1, 16, 10);
  geometrie.scale(0.13, 0.39, 0.035);
  return geometrie;
}

function ajouterPlante(scene, x, y, echelle, ressources) {
  const plante = new THREE.Group();
  plante.position.set(x, y, -0.5);
  plante.scale.setScalar(echelle);

  const courbe = new THREE.CatmullRomCurve3([
    new THREE.Vector3(0, -0.8, 0),
    new THREE.Vector3(-0.06, -0.2, 0.02),
    new THREE.Vector3(0.1, 0.35, 0),
    new THREE.Vector3(0, 0.9, 0)
  ]);
  plante.add(new THREE.Mesh(
    new THREE.TubeGeometry(courbe, 20, 0.018, 6, false),
    ressources.tige
  ));

  for (let index = 0; index < 5; index += 1) {
    const progression = 0.15 + index * 0.15;
    const point = courbe.getPointAt(progression);
    for (const cote of [-1, 1]) {
      const pivot = new THREE.Group();
      pivot.position.copy(point);
      pivot.rotation.z = cote < 0 ? 2.35 : 0.78;
      const feuille = new THREE.Mesh(ressources.feuille, ressources.feuilleMateriau);
      feuille.position.x = cote * 0.19;
      feuille.rotation.z = cote < 0 ? -0.24 : 0.24;
      feuille.scale.setScalar(0.78 + Math.sin(index / 5 * Math.PI) * 0.25);
      pivot.add(feuille);
      plante.add(pivot);
      ressources.feuilles.push({ pivot, phase: Math.random() * Math.PI * 2 });
    }
  }

  scene.add(plante);
  ressources.plantes.push(plante);
  return plante;
}

function creerEnveloppe(scene) {
  const enveloppe = new THREE.Group();
  enveloppe.position.set(mobile ? 2.25 : 2.45, 0.1, 0.25);
  enveloppe.scale.setScalar(mobile ? 0.68 : 1);
  enveloppe.rotation.set(-0.1, -0.1, -0.08);

  const corps = new THREE.Mesh(
    new THREE.BoxGeometry(2.4, 1.55, 0.12),
    new THREE.MeshPhysicalMaterial({ color: '#f1ead4', roughness: 0.56, clearcoat: 0.15 })
  );
  corps.castShadow = true;
  corps.receiveShadow = true;
  enveloppe.add(corps);

  const papier = new THREE.Mesh(
    new THREE.BoxGeometry(1.7, 1.07, 0.035),
    new THREE.MeshStandardMaterial({ color: '#fffdf5', roughness: 0.84 })
  );
  papier.position.set(0, 0.18, 0.09);
  enveloppe.add(papier);

  const formeRabat = new THREE.Shape();
  formeRabat.moveTo(-1.19, 0.77);
  formeRabat.lineTo(0, -0.08);
  formeRabat.lineTo(1.19, 0.77);
  formeRabat.closePath();
  const rabat = new THREE.Mesh(
    new THREE.ShapeGeometry(formeRabat),
    new THREE.MeshStandardMaterial({ color: '#d8d1b9', roughness: 0.68, side: THREE.DoubleSide })
  );
  rabat.position.z = 0.105;
  enveloppe.add(rabat);

  const formePointe = new THREE.Shape();
  formePointe.moveTo(-1.19, -0.77);
  formePointe.lineTo(0, 0.08);
  formePointe.lineTo(1.19, -0.77);
  formePointe.closePath();
  const pointe = new THREE.Mesh(
    new THREE.ShapeGeometry(formePointe),
    new THREE.MeshStandardMaterial({ color: '#e5dec9', roughness: 0.7, side: THREE.DoubleSide })
  );
  pointe.position.z = 0.11;
  enveloppe.add(pointe);
  scene.add(enveloppe);
  return enveloppe;
}

function creerParticules(scene) {
  const nombre = mobile ? 35 : 65;
  const positions = new Float32Array(nombre * 3);
  for (let index = 0; index < nombre; index += 1) {
    positions[index * 3] = (Math.random() - 0.5) * 11;
    positions[index * 3 + 1] = (Math.random() - 0.5) * 5;
    positions[index * 3 + 2] = -1.6 + Math.random() * 2.5;
  }
  const geometrie = new THREE.BufferGeometry();
  geometrie.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  const particules = new THREE.Points(
    geometrie,
    new THREE.PointsMaterial({
      color: '#e6d69d',
      size: mobile ? 0.035 : 0.045,
      transparent: true,
      opacity: 0.65,
      depthWrite: false
    })
  );
  scene.add(particules);
  return particules;
}

function libererScene(scene, renderer, observer, resizeObserver, handleResize, handlePointer, handleContextLost) {
  observer?.disconnect();
  resizeObserver?.disconnect();
  if (handleResize) window.removeEventListener('resize', handleResize);
  window.removeEventListener('pointermove', handlePointer);
  renderer?.domElement.removeEventListener('webglcontextlost', handleContextLost);
  for (const ressource of activeScenes) {
    if (ressource.renderer === renderer) {
      cancelAnimationFrame(ressource.frame);
      activeScenes.delete(ressource);
    }
  }
  scene?.traverse((objet) => {
    objet.geometry?.dispose();
    if (Array.isArray(objet.material)) {
      objet.material.forEach((materiau) => materiau.dispose());
    } else {
      objet.material?.dispose();
    }
  });
  renderer?.dispose();
  renderer?.domElement.remove();
}

function initialiserScene(element) {
  if (element.dataset.sceneReady === 'true') return;
  element.dataset.sceneReady = 'true';
  const racine = element.closest('[data-contact-scene-root]');
  let renderer;
  let scene;
  let resizeObserver;
  let visibilityObserver;
  let handleResize;
  let ressourceScene;
  let frame = 0;
  const handlePointer = (event) => {
    if (reducedMotion || !renderer) return;
    const largeur = window.innerWidth || 1;
    const hauteur = window.innerHeight || 1;
    renderer.domElement.dataset.pointerX = String((event.clientX / largeur - 0.5) * 0.12);
    renderer.domElement.dataset.pointerY = String((event.clientY / hauteur - 0.5) * 0.08);
  };
  const handleContextLost = (event) => {
    event.preventDefault();
    element.classList.add('contact-three-fallback');
    ressourceScene?.stop();
    if (renderer && scene) {
      libererScene(scene, renderer, visibilityObserver, resizeObserver, handleResize, handlePointer, handleContextLost);
      renderer = undefined;
    }
  };

  try {
    scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 40);
    camera.position.set(0, 0.1, 8.8);
    camera.lookAt(0, 0, 0);

    renderer = new THREE.WebGLRenderer({
      alpha: true,
      antialias: !mobile,
      powerPreference: 'low-power',
      failIfMajorPerformanceCaveat: false
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1 : 1.35));
    renderer.setClearColor(0x000000, 0);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    renderer.domElement.className = 'contact-webgl-canvas';
    renderer.domElement.setAttribute('aria-hidden', 'true');
    renderer.domElement.tabIndex = -1;
    renderer.domElement.addEventListener('webglcontextlost', handleContextLost);
    element.appendChild(renderer.domElement);

    scene.add(new THREE.HemisphereLight('#f0f3dc', '#183e2b', 1.75));
    const lumierePrincipale = new THREE.DirectionalLight('#fff0cd', 2.7);
    lumierePrincipale.position.set(-3, 5, 6);
    scene.add(lumierePrincipale);
    const lumiereVerte = new THREE.PointLight('#a3c77a', 1.1, 12);
    lumiereVerte.position.set(3.2, 1.5, 3);
    scene.add(lumiereVerte);

    const ressources = {
      feuille: creerFeuille(),
      feuilleMateriau: new THREE.MeshPhysicalMaterial({
        color: '#719365',
        roughness: 0.42,
        clearcoat: 0.22,
        side: THREE.DoubleSide
      }),
      tige: new THREE.MeshStandardMaterial({ color: '#51744c', roughness: 0.72 }),
      feuilles: [],
      plantes: []
    };
    const composition = new THREE.Group();
    scene.add(composition);
    ajouterPlante(composition, mobile ? -1.8 : -4.1, -1.15, mobile ? 0.85 : 1.05, ressources);
    ajouterPlante(composition, mobile ? 2 : 4.1, -1.35, mobile ? 0.7 : 0.9, ressources);
    const enveloppe = creerEnveloppe(composition);
    const particules = creerParticules(scene);

    const ajuster = () => {
      const largeur = Math.max(1, element.clientWidth);
      const hauteur = Math.max(1, element.clientHeight);
      camera.aspect = largeur / hauteur;
      camera.updateProjectionMatrix();
      renderer.setSize(largeur, hauteur, false);
    };
    ajuster();
    if ('ResizeObserver' in window) {
      resizeObserver = new ResizeObserver(ajuster);
      resizeObserver.observe(element);
    } else {
      handleResize = ajuster;
      window.addEventListener('resize', handleResize, { passive: true });
    }
    window.addEventListener('pointermove', handlePointer, { passive: true });

    if (!reducedMotion && window.gsap && window.ScrollTrigger) {
      window.gsap.registerPlugin(window.ScrollTrigger);
      const sequence = window.gsap.timeline({
        scrollTrigger: { trigger: racine, start: 'top top', end: 'bottom top', scrub: 1 }
      });
      sequence
        .to(composition.rotation, { y: 0.18, x: -0.06, ease: 'none' }, 0)
        .to(camera.position, { y: 0.42, z: 8.15, ease: 'none' }, 0)
        .to(enveloppe.rotation, { y: 0.14, ease: 'none' }, 0.2);
      document.querySelectorAll('.contact-reveal, .contact-form-layout, .contact-faq-layout').forEach((item) => {
        if (item.getBoundingClientRect().top < window.innerHeight * 0.82) return;
        window.gsap.fromTo(item, { autoAlpha: 0, y: 22 }, {
          autoAlpha: 1,
          y: 0,
          duration: 0.7,
          ease: 'power2.out',
          scrollTrigger: { trigger: item, start: 'top 82%', once: true }
        });
      });
    }

    let active = true;
    const render = (time) => {
      if (!active) return;
      if (!document.hidden && !reducedMotion) {
        const secondes = time * 0.001;
        enveloppe.position.y = 0.1 + Math.sin(secondes * 0.7) * 0.08;
        enveloppe.rotation.z = -0.08 + Math.sin(secondes * 0.42) * 0.018;
        ressources.feuilles.forEach(({ pivot, phase }) => {
          pivot.rotation.z += Math.sin(secondes + phase) * 0.0007;
        });
        const positions = particules.geometry.attributes.position;
        for (let index = 0; index < positions.count; index += 1) {
          const y = positions.getY(index) + 0.0018;
          positions.setY(index, y > 2.8 ? -2.8 : y);
        }
        positions.needsUpdate = true;
        const cibleX = Number(renderer.domElement.dataset.pointerX || 0);
        const cibleY = Number(renderer.domElement.dataset.pointerY || 0);
        camera.position.x += (cibleX - camera.position.x) * 0.008;
        composition.rotation.x += (cibleY - composition.rotation.x) * 0.008;
      }
      renderer.render(scene, camera);
      if (!reducedMotion) frame = requestAnimationFrame(render);
    };
    if (reducedMotion) renderer.render(scene, camera);
    else frame = requestAnimationFrame(render);
    ressourceScene = { renderer, frame, stop: () => { active = false; } };
    activeScenes.add(ressourceScene);
    visibilityObserver = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting) {
        if (!active) {
          active = true;
          frame = requestAnimationFrame(render);
        }
      } else {
        active = false;
        cancelAnimationFrame(frame);
      }
    }, { threshold: 0.01 });
    visibilityObserver.observe(element);
    window.addEventListener('pagehide', () => {
      ressourceScene.stop();
      libererScene(scene, renderer, visibilityObserver, resizeObserver, handleResize, handlePointer, handleContextLost);
      renderer = undefined;
    }, { once: true });
  } catch (error) {
    element.classList.add('contact-three-fallback');
    ressourceScene?.stop();
    libererScene(scene, renderer, visibilityObserver, resizeObserver, handleResize, handlePointer, handleContextLost);
    renderer = undefined;
    console.warn('La scène 3D de contact est indisponible.', error);
  }
}

const initialiserSceneContact = () => {
  const scene = document.querySelector('[data-contact-scene]');
  if (scene && 'IntersectionObserver' in window) {
    const observateur = new IntersectionObserver((entrees) => {
      if (entrees.some((entree) => entree.isIntersecting)) {
        observateur.disconnect();
        initialiserScene(scene);
      }
    }, { rootMargin: '120px' });
    observateur.observe(scene);
  } else if (scene) {
    initialiserScene(scene);
  }
};

if (window.siteLoadingReady) window.siteLoadingReady.then(initialiserSceneContact);
else initialiserSceneContact();
