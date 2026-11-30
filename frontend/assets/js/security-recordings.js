/* Read-only library using the security endpoint and the administrator's UI components. */
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-security-recordings]');
    if (!root) return;
    const find = selector => root.querySelector(selector);
    const node = (tag, className, text) => {
        const element = document.createElement(tag);
        element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    };
    const saved = new URL(location.href).searchParams;
    const validMonth = value => /^[1-9]\d{3}-(0[1-9]|1[0-2])$/.test(value || '') && Number(value.slice(0, 4)) < 9999;
    let month = validMonth(saved.get('recordings_month')) ? saved.get('recordings_month') : null;
    let date = /^\d{4}-\d{2}-\d{2}$/.test(saved.get('recordings_date') || '') ? saved.get('recordings_date') : null;
    let hour = /^(?:[0-9]|1[0-9]|2[0-3])$/.test(saved.get('recordings_hour') || '') ? Number(saved.get('recordings_hour')) : null;
    let page = Math.max(1, Math.min(100000, Number.parseInt(saved.get('recordings_page'), 10) || 1));
    let days = [], hasMore = false, busy = false, loaded = false, controller, sequence = 0, currentSection = 'live';
    const format = (value, options) => new Intl.DateTimeFormat('es-PE', { timeZone: 'America/Lima', ...options }).format(new Date(value));
    const fileUrl = (id, action) => {
        const url = new URL(root.dataset.recordingsEndpoint, location.href);
        url.searchParams.set('action', action); url.searchParams.set('id', id);
        return url.href;
    };
    const stopPlayer = () => {
        const video = find('[data-library-video]');
        video.pause(); video.removeAttribute('src'); video.load();
        find('[data-library-player]').hidden = true;
    };
    const remember = () => {
        const url = new URL(location.href);
        for (const [key, value] of Object.entries({ recordings_month: month, recordings_date: date, recordings_hour: hour, recordings_page: page })) {
            if (value === null) url.searchParams.delete(key); else url.searchParams.set(key, value);
        }
        history.replaceState(history.state, '', url);
    };
    const setBusy = value => {
        busy = value;
        find('#security-panel-recordings').setAttribute('aria-busy', String(value));
        root.querySelectorAll('[data-security-recording-action],[data-library-day],[data-library-hour],[data-library-month]').forEach(button => {
            const action = button.dataset.securityRecordingAction;
            button.disabled = value || (action === 'previous-page' && page <= 1) || (action === 'next-page' && !hasMore)
                || (action === 'previous-month' && (!month || month === '1000-01')) || (action === 'next-month' && (!month || month === '9998-12'));
        });
    };
    const request = async (action, fields, signal) => {
        // Local webcam recordings are not DVR footage. Keep this library empty
        // until a DVR history source is integrated; never query the webcam list.
        if (root.dataset.recordingsSource === 'dvr-pending') {
            if (action === 'calendar') {
                const current = new Intl.DateTimeFormat('sv-SE', { timeZone: 'America/Lima' }).format(new Date()).slice(0, 7);
                return { month: fields.month || current, days: [], latest_date: null };
            }
            return { items: [], total: 0, day_total: 0, page_size: 20, has_more: false,
                hours: Array.from({ length: 24 }, (_, hour) => ({ hour, count: 0 })) };
        }
        const url = new URL(root.dataset.recordingsEndpoint, location.href);
        url.searchParams.set('action', action); url.searchParams.set('parking_id', root.dataset.parking);
        for (const [key, value] of Object.entries(fields)) if (value !== null) url.searchParams.set(key, value);
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' }, signal });
        if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) throw new Error('La sesión terminó o el servicio no está disponible.');
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'No se pudieron consultar las grabaciones.');
        return data;
    };
    const button = (className, text, attribute, value, pressed) => {
        const result = node('button', className, text); result.type = 'button';
        result.setAttribute(attribute, value); result.setAttribute('aria-pressed', String(pressed));
        return result;
    };
    const drawCalendar = () => {
        find('[data-library-month]').value = month;
        find('[data-library-month-title]').textContent = format(month + '-01T12:00:00-05:00', { month: 'long', year: 'numeric' });
        const container = find('[data-library-days]'); container.replaceChildren();
        const first = new Date(month + '-01T12:00:00-05:00');
        for (let index = 0; index < (first.getUTCDay() + 6) % 7; index++) {
            const placeholder = node('span', 'camera-library__day-placeholder'); placeholder.setAttribute('aria-hidden', 'true'); container.append(placeholder);
        }
        const [year, number] = month.split('-').map(Number);
        const limit = new Date(Date.UTC(year, number, 0)).getUTCDate();
        for (let day = 1; day <= limit; day++) {
            const value = month + '-' + String(day).padStart(2, '0');
            const count = days.find(item => item.date === value)?.count || 0;
            const item = button('camera-library__day' + (count ? ' has-recordings' : ''), undefined, 'data-library-day', value, date === value);
            item.setAttribute('aria-label', `${format(value + 'T12:00:00-05:00', { dateStyle: 'full' })}, ${count} vídeos`);
            item.append(node('span', 'camera-library__day-number', day), node('span', 'camera-library__day-count', count || '—'));
            container.append(item);
        }
        find('[data-library-calendar-status]').textContent = days.length ? `${days.length} ${days.length === 1 ? 'día' : 'días'} con vídeos guardados.` : 'Este mes no tiene grabaciones guardadas.';
    };
    const drawDay = data => {
        const hours = find('[data-library-hours]'); hours.replaceChildren();
        for (const entry of [{ hour: null, count: data.day_total }, ...data.hours]) {
            const text = entry.hour === null ? 'Todas las horas' : String(entry.hour).padStart(2, '0') + ':00';
            const item = button('camera-library__hour' + (entry.hour === null ? ' camera-library__hour--all' : ''), text, 'data-library-hour', entry.hour ?? 'all', hour === entry.hour);
            item.setAttribute('aria-label', `${text}, ${entry.count} vídeos`);
            item.append(node('span', 'camera-library__hour-count', entry.count)); hours.append(item);
        }
        find('[data-library-date]').textContent = format(date + 'T12:00:00-05:00', { dateStyle: 'full' });
        const list = find('[data-library-list]'); list.replaceChildren();
        for (const item of data.items) {
            const article = node('article', 'camera-recording-item');
            const meta = node('div', 'camera-recording-meta');
            meta.append(node('strong', '', 'Cámara del equipo · ' + format(item.started_at, { dateStyle: 'short', timeStyle: 'medium' })),
                node('p', '', `${Math.round(item.duration_ms / 1000)} s · ${(item.byte_size / 1048576).toFixed(2)} MB · ${item.format.toUpperCase()}`));
            const actions = node('div', 'camera-recording-actions');
            const play = node('button', 'camera-hmi-primary', 'Reproducir'); play.type = 'button';
            play.addEventListener('click', () => {
                stopPlayer();
                const video = find('[data-library-video]');
                find('[data-library-player]').hidden = false;
                find('[data-library-player-title]').textContent = 'Grabación · ' + format(item.started_at, { dateStyle: 'short', timeStyle: 'medium' });
                video.src = fileUrl(item.id, 'play'); video.load();
                find('[data-library-player-title]').focus({ preventScroll: true });
                find('[data-library-player]').scrollIntoView({ block: 'nearest', behavior: 'instant' });
                video.play().catch(error => { if (error.name !== 'AbortError') find('[data-library-feedback]').textContent = 'Pulsa Reproducir en el vídeo para iniciarlo.'; });
            });
            const download = node('a', 'btn btn-outline-primary', 'Descargar'); download.href = fileUrl(item.id, 'download'); download.download = '';
            actions.append(play, download); article.append(meta, actions); list.append(article);
        }
        const total = data.total, size = data.page_size;
        hasMore = data.has_more;
        find('[data-library-empty]').hidden = total > 0;
        find('[data-library-empty]').textContent = hour === null ? 'No hay grabaciones guardadas para este día.' : 'Esta hora no tiene grabaciones guardadas.';
        find('[data-library-summary]').textContent = total ? `Mostrando ${(page - 1) * size + 1}–${Math.min(page * size, total)} de ${total} vídeos.` : 'No hay vídeos disponibles para el filtro seleccionado.';
        find('[data-library-pagination]').hidden = total <= size;
        find('[data-library-page]').textContent = `Página ${page} de ${Math.max(1, Math.ceil(total / size))}`;
    };
    const load = async (calendar = false) => {
        controller?.abort(); controller = new AbortController();
        const current = ++sequence, signal = controller.signal;
        const activeController = controller;
        const timeout = setTimeout(() => activeController.abort(), 20000);
        const origin = document.activeElement;
        const focusAttribute = ['data-library-day', 'data-library-hour', 'data-security-recording-action', 'data-library-month'].find(key => origin?.hasAttribute(key));
        const focusValue = focusAttribute ? origin.getAttribute(focusAttribute) : '';
        setBusy(true); stopPlayer();
        find('[data-library-list]').replaceChildren(); find('[data-library-hours]').replaceChildren();
        find('[data-library-empty]').hidden = true; find('[data-library-pagination]').hidden = true;
        find('[data-library-summary]').textContent = '';
        find('[data-library-feedback]').textContent = 'Consultando grabaciones…'; find('[data-library-error]').hidden = true;
        try {
            if (calendar) {
                const data = await request('calendar', { month }, signal);
                if (current !== sequence) return;
                month = data.month; days = data.days;
                if (!date?.startsWith(month)) { date = data.latest_date?.startsWith(month) ? data.latest_date : (days.at(-1)?.date || month + '-01'); page = 1; hour = null; }
                drawCalendar();
            }
            let data = await request('list', { date, hour, page }, signal);
            if (current !== sequence) return;
            const last = Math.max(1, Math.ceil(data.total / data.page_size));
            if (page > last) { page = last; data = await request('list', { date, hour, page }, signal); }
            if (current !== sequence) return;
            drawDay(data); loaded = true; remember(); find('[data-library-feedback]').textContent = '';
        } catch (error) {
            if (current !== sequence) return;
            find('[data-library-error]').hidden = false;
            find('[data-library-error]').textContent = (error.name === 'AbortError' ? 'La consulta tardó demasiado.' : error.message) + ' Pulsa Actualizar grabaciones para reintentar.';
            find('[data-library-feedback]').textContent = 'No se pudo completar la consulta; no se ha confirmado que esté vacía.';
        } finally {
            clearTimeout(timeout);
            if (current === sequence) {
                setBusy(false);
                if (focusAttribute && (document.activeElement === document.body || document.activeElement === origin)) {
                    root.querySelectorAll(`[${focusAttribute}]`).forEach(item => { if (item.getAttribute(focusAttribute) === focusValue && !item.disabled) item.focus({ preventScroll: true }); });
                }
            }
        }
    };
    const show = section => {
        root.querySelectorAll('[data-security-tab]').forEach(tab => { const active = tab.dataset.securityTab === section; tab.setAttribute('aria-selected', String(active)); tab.tabIndex = active ? 0 : -1; });
        root.querySelectorAll('[data-security-panel]').forEach(panel => { panel.hidden = panel.dataset.securityPanel !== section; });
        const url = new URL(location.href);
        if (section === 'recordings') url.searchParams.set('camera_section', section); else url.searchParams.delete('camera_section');
        history.replaceState(history.state, '', url);
        if (section !== currentSection) document.dispatchEvent(new CustomEvent('security-camera-section', { detail: section }));
        currentSection = section;
        if (section === 'recordings' && !loaded && !busy) load(true);
        if (section === 'live') stopPlayer();
    };
    root.addEventListener('click', event => {
        const target = event.target.closest('button'); if (!target || target.disabled) return;
        if (target.dataset.securityTab) { show(target.dataset.securityTab); return; }
        if (busy) return;
        if (target.dataset.libraryDay) { date = target.dataset.libraryDay; hour = null; page = 1; drawCalendar(); load(); }
        else if (target.dataset.libraryHour) { hour = target.dataset.libraryHour === 'all' ? null : Number(target.dataset.libraryHour); page = 1; load(); }
        else {
            const action = target.dataset.securityRecordingAction;
            if (action === 'refresh') load(true);
            if (action === 'previous-page' || action === 'next-page') { page += action === 'next-page' ? 1 : -1; load(); }
            if (action === 'previous-month' || action === 'next-month') {
                const next = new Date(month + '-01T12:00:00Z'); next.setUTCMonth(next.getUTCMonth() + (action === 'next-month' ? 1 : -1));
                month = next.toISOString().slice(0, 7); date = null; hour = null; page = 1; load(true);
            }
        }
    });
    root.addEventListener('keydown', event => {
        const tabs = [...root.querySelectorAll('[data-security-tab]')];
        const index = tabs.indexOf(event.target);
        if (index < 0 || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault(); const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
        tabs[next].focus(); show(tabs[next].dataset.securityTab);
    });
    find('[data-library-month]').addEventListener('change', event => {
        if (!validMonth(event.target.value)) { event.target.value = month || ''; return; }
        month = event.target.value; date = null; hour = null; page = 1; load(true);
    });
    find('[data-library-video]').addEventListener('error', () => { if (!find('[data-library-player]').hidden) find('[data-library-feedback]').textContent = 'No se pudo reproducir el vídeo. Puedes intentar descargarlo.'; });
    window.addEventListener('pagehide', () => { sequence++; controller?.abort(); stopPlayer(); });
    show(saved.get('camera_section') === 'recordings' ? 'recordings' : 'live');
});
