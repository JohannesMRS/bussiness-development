

import Alpine from 'alpinejs';
import './motion';
import './carousel';
import './snap';

window.Alpine = Alpine;

Alpine.start();

document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
	toggle.setAttribute('aria-pressed', String(document.documentElement.classList.contains('dark')));
});

document.addEventListener('click', (event) => {
	const target = event.target;
	const toggle = target instanceof Element ? target.closest('[data-theme-toggle]') : null;

	if (!toggle) {
		return;
	}

	const isDark = document.documentElement.classList.toggle('dark');
	toggle.setAttribute('aria-pressed', String(isDark));

	try {
		window.localStorage.setItem('theme', isDark ? 'dark' : 'light');
	} catch {
		// Theme remains available for the current page even when storage is disabled.
	}
});
