/*
 * Hero carousel (docs/design-system/motion.md "Hero carousel"): slides move sideways on a timer.
 * Rules: no pause button (user decision 2026-12-11); pauses on control hover/focus/hidden tab, no autoplay under reduced motion,
 * off-screen slides are inert, and without this script the first slide just shows.
 */
const INTERVAL = 4500;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function init(root) {
	const slides = [...root.querySelectorAll('[data-slide]')];

	if (slides.length < 2) {
		return;
	}

	const controls = root.querySelector('[data-carousel-controls]');
	const count = root.querySelector('[data-carousel-count]');
	let index = 0;
	let timer = null;
	let hovering = false;

	slides.forEach((slide, position) => {
		slide.style.setProperty('--offset', position === 0 ? '0' : '1');
		slide.inert = position !== 0;
	});

	root.classList.add('is-ready');
	controls?.removeAttribute('hidden');

	const shouldPlay = () => !hovering && !document.hidden && !reduceMotion.matches;

	const place = (slide, offset) => {
		// Jump without animating, then let the next change animate from there.
		slide.style.transition = 'none';
		slide.style.setProperty('--offset', String(offset));
		void slide.offsetWidth;
		slide.style.transition = '';
	};

	const go = (target, direction) => {
		const next = (target + slides.length) % slides.length;

		if (next === index) {
			return;
		}

		const incoming = slides[next];
		const outgoing = slides[index];

		place(incoming, direction);
		incoming.inert = false;
		incoming.style.setProperty('--offset', '0');
		outgoing.inert = true;
		outgoing.style.setProperty('--offset', String(-direction));
		index = next;

		if (count) {
			count.textContent = `${index + 1} / ${slides.length}`;
		}
	};

	const sync = () => {
		window.clearInterval(timer);
		timer = null;

		if (shouldPlay()) {
			timer = window.setInterval(() => go(index + 1, 1), INTERVAL);
		}

		// Announce changes only when the user is driving; an auto-rotating region must stay quiet.
		root.setAttribute('aria-live', timer ? 'off' : 'polite');
	};

	root.querySelector('[data-carousel-prev]')?.addEventListener('click', () => {
		go(index - 1, -1);
		sync();
	});
	root.querySelector('[data-carousel-next]')?.addEventListener('click', () => {
		go(index + 1, 1);
		sync();
	});

	// Only the controls pause on hover: the carousel fills the whole hero, so a resting mouse would freeze it.
	controls?.addEventListener('mouseenter', () => {
		hovering = true;
		sync();
	});
	controls?.addEventListener('mouseleave', () => {
		hovering = false;
		sync();
	});
	root.addEventListener('focusin', () => {
		hovering = true;
		sync();
	});
	root.addEventListener('focusout', (event) => {
		if (!root.contains(event.relatedTarget)) {
			hovering = false;
			sync();
		}
	});
	document.addEventListener('visibilitychange', sync);
	reduceMotion.addEventListener('change', sync);

	sync();
}

document.querySelectorAll('[data-carousel]').forEach(init);
