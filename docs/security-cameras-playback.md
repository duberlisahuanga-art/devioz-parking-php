# Vídeo de referencia en cámaras de seguridad

La vista de seguridad utiliza el protocolo configurado de cada cámara: WebRTC
mediante el reproductor autenticado existente o HLS mediante la misma versión
de hls.js que el administrador (1.6.13), con alternativa HLS nativa del navegador.
Antes intentaba abrir también las fuentes HLS como WebRTC.

Únicamente Zona A puede utilizar el vídeo público de prueba ya incluido en
`database/sql/seeds.sql`: `https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8`.
El texto del reproductor lo identifica como vídeo de referencia, ajeno al
estacionamiento. El botón «Ver vídeo de referencia» permite abrirlo explícitamente
en Zona A, sin guardar ni sustituir su configuración. Zona B, C y D no tienen
botón de referencia ni utilizan esa muestra, aunque esté guardada como su URL HLS.
Una zona sin fuente real muestra «Sin señal del DVR configurada».
«Reconectar» vuelve a la fuente configurada. Las cámaras inactivas no se reproducen.
Un fallo de una fuente real se informa como error, sin reemplazarla silenciosamente.

Se conservan `require_security()`, el CSRF del reproductor WebRTC, el acceso a
grabaciones autorizadas y las restricciones de solo lectura. No se modifican
permisos, controladores, datos, DVR ni archivos del administrador. El vídeo público
necesita conexión a Internet y disponibilidad del servidor de prueba.

## Comprobación reproducible

```powershell
& C:\xampp\php\php.exe tools\quality.php
$env:PHP_BIN = 'C:\xampp\php\php.exe'
$env:UI_BROWSER_CHANNEL = 'msedge'
node tests/ui/security-cameras.cjs
```

Puede utilizarse el Node local de `tools/runtime` si no está en PATH. La fixture
CLI sustituye datos y autenticación para renderizar la vista con el layout real,
sin bootstrap, PDO, DVR ni grabaciones reales. WebRTC se simula para verificar
la selección del protocolo y la liberación del reproductor; no prueba señal del DVR.
HLS utiliza el reproductor real y un segmento real de la muestra pública.

La prueba admite las copias de Bootstrap de `security-dashboard-ui.md`, más
`tools/runtime/hls-security.min.js` y `tools/runtime/security-reference.ts`.
Este último es el primer segmento del perfil ligero de la muestra pública:
`https://test-streams.mux.dev/x36xhzz/url_2/url_526/193039199_mp4_h264_aac_ld_7.ts`.
Si no están presentes, se solicitan los recursos públicos originales. Las copias
y capturas de `test-results/security-cameras/` están fuera de Git.

Se verifica reproducción HLS con dimensiones de vídeo válidas, identificación de
referencia, fuentes vacías, cámara inactiva, reconexión y liberación de WebRTC,
consulta de grabaciones, fallo HLS y recuperación y lista vacía. La revisión visual
cubre claro/oscuro, 1440 y 390 px, sin desbordamiento horizontal de la página.
Queda pendiente la validación del usuario con sus cámaras y configuración reales.

Validación del 29/11/2026: pasaron las cuatro combinaciones de tema/ancho y los
casos de error, recuperación y lista vacía, sin errores JavaScript. `quality.php`
terminó con `BASELINE OK`: 142 archivos PHP, 11 casos de ingreso, 7 pruebas
PHPUnit y PHPStan sin errores; conserva advertencias previas de estilo.
