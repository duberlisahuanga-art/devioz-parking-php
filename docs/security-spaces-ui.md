# Croquis de espacios para seguridad

La página `frontend/security/espacios.php` presenta el croquis del administrador
con los mismos componentes de `styles.css`: indicadores, avenida, entrada/salida,
tres filas de 13/13/14 plazas, carriles, leyenda y panel lateral de detalle.
No modifica la página del administrador ni sus archivos compartidos.

La consulta sigue pasando por `SecurityController::spaces()` y `require_security()`.
No se añaden acciones de escritura, cambios de permisos, SQL ni migraciones.
Las filas duplicadas del modelo se eliminan por ID únicamente al presentar el mapa.

Seleccionar una plaza reutiliza el manejador de `app.js` para mostrar conductor,
vehículo, vigencia, estado de pago, monto y reserva. Los estados libre y mantenimiento
muestran sus mensajes, sin conservar visible el detalle de una reserva anterior.
Los botones admiten teclado y exponen su selección mediante `aria-pressed`.

Se reutiliza `parking-live.js` para consultar los datos cada 30 segundos y al volver
a la pestaña. Conserva la selección al actualizar estado, datos de detalle y
contadores. Informa un fallo de actualización sin borrar los datos y vuelve a
intentar. El croquis mantiene desplazamiento por fila en pantallas pequeñas; el
panel de detalle se coloca debajo. No implica una actualización instantánea.

## Verificación sin base de datos

```powershell
& C:\xampp\php\php.exe tools\quality.php
$env:PHP_BIN = 'C:\xampp\php\php.exe'
$env:UI_BROWSER_CHANNEL = 'msedge'
node tests/ui/security-spaces.cjs
```

Puede usarse el Node local de `tools/runtime` si no está en PATH. La prueba usa
las dependencias de `package.json`, el layout real y una fixture CLI sintética;
intercepta las peticiones y nunca carga bootstrap, PDO ni mantenimiento. Bootstrap
y sus iconos pueden usar las copias locales descritas en `security-dashboard-ui.md`.

Cobertura: temas claro/oscuro, anchos 1920/1440/768/390/320, las tres filas, selección
por teclado, información escapada, pago pendiente, auto/moto, los cuatro estados,
contraste y atributos ARIA con Axe, ausencia de desbordamiento de página, actualización
del detalle seleccionado y contadores, fallo de red y recuperación, y mapa vacío.
Las capturas quedan en `test-results/security-spaces/`, fuera de Git.

La prueba de actualización usa el evento de visibilidad que llama a la misma función
del intervalo de 30 segundos. No ejecuta el flujo autenticado con datos reales;
la validación visual y funcional del usuario queda pendiente.

Validación del 29/11/2026: `quality.php` terminó con `BASELINE OK` (141 archivos
PHP, 11 casos de ingreso, 7 pruebas PHPUnit y PHPStan sin errores; advertencias
de estilo previas en archivos ajenos). Las diez combinaciones de tema/ancho y
las pruebas de actualización, fallo de red, recuperación y estado vacío pasaron
en Edge, sin errores JavaScript y con Bootstrap e iconos cargados.
