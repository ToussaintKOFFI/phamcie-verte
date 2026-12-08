import * as THREE from '../vendor/three/three.module.min.js';

(() => {
    const root = document.querySelector('[data-admin-scene]');
    const canvas = root?.querySelector('[data-admin-scene-canvas]');
    if (!root || !canvas) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mobile = window.matchMedia('(max-width: 760px)').matches;
    let renderer;
    let animationFrame = 0;
    let initialized = false;
    let active = false;
    let inView = false;
    let scrollAnimation;
    let resizeObserver;
    let resizeFallback;
    const pointer = new THREE.Vector2();
    const targetRotation = new THREE.Vector2();
    const unfoldLeaves = !reducedMotion && Boolean(window.gsap && window.ScrollTrigger);

    const animateDashboard = (composition, camera) => {
        const gsap = window.gsap;
        const ScrollTrigger = window.ScrollTrigger;
        if (!gsap || reducedMotion) return;
        if (ScrollTrigger) gsap.registerPlugin(ScrollTrigger);
        if (ScrollTrigger && root) {
            scrollAnimation = gsap.timeline({
                scrollTrigger: { trigger: root, start: 'top bottom', end: 'bottom top', scrub: 0.7 },
            });
            scrollAnimation.to(composition.position, { y: -0.3, ease: 'none' }, 0);
            scrollAnimation.to(camera.position, {
                y: 0.38,
                z: mobile ? 6.95 : 7.45,
                ease: 'none',
            }, 0);
            let leafIndex = 0;
            composition.children.forEach((plant) => {
                (plant.userData.leafPairs || []).forEach(({ leaf, vein, targetY }) => {
                    const position = 0.12 + leafIndex * 0.028;
                    scrollAnimation.to(leaf.scale, { y: targetY, duration: 0.55, ease: 'none' }, position);
                    scrollAnimation.to(vein.scale, { y: targetY, duration: 0.55, ease: 'none' }, position);
                    leafIndex += 1;
                });
            });
        }
    };

    const makeLeaf = (color) => {
        const shape = new THREE.Shape();
        shape.moveTo(0, 0);
        shape.bezierCurveTo(0.18, 0.22, 0.2, 0.56, 0, 0.82);
        shape.bezierCurveTo(-0.2, 0.56, -0.18, 0.22, 0, 0);
        const geometry = new THREE.ExtrudeGeometry(shape, {
            depth: 0.035,
            bevelEnabled: true,
            bevelSegments: 2,
            steps: 1,
            bevelSize: 0.018,
            bevelThickness: 0.015,
        });
        const material = new THREE.MeshStandardMaterial({
            color,
            roughness: 0.62,
            metalness: 0.02,
            side: THREE.DoubleSide,
        });
        return new THREE.Mesh(geometry, material);
    };

    const createPlant = (scene, x, scale, hue) => {
        const plant = new THREE.Group();
        const leafPairs = [];
        plant.position.set(x, -1.45, -0.8 + Math.random() * 1.3);
        plant.scale.setScalar(scale);
        const stemCurve = new THREE.CatmullRomCurve3([
            new THREE.Vector3(0, 0, 0),
            new THREE.Vector3(-0.08, 0.65, 0),
            new THREE.Vector3(0.1, 1.35, 0),
            new THREE.Vector3(0.02, 2.15, 0),
        ]);
        const stem = new THREE.Mesh(
            new THREE.TubeGeometry(stemCurve, 24, 0.025, 7, false),
            new THREE.MeshStandardMaterial({ color: 0x637b42, roughness: 0.7 })
        );
        plant.add(stem);

        for (let index = 0; index < 9; index += 1) {
            const level = 0.25 + index * 0.19;
            const side = index % 2 === 0 ? 1 : -1;
            const leaf = makeLeaf(hue + (index % 3) * 0x020600);
            leaf.position.set(side * (0.05 + index * 0.008), level, Math.sin(index) * 0.08);
            leaf.rotation.z = side * (0.45 + index * 0.08);
            leaf.rotation.y = side * 0.25;
            const targetY = 1.02 + (index % 4) * 0.1;
            leaf.scale.set(1.02 + (index % 3) * 0.09, unfoldLeaves ? 0.015 : targetY, 0.9);
            plant.add(leaf);

            const veinPoints = [
                new THREE.Vector3(0, 0.04, 0.065),
                new THREE.Vector3(0, 0.4, 0.065),
                new THREE.Vector3(0, 0.76, 0.04),
            ];
            const vein = new THREE.Line(
                new THREE.BufferGeometry().setFromPoints(veinPoints),
                new THREE.LineBasicMaterial({ color: 0xd1d7a0, transparent: true, opacity: 0.72 })
            );
            vein.position.copy(leaf.position);
            vein.rotation.copy(leaf.rotation);
            vein.scale.copy(leaf.scale);
            plant.add(vein);
            if (unfoldLeaves) leafPairs.push({ leaf, vein, targetY });
        }

        const blossom = new THREE.Group();
        blossom.position.set(0.02, 2.18, 0.02);
        for (let petal = 0; petal < 6; petal += 1) {
            const angle = (petal / 6) * Math.PI * 2;
            const flowerPetal = new THREE.Mesh(
                new THREE.SphereGeometry(0.12, 12, 8),
                new THREE.MeshStandardMaterial({ color: petal % 2 ? 0xf0d99c : 0xe7bd7e, roughness: 0.5 })
            );
            flowerPetal.position.set(Math.cos(angle) * 0.12, Math.sin(angle) * 0.12, 0);
            flowerPetal.scale.set(0.85, 1.4, 0.45);
            blossom.add(flowerPetal);
        }
        const flowerCenter = new THREE.Mesh(
            new THREE.SphereGeometry(0.075, 12, 8),
            new THREE.MeshStandardMaterial({ color: 0x8e7040, roughness: 0.75 })
        );
        blossom.add(flowerCenter);
        plant.add(blossom);
        plant.userData.leafPairs = leafPairs;
        scene.add(plant);
        return plant;
    };

    const initialize = () => {
        if (initialized) return;
        initialized = true;
        try {
            renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: !mobile, powerPreference: 'low-power' });
        } catch {
            root.classList.add('is-webgl-unavailable');
            return;
        }
        const scene = new THREE.Scene();
        scene.fog = new THREE.FogExp2(0xe9efe4, 0.045);
        const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 60);
        camera.position.set(0, 0.2, mobile ? 7.2 : 7.8);
        const composition = new THREE.Group();
        scene.add(composition);
        scene.add(new THREE.HemisphereLight(0xeaf0dc, 0x52654d, 2.2));
        const keyLight = new THREE.DirectionalLight(0xfff0d7, 3.2);
        keyLight.position.set(-3, 5, 6);
        scene.add(keyLight);
        const rimLight = new THREE.PointLight(0x9bbf88, 2.2, 18);
        rimLight.position.set(4, 1, -2);
        scene.add(rimLight);

        const plants = mobile ? 3 : 5;
        for (let index = 0; index < plants; index += 1) {
            const x = (index - (plants - 1) / 2) * (mobile ? 1.35 : 1.75) + (mobile ? 0.35 : 1.15);
            createPlant(composition, x, (mobile ? 1.0 : 1.2) + (index % 2) * 0.15, index % 2 ? 0x6a9251 : 0x456b42);
        }

        const particleCount = mobile ? 30 : 70;
        const positions = new Float32Array(particleCount * 3);
        for (let index = 0; index < particleCount; index += 1) {
            positions[index * 3] = (Math.random() - 0.5) * 11;
            positions[index * 3 + 1] = (Math.random() - 0.5) * 5;
            positions[index * 3 + 2] = (Math.random() - 0.5) * 4;
        }
        const particleGeometry = new THREE.BufferGeometry();
        particleGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
        const particles = new THREE.Points(
            particleGeometry,
            new THREE.PointsMaterial({ color: 0xe4cc93, size: 0.035, transparent: true, opacity: 0.7, sizeAttenuation: true })
        );
        composition.add(particles);

        const resize = () => {
            const bounds = root.getBoundingClientRect();
            if (bounds.width < 1 || bounds.height < 1) return;
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1 : 1.5));
            renderer.setSize(bounds.width, bounds.height, false);
            camera.aspect = bounds.width / bounds.height;
            camera.updateProjectionMatrix();
            if (!active || reducedMotion) renderer.render(scene, camera);
        };
        const render = () => {
            if (!active || document.hidden) {
                animationFrame = 0;
                return;
            }
            targetRotation.x += (pointer.y * 0.06 - targetRotation.x) * 0.035;
            targetRotation.y += (pointer.x * 0.08 - targetRotation.y) * 0.035;
            composition.rotation.x = targetRotation.x;
            composition.rotation.y = targetRotation.y + Math.sin(performance.now() * 0.00016) * 0.035;
            particles.rotation.y += 0.00035;
            renderer.render(scene, camera);
            animationFrame = window.requestAnimationFrame(render);
        };
        const start = () => {
            inView = true;
            if (document.hidden) return;
            active = true;
            resize();
            if (!reducedMotion && !animationFrame) animationFrame = window.requestAnimationFrame(render);
        };
        const stop = () => {
            active = false;
            if (animationFrame) window.cancelAnimationFrame(animationFrame);
            animationFrame = 0;
        };

        if ('ResizeObserver' in window) {
        resizeObserver = new ResizeObserver(resize);
        resizeObserver.observe(root);
        } else {
        resizeFallback = resize;
        window.addEventListener('resize', resizeFallback, { passive: true });
        }
        window.addEventListener('pointermove', (event) => {
            const bounds = root.getBoundingClientRect();
            if (event.clientY >= bounds.top && event.clientY <= bounds.bottom) {
                pointer.set((event.clientX / window.innerWidth - 0.5) * 2, (event.clientY / window.innerHeight - 0.5) * 2);
            }
        }, { passive: true });
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stop();
            else if (inView) start();
        });
        window.addEventListener('pagehide', () => {
            stop();
            resizeObserver?.disconnect();
            if (resizeFallback) window.removeEventListener('resize', resizeFallback);
            if (scrollAnimation?.scrollTrigger) scrollAnimation.scrollTrigger.kill();
            scene.traverse((object) => {
                object.geometry?.dispose();
                if (Array.isArray(object.material)) object.material.forEach((material) => material.dispose());
                else object.material?.dispose();
            });
            renderer.dispose();
        }, { once: true });
        if (document.readyState === 'complete') animateDashboard(composition, camera);
        else window.addEventListener('load', () => animateDashboard(composition, camera), { once: true });

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                if (entries[0]?.isIntersecting) {
                    inView = true;
                    start();
                } else {
                    inView = false;
                    stop();
                }
            }, { rootMargin: '120px' });
            observer.observe(root);
        } else {
            start();
        }
    };

    if ('IntersectionObserver' in window) {
        const lazyObserver = new IntersectionObserver((entries) => {
            if (entries[0]?.isIntersecting) {
                initialize();
                lazyObserver.disconnect();
            }
        }, { rootMargin: '120px' });
        lazyObserver.observe(root);
    } else {
        initialize();
    }
})();
