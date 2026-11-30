<?php

declare(strict_types=1);

?>
<section id="security-panel-recordings" role="tabpanel" aria-labelledby="security-tab-recordings" data-security-panel="recordings" tabindex="0" hidden>
    <section class="camera-hmi-panel camera-recordings-panel" aria-labelledby="security-recordings-title">
        <div class="camera-recordings-heading"><div><h3 id="security-recordings-title">Grabaciones guardadas</h3><p>Elige un día y una hora para encontrar y reproducir tus vídeos.</p></div><button type="button" data-security-recording-action="refresh"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Actualizar grabaciones</button></div>
        <p class="camera-library__note">Horas de Lima. Aquí se consultan los vídeos locales guardados en el sistema. Los intervalos sin vídeos no tienen grabación disponible; el historial del DVR aún no está integrado.</p>
        <p data-library-feedback role="status" aria-live="polite"></p>
        <div class="camera-library__layout">
            <section class="camera-library__calendar" aria-labelledby="security-month-title">
                <div class="camera-library__month-controls">
                    <button type="button" data-security-recording-action="previous-month" aria-label="Mes anterior"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <label for="security-recordings-month">Mes de grabaciones<input type="month" id="security-recordings-month" data-library-month min="1000-01" max="9998-12"></label>
                    <button type="button" data-security-recording-action="next-month" aria-label="Mes siguiente"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
                <h4 id="security-month-title" data-library-month-title>Calendario de grabaciones</h4>
                <div class="camera-library__weekdays" aria-hidden="true"><span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span><span>Dom</span></div>
                <div class="camera-library__days" data-library-days role="group" aria-label="Días del mes"></div>
                <p class="camera-library__calendar-status" data-library-calendar-status></p>
                <p class="camera-webcam-error" data-library-error role="alert" hidden></p>
            </section>
            <section class="camera-library__detail" aria-labelledby="security-selected-date">
                <h4 id="security-selected-date" data-library-date>Selecciona un día</h4>
                <p class="camera-library__hours-label" id="security-hours-label">Filtrar por hora</p>
                <div class="camera-library__hours" data-library-hours role="group" aria-labelledby="security-hours-label"></div>
                <p class="camera-library__summary" data-library-summary role="status" aria-live="polite"></p>
                <p class="camera-recordings-empty" data-library-empty>Aún no hay grabaciones guardadas.</p>
                <div class="camera-recordings-list" data-library-list></div>
                <nav class="camera-library__pagination" data-library-pagination aria-label="Páginas de grabaciones" hidden><button type="button" data-security-recording-action="previous-page">Anterior</button><span data-library-page></span><button type="button" data-security-recording-action="next-page">Siguiente</button></nav>
            </section>
        </div>
        <div class="camera-recordings-player" data-library-player hidden>
            <h4 data-library-player-title tabindex="-1">Grabación seleccionada</h4>
            <video data-library-video controls playsinline preload="metadata" aria-label="Reproducción de la grabación guardada"></video>
        </div>
    </section>
</section>
