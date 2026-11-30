# Dashboard del personal de seguridad

El dashboard presenta indicadores de capacidad y actividad, distribución de
plazas, mapa por estado, movimientos recientes y accesos a los módulos del rol.
Conserva la navegación, el selector de tema y la autorización `require_security()`.

## Interacciones

- La leyenda muestra Disponibles, Ocupadas y Reservadas. El estado interno
  de mantenimiento se conserva en el mapa y los datos, sin añadir un filtro
  de mantenimiento a la distribución.
- Pulsar un estado de la distribución filtra las plazas del mapa. Volver a
  pulsarlo o usar «Mostrar todas» restablece la vista.
- Pulsar una plaza muestra su código, estado y piso. Los botones admiten teclado
  y exponen su selección con `aria-pressed`. Un filtro que oculta la plaza
  seleccionada limpia esa selección.
- La búsqueda filtra las últimas diez reservas con movimientos de hoy por el
  texto visible, incluyendo placa, plaza, conductor y número de reserva. Ignora
  mayúsculas y tildes; no consulta el historial completo.
- «Actualizar» vuelve a consultar la página. La hora se muestra en America/Lima;
  los indicadores representan la consulta, sin prometer actualización en vivo.
- Los accesos rápidos abren las pantallas existentes de reservas y accesos,
  plazas, vehículos y cámaras. Los ingresos y salidas se registran en el módulo
  existente con sus validaciones de servidor.

El controlador reutiliza `Space::allDetailed()` para proporcionar el mapa.
La vista elimina filas duplicadas por ID de plaza. Se reutiliza la consulta
existente, sin añadir SQL, migraciones ni cambios en transiciones de reserva,
pagos o permisos.
La consulta de la página conserva el mantenimiento de reservas que ya ejecutaba
el controlador; las pruebas de interfaz no invocan ese flujo.

## Pruebas reproducibles sin base de datos

```powershell
& C:\xampp\php\php.exe tools\quality.php
$env:PHP_BIN = 'C:\xampp\php\php.exe'
$env:UI_BROWSER_CHANNEL = 'msedge'
node tests/ui/security-dashboard.cjs
```

Si Node no está en PATH, se puede usar el ejecutable local disponible en
`tools/runtime/node-v22.23.3-win-x64/node.exe`. Las dependencias de navegador son
las de `package.json`. Sin `UI_BROWSER_CHANNEL` se utiliza Chromium de Playwright.

La fixture `tests/fixtures/security-dashboard-ui.php` sólo acepta CLI y usa datos
sintéticos con el layout real. Sustituye bootstrap, autenticación, notificaciones
y controlador; nunca abre PDO ni ejecuta mantenimiento. El navegador sirve los
archivos locales mediante interceptación, sin levantar servicios. Las peticiones
a los módulos operativos no se ejecutan.

Bootstrap e iconos se obtienen de las mismas URLs públicas usadas por la aplicación.
Para ejecución sin red se admiten copias en el directorio ignorado `tools/runtime`:
`bootstrap-security.min.css`, `bootstrap-security.bundle.min.js`,
`bootstrap-security-icons.css` y `bootstrap-security-icons.woff2`.

La prueba cubre claro/oscuro a 1440, 1024, 768, 390 y 320 px, filtros, selección
por teclado, búsqueda sin tildes, estados de movimientos, plazas duplicadas,
estados vacíos, errores JavaScript y desbordamiento de la página. Axe comprueba
contraste, nombres de botones, etiquetas y atributos ARIA dentro del dashboard.
Las capturas se guardan en `test-results/security-dashboard/` (fuera de Git).

Esta evidencia corresponde a la interfaz con datos sintéticos. La validación
visual del usuario y la comprobación del flujo autenticado con datos reales
siguen siendo independientes; no certifica accesibilidad ni producción.

Validación del 29/11/2026: `tools/quality.php` terminó con `BASELINE OK`
(140 archivos PHP, 11 casos de ingreso, 7 pruebas PHPUnit y PHPStan sin errores).
PHPCS conserva advertencias en archivos ajenos al cambio. Las diez combinaciones
de tema y ancho, más el estado vacío, pasaron en Edge con Bootstrap e iconos.
