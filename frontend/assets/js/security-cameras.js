/* Read-only playback, using the same HLS/WebRTC sources as the administrator. */
document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('security-camera-grid');
    if (!grid) return;
    const players = new Map();
    const videos = [...grid.querySelectorAll('video[data-camera-id]')];
    const safeUrl = value => {
        try {
            const url = new URL(value);
            return ['http:', 'https:'].includes(url.protocol) && !url.username && !url.password
                && !(location.protocol === 'https:' && url.protocol === 'http:');
        } catch { return false; }
    };
    const stop = video => {
        players.get(video)?.dispose();
        players.delete(video);
        video.pause();
        video.removeAttribute('src');
        video.load();
    };
    const connect = (video, reference = false) => {
        stop(video);
        const output = video.closest('article').querySelector('[data-camera-state]');
        let disposed = false;
        let hls = null;
        const events = new AbortController();
        const player = { dispose() { disposed = true; events.abort(); hls?.destroy(); } };
        players.set(video, player);
        const state = (message, kind = '') => {
            if (disposed) return;
            output.textContent = message;
            output.classList.toggle('text-danger', kind === 'error');
        };
        if (video.dataset.cameraStatus !== 'active') { state('Cámara inactiva.'); return; }
        const referenceAllowed = video.dataset.cameraReferenceAllowed === '1';
        if (reference && !referenceAllowed) { state('Vídeo de referencia disponible solo en Zona A.'); return; }
        if (!reference && video.dataset.cameraProtocol === 'webrtc') {
            if (!window.DeviozCameraWebRTC) { state('No se pudo cargar WebRTC.', 'error'); return; }
            const rtc = new window.DeviozCameraWebRTC({ video, cameraId: Number(video.dataset.cameraId),
                quality: video.dataset.cameraQuality, endpoint: grid.dataset.endpoint, csrf: grid.dataset.csrf, onState: state });
            player.dispose = () => { disposed = true; events.abort(); rtc.dispose(); };
            return;
        }
        const url = reference || (!video.dataset.cameraUrl && referenceAllowed) ? grid.dataset.referenceUrl : video.dataset.cameraUrl;
        const isReference = url === grid.dataset.referenceUrl;
        if ((!url || isReference) && !referenceAllowed) { state('Sin señal del DVR configurada.'); return; }
        const label = isReference ? 'Vídeo de referencia · no es una cámara del estacionamiento' : 'Fuente HLS configurada';
        if (!safeUrl(url)) { state('Fuente de vídeo no válida o incompatible con HTTPS.', 'error'); return; }
        const play = () => {
            if (disposed) return;
            video.play().catch(() => state(`${label}. Pulsa Reproducir para iniciar.`));
        };
        state(`${label} · Conectando…`);
        video.addEventListener('playing', () => state(label), { signal: events.signal });
        video.addEventListener('error', () => state(`${label} · No se pudo cargar el vídeo.`, 'error'), { signal: events.signal });
        if (window.Hls?.isSupported()) {
            hls = new window.Hls({ enableWorker: true });
            hls.on(window.Hls.Events.MANIFEST_PARSED, play);
            hls.on(window.Hls.Events.ERROR, (_event, data) => {
                if (!data.fatal || disposed) return;
                state(`${label} · Sin señal. Pulsa Reconectar para reintentar.`, 'error');
                hls?.destroy();
                hls = null;
            });
            hls.loadSource(url);
            hls.attachMedia(video);
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = url;
            play();
        } else state(`${label} · HLS no disponible en este navegador.`, 'error');
    };
    document.getElementById('reconnect-cameras').addEventListener('click', () => videos.forEach(video => connect(video)));
    grid.querySelectorAll('[data-camera-reference]').forEach(button => button.addEventListener('click', () => {
        connect(button.closest('article').querySelector('video'), true);
    }));
    window.addEventListener('pagehide', () => videos.forEach(stop));
    document.addEventListener('security-camera-section', event => {
        videos.forEach(video => event.detail === 'recordings' ? stop(video) : connect(video));
    });
    if (new URL(location.href).searchParams.get('camera_section') !== 'recordings') videos.forEach(video => connect(video));
});
