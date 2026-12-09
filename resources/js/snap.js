// Midtrans Snap popup for the "Bayar" button (progressive enhancement).
// Without JS, without a client key, or when anything fails, the form posts normally and redirects to the hosted page.
function loadSnap(src, clientKey) {
	if (window.snap) {
		return Promise.resolve(window.snap);
	}

	return new Promise((resolve, reject) => {
		const script = document.createElement('script');
		script.src = src;
		script.dataset.clientKey = clientKey;
		script.onload = () => (window.snap ? resolve(window.snap) : reject(new Error('snap missing')));
		script.onerror = () => reject(new Error('snap failed to load'));
		document.head.appendChild(script);
	});
}

document.querySelectorAll('form[data-snap-pay]').forEach((form) => {
	form.addEventListener('submit', async (event) => {
		event.preventDefault();

		const button = form.querySelector('[type="submit"]');
		button?.setAttribute('disabled', 'disabled');
		const fallback = () => HTMLFormElement.prototype.submit.call(form);

		try {
			const [snap, response] = await Promise.all([
				loadSnap(form.dataset.snapSrc, form.dataset.snapClientKey),
				fetch(form.action, {
					method: 'POST',
					headers: {
						Accept: 'application/json',
						'X-CSRF-TOKEN': form.querySelector('input[name="_token"]')?.value ?? '',
						'X-Requested-With': 'XMLHttpRequest',
					},
				}),
			]);

			if (!response.ok) {
				return fallback();
			}

			const { token, finish_url: finishUrl } = await response.json();

			if (!token) {
				return fallback();
			}

			// The finish URL re-checks the status with Midtrans, so it is safe for every outcome; closing the popup keeps the page as is.
			snap.pay(token, {
				onSuccess: () => (window.location.href = finishUrl),
				onPending: () => (window.location.href = finishUrl),
				onError: () => (window.location.href = finishUrl),
				onClose: () => button?.removeAttribute('disabled'),
			});
		} catch {
			fallback();
		}
	});
});
