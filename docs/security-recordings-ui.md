# Apartado de grabaciones para seguridad

`frontend/security/camaras.php` separa «Cámaras en vivo» y «Grabaciones» mediante
pestañas accesibles. Grabaciones utiliza los componentes visuales existentes del
administrador: calendario mensual, días con recuentos, 24 horas y «Todas las horas»,
listado paginado, reproducción integrada y descarga autorizada.

La biblioteca usa exclusivamente `frontend/security/grabaciones.php`, cuyas acciones
`calendar`, `list`, `play` y `download` ya estaban implementadas. Genera sus enlaces
a partir del ID público para usar el endpoint de seguridad, sin abrir los enlaces
del administrador que devuelve el DTO compartido. Se conservan los permisos
existentes de servidor y no se modifican servicios, SQL, archivos del administrador
ni la base de datos.

Las fechas se muestran en America/Lima. La URL conserva pestaña, mes, día, hora y
página al recargar. La selección de días u horas reinicia la paginación; el cambio
de filtro detiene la reproducción anterior. La biblioteca cancela consultas
obsoletas, informa errores sin confundirlos con una lista vacía y permite reintentar.

Al abrir Grabaciones se detienen los reproductores de cámaras; al volver a Cámaras
en vivo se reconectan sus fuentes. Cambiar de pestaña también detiene el vídeo
guardado. Las pestañas admiten flechas izquierda/derecha, Inicio y Fin.

Este apartado consulta vídeos locales ya guardados. No inicia grabación automática,
no permite crear/eliminar/recortar vídeos y no integra el historial del DVR.

## Comprobación sin datos reales

```powershell
& C:\xampp\php\php.exe tools\quality.php
$env:PHP_BIN = 'C:\xampp\php\php.exe'
$env:UI_BROWSER_CHANNEL = 'msedge'
node tests/ui/security-recordings.cjs
node tests/ui/security-cameras.cjs
```

Se puede usar Node de `tools/runtime` si no está en PATH. La primera prueba requiere
FFmpeg en PATH, `FFMPEG_BIN` o el ejecutable local `tools/runtime/ffmpeg-9.0.2/ffmpeg.exe`.
Genera en memoria un WebM azul de un segundo, sin leer grabaciones reales. Se usa
la fixture CLI de cámaras y respuestas sintéticas del calendario/biblioteca.
Las consultas se interceptan. Para validar la descarga nativa se levanta un
servidor HTTP efímero en `127.0.0.1`, que sólo entrega el WebM sintético desde
memoria y se cierra al terminar. No hay PDO, sesiones reales ni acceso al DVR.

La prueba verifica ambos temas a 1440, 768, 390 y 320 px; filtros, paginación,
persistencia de URL, reproducción WebM, descarga, teclado, contraste con Axe,
errores y recuperación y mes vacío. Verifica que todas las peticiones de biblioteca
sean GET al endpoint de seguridad. Las capturas se guardan fuera de Git en
`test-results/security-recordings/`. La prueba de cámaras comprueba además el
regreso a la reproducción HLS tras cambiar de pestaña.

Queda pendiente la validación visual y funcional del usuario con sus vídeos reales.

Validación del 29/11/2026: pasaron las ocho combinaciones de tema/ancho de la
biblioteca, los casos de error/recuperación y mes vacío y las cuatro combinaciones
de regresión de cámaras, sin errores JavaScript. `quality.php` terminó con
`BASELINE OK`: 143 archivos PHP, 11 casos de ingreso, 7 pruebas PHPUnit y PHPStan
sin errores; mantiene advertencias de estilo previas en archivos ajenos.
