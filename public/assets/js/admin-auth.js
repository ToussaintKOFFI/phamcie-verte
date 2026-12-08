import * as THREE from '../vendor/three/three.module.min.js';

(() => {
    const root = document.querySelector('[data-admin-auth-scene]');
    const canvas = root?.querySelector('[data-admin-auth-canvas]');
    const password = document.querySelector('#admin-auth-password');
    const passwordToggle = document.querySelector('[data-password-toggle]');
    const form = document.querySelector('.admin-auth-panel');
    if (!root || !canvas) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mobile = window.matchMedia('(max-width: 680px)').matches;
    const gsap = window.gsap;
    let renderer;
    let animationFrame = 0;
    let active = true;
    let resizeObserver;
    const clock = new THREE.Clock();
    const pointer = new THREE.Vector2();
    const leaves = [];
    const plant = new THREE.Group();
    plant.scale.setScalar(mobile ? 0.56 : 0.72);
    plant.position.x = mobile ? -0.1 : -0.85;

    if (password && passwordToggle) {
        passwordToggle.hidden = false;
        passwordToggle.addEventListener('click', () => {
            const reveal = password.type === 'password';
            password.type = reveal ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(reveal));
            passwordToggle.setAttribute('aria-label', reveal ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            password.focus();
        });
    }

    if (gsap && form && !reducedMotion) {
        gsap.from(form, { opacity: 0, y: 18, duration: 0.75, delay: 0.12, ease: 'power2.out' });
        gsap.from('.admin-auth-intro-copy', { opacity: 0, x: -18, duration: 0.8, delay: 0.08, ease: 'power2.out' });
    }

    const creerFeuille = (x, y, cote, index) => {
        const forme = new THREE.Shape();
        forme.moveTo(0, 0);
        forme.bezierCurveTo(cote * 0.2, 0.12, cote * 0.58, 0.42, cote * 0.05, 0.78);
        forme.bezierCurveTo(-cote * 0.28, 0.48, -cote * 0.18, 0.16, 0, 0);
        const feuille = new THREE.Mesh(
            new THREE.ShapeGeometry(forme, 12),
            new THREE.MeshStandardMaterial({
                color: index % 2 ? 0x829b6c : 0x587a52,
                roughness: 0.72,
                side: THREE.DoubleSide,
                transparent: true,
                opacity: 0.9,
            })
        );
        feuille.position.set(x, y, 0);
        feuille.rotation.z = cote < 0 ? Math.PI - 0.42 : 0.42;
        feuille.scale.set(0.001, 0.001, 1);
        plant.add(feuille);
        leaves.push(feuille);
    };

    const initialiser = () => {
        try {
            renderer = new THREE.WebGLRenderer({
                canvas,
                alpha: true,
                antialias: !mobile,
                powerPreference: 'low-power',
            });
        } catch {
            root.classList.add('is-webgl-unavailable');
            return;
        }

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 50);
        camera.position.set(0, 0, 10);
        scene.add(new THREE.HemisphereLight(0xf5f2df, 0x566d4c, 2.1));
        const light = new THREE.DirectionalLight(0xfff0d7, 2.4);
        light.position.set(-3, 5, 6);
        scene.add(light);
        scene.add(plant);

        const stemCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(-3.7, -3.2, 0),
            new THREE.Vector3(-3.25, -1.6, 0),
            new THREE.Vector3(-3.65, 0, 0),
            new THREE.Vector3(-2.95, 1.7, 0),
            new THREE.Vector3(-3.2, 3.2, 0),
        ]);
        plant.add(new THREE.Mesh(
            new THREE.TubeGeometry(stemCurve, 36, 0.025, 7, false),
            new THREE.MeshStandardMaterial({ color: 0x637b50, roughness: 0.76 })
        ));

        const niveaux = mobile ? 4 : 7;
        for (let index = 0; index < niveaux; index += 1) {
            const y = -2.35 + index * 0.69;
            creerFeuille(-3.55 + (index % 2) * 0.12, y, index % 2 ? 1 : -1, index);
            if (!mobile || index < 3) {
                creerFeuille(-3.28 + (index % 2) * 0.1, y + 0.3, index % 2 ? -1 : 1, index + 1);
            }
        }

        const positions = new Float32Array((mobile ? 22 : 42) * 3);
        for (let index = 0; index < positions.length; index += 3) {
            positions[index] = (Math.random() - 0.5) * 11;
            positions[index + 1] = (Math.random() - 0.5) * 7;
            positions[index + 2] = -1.4 + Math.random() * 2;
        }
        const particules = new THREE.Points(
            new THREE.BufferGeometry().setAttribute('position', new THREE.BufferAttribute(positions, 3)),
            new THREE.PointsMaterial({ color: 0xc3b77f, size: 0.035, transparent: true, opacity: 0.55 })
        );
        scene.add(particules);

        const resize = () => {
            const bounds = root.getBoundingClientRect();
            if (bounds.width < 1 || bounds.height < 1) return;
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1 : 1.4));
            renderer.setSize(bounds.width, bounds.height, false);
            camera.aspect = bounds.width / bounds.height;
            camera.updateProjectionMatrix();
            if (reducedMotion) renderer.render(scene, camera);
        };
        resizeObserver = new ResizeObserver(resize);
        resizeObserver.observe(root);
        resize();

        if (gsap && !reducedMotion) {
            leaves.forEach((leaf, index) => gsap.to(leaf.scale, {
                x: 1,
                y: 1,
                duration: 0.75,
                delay: 0.25 + index * 0.075,
                ease: 'back.out(1.4)',
            }));
        } else {
            leaves.forEach((leaf) => leaf.scale.set(1, 1, 1));
        }

        const render = () => {
            if (!active || reducedMotion) return;
            const time = clock.getElapsedTime();
            plant.rotation.z = Math.sin(time * 0.32) * 0.018 + pointer.y * 0.025;
            camera.position.x += (pointer.x * 0.16 - camera.position.x) * 0.018;
            camera.position.y += (-pointer.y * 0.12 - camera.position.y) * 0.018;
            camera.lookAt(0, 0, 0);
            renderer.render(scene, camera);
            animationFrame = window.requestAnimationFrame(render);
        };
        if (reducedMotion) {
            camera.lookAt(0, 0, 0);
            renderer.render(scene, camera);
        } else {
            render();
        }

        window.addEventListener('pointermove', (event) => {
            pointer.set((event.clientX / window.innerWidth - 0.5) * 2, (event.clientY / window.innerHeight - 0.5) * 2);
        }, { passive: true });
        window.addEventListener('resize', resize, { passive: true });
        window.addEventListener('pagehide', () => {
            active = false;
            window.cancelAnimationFrame(animationFrame);
            resizeObserver?.disconnect();
            renderer?.dispose();
        }, { once: true });
    };

    initialiser();
})();
