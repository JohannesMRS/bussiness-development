/*
 * Native motion (docs/design-system/motion.md): scroll reveals and hero parallax. No animation library.
 * Everything is a progressive enhancement: the page is fully visible without this module, under
 * prefers-reduced-motion, and when IntersectionObserver is missing.
 */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const wide = window.matchMedia('(min-width: 768px)');

function revealAll() {
	document.querySelectorAll('[data-reveal]').forEach((group) => group.classList.add('is-revealed'));
}

function initReveal() {
	const groups = document.querySelectorAll('[data-reveal]');

	if (!groups.length) {
		return;
	}

	if (reduceMotion.matches || !('IntersectionObserver' in window)) {
		revealAll();

		return;
	}

	const observer = new IntersectionObserver((entries) => {
		entries.forEach((entry) => {
			if (entry.isIntersecting) {
				entry.target.classList.add('is-revealed');
				observer.unobserve(entry.target);
			}
		});
	}, { threshold: 0.15 });

	groups.forEach((group) => {
		// Stagger at most 8 items; later ones share the last step.
		[...group.children].forEach((child, index) => child.style.setProperty('--i', String(Math.min(index, 7))));
		observer.observe(group);
	});
}

function initParallax() {
	const layers = [...document.querySelectorAll('[data-parallax]')];

	if (!layers.length) {
		return;
	}

	let frame = 0;

	const reset = () => layers.forEach((layer) => layer.style.removeProperty('translate'));
	const enabled = () => wide.matches && !reduceMotion.matches;

	const update = () => {
		frame = 0;

		if (!enabled()) {
			reset();

			return;
		}

		layers.forEach((layer) => {
			const scope = layer.closest('[data-hero]') ?? layer.parentElement;
			const rect = scope.getBoundingClientRect();
			const progress = Math.min(Math.max(-rect.top / rect.height, 0), 1);
			const x = Number(layer.dataset.parallaxX ?? 0) * progress;
			const y = Number(layer.dataset.parallaxY ?? 0) * progress;

			layer.style.translate = `${x}% ${y}%`;
		});
	};

	const schedule = () => {
		if (!frame) {
			frame = window.requestAnimationFrame(update);
		}
	};

	window.addEventListener('scroll', schedule, { passive: true });
	window.addEventListener('resize', schedule, { passive: true });
	wide.addEventListener('change', schedule);
	reduceMotion.addEventListener('change', schedule);
	schedule();
}

try {
	initReveal();
	initParallax();
} catch {
	revealAll();
}
