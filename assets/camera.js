(function () {
	'use strict';

	let active = null;
	const selector = '[data-ujw0l-webcam]';

	function setStatus(root, key, error = false) {
		const messages = JSON.parse(root.dataset.ujw0lWebcam);
		const status = root.querySelector('[data-status]');
		status.textContent = messages[key] || '';
		status.toggleAttribute('data-error', error);
	}

	function showView(root, state) {
		const opening = state === 'opening';
		const live = state === 'live';
		const review = state === 'review';
		const open = root.querySelector('[data-open]');
		const capture = root.querySelector('[data-capture]');
		const messages = JSON.parse(root.dataset.ujw0lWebcam);

		root.dataset.state = state;
		root.querySelector('[data-empty]').hidden = state !== 'idle';
		root.querySelector('[data-video]').hidden = !live;
		root.querySelector('[data-preview]').hidden = !review;
		root.querySelector('[data-remove]').hidden = !review;
		root.querySelector('[data-cancel]').hidden = !opening && !live;
		open.hidden = opening || live;
		capture.hidden = !live;
		capture.disabled = !live;
		if (!open.hidden) {
			const label = review ? messages.retake : messages.open;
			open.textContent = label;
			open.setAttribute('aria-label', label);
		}
	}

	function closeCamera(focusButton = false) {
		if (!active) {
			return;
		}

		const { root, video, stream, observer } = active;
		active = null;
		observer.disconnect();
		if (stream) {
			stream.getTracks().forEach((track) => track.stop());
		}
		video.srcObject = null;

		const hasPhoto = Boolean(root.querySelector('[data-photo]').value);
		showView(root, hasPhoto ? 'review' : 'idle');
		setStatus(root, hasPhoto ? 'saved' : '');
		if (focusButton && root.isConnected) {
			root.querySelector('[data-open]').focus();
		}
	}

	async function openCamera(root) {
		closeCamera();
		if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
			setStatus(root, 'unavailable', true);
			return;
		}

		const video = root.querySelector('[data-video]');
		const observer = new MutationObserver(() => {
			if (active === session && (!root.isConnected || !root.getClientRects().length)) {
				closeCamera();
			}
		});
		const session = { root, video, observer, stream: null };
		active = session;
		observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden', 'style', 'class'] });

		showView(root, 'opening');
		setStatus(root, 'opening');
		const cancel = root.querySelector('[data-cancel]');
		cancel.focus();

		try {
			const stream = await navigator.mediaDevices.getUserMedia({
				audio: false,
				video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
			});
			if (active !== session) {
				stream.getTracks().forEach((track) => track.stop());
				return;
			}

			session.stream = stream;
			video.srcObject = stream;
			video.hidden = false;
			await video.play();
			if (active !== session) {
				return;
			}

			showView(root, 'live');
			setStatus(root, '');
			if (document.activeElement === cancel) {
				root.querySelector('[data-capture]').focus();
			}
		} catch (error) {
			if (active === session) {
				const failures = { NotAllowedError: 'denied', NotFoundError: 'missing' };
				closeCamera(document.activeElement === cancel);
				setStatus(root, failures[error.name] || 'failed', true);
			}
		}
	}

	function makePhoto(root, video) {
		if (video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
			return '';
		}

		const canvas = document.createElement('canvas');
		const context = canvas.getContext('2d');
		let scale = Math.min(1, Number(root.dataset.maxEdge) / Math.max(video.videoWidth, video.videoHeight));
		const maxEncodedLength = 4 * Math.floor(Number(root.dataset.maxBytes) / 3);
		const prefix = 'data:image/jpeg;base64,';

		for (let attempt = 0; attempt < 4; attempt += 1) {
			canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
			canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
			context.drawImage(video, 0, 0, canvas.width, canvas.height);
			const photo = canvas.toDataURL('image/jpeg', 0.8);
			if (photo.startsWith(prefix) && photo.length - prefix.length <= maxEncodedLength) {
				return photo;
			}
			scale *= 0.75;
		}

		return '';
	}

	function setPhoto(root, photo) {
		const input = root.querySelector('[data-photo]');
		const preview = root.querySelector('[data-preview]');
		input.value = photo;
		if (photo) {
			preview.src = photo;
		} else {
			preview.removeAttribute('src');
		}

		input.dispatchEvent(new Event('change', { bubbles: true }));
	}

	document.addEventListener('click', (event) => {
		const button = event.target.closest('button');
		const root = button?.closest(selector);
		if (!root) {
			return;
		}

		if (button.hasAttribute('data-open')) {
			void openCamera(root);
		} else if (button.hasAttribute('data-cancel') && active?.root === root) {
			closeCamera(true);
		} else if (button.hasAttribute('data-capture') && active?.root === root) {
			let photo = '';
			try {
				photo = makePhoto(root, active.video);
			} catch {
				// Encoding can fail if the device stops providing frames.
			}

			if (!photo) {
				setStatus(root, 'capture', true);
				return;
			}

			setPhoto(root, photo);
			closeCamera(true);
		} else if (button.hasAttribute('data-remove')) {
			setPhoto(root, '');
			showView(root, 'idle');
			setStatus(root, 'removed');
			root.querySelector('[data-open]').focus();
		}
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && active?.root.contains(event.target)) {
			event.preventDefault();
			closeCamera(true);
		}
	});

	document.addEventListener('submit', (event) => {
		if (active && event.target.contains(active.root)) {
			closeCamera();
		}
	}, true);
	window.addEventListener('pagehide', () => closeCamera());
})();
