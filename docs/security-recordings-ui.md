# Grabaciones del DVR para seguridad

El apartado de seguridad conserva las pestañas Cámaras y Grabaciones y el diseño
de calendario del administrador. Por solicitud del usuario, no consulta ni muestra
la biblioteca local de la cámara del equipo: esos archivos no son grabaciones del
DVR. Los originales permanecen intactos y la vista del administrador no cambia.

La vista declara `data-recordings-source="dvr-pending"`. En este modo el calendario
se presenta vacío, sin peticiones de calendario, listado, reproducción o descarga
de la biblioteca local. La nota informa explícitamente que el historial del DVR
todavía no está integrado. Los recuentos vacíos no afirman que el DVR no tenga
grabaciones: la aplicación aún no consulta ese historial.

Se mantiene la navegación por mes/hora, el tema y la persistencia de URL. No se
añaden acciones de escritura ni cambios de permisos, SQL o migraciones. Para
activar vídeos del DVR se necesita integrar su fuente real; no basta con cambiar
la marca de la vista para reutilizar los vídeos locales.

## Comprobación

```powershell
& C:\xampp\php\php.exe tools\quality.php
$env:PHP_BIN = 'C:\xampp\php\php.exe'
$env:UI_BROWSER_CHANNEL = 'msedge'
node tests/ui/security-recordings.cjs
node tests/ui/security-cameras.cjs
```

Puede utilizarse el Node de `tools/runtime` si no está en PATH. Las pruebas utilizan
la fixture CLI y el layout real, sin PDO ni acceso al DVR. La prueba de grabaciones
rechaza cualquier petición a la biblioteca local y verifica que no aparezcan
archivos, enlaces de descarga ni fuentes de reproducción, incluso al actualizar,
navegar el calendario o recargar. Cubre claro/oscuro a 1440, 390 y 320 px y contraste
con Axe. Las capturas quedan en `test-results/security-recordings/`, fuera de Git.
