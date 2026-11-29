# Guía de validación manual del rol Personal de seguridad

## Requisitos previos

1. Mantenerse en `feature/rol-personal-seguridad`.
2. Respaldar y verificar la base antes de cualquier migración.
3. Usar preferentemente una copia de `devioz_parking` o una base de pruebas.
4. Configurar XAMPP con Apache y MariaDB; no publicar credenciales en capturas.

## Preparación

1. Verificar el respaldo mediante una restauración controlada.
2. Aplicar `database/migrations/20261129_security_role.sql` con una cuenta de migración autorizada.
3. No ejecutar la reversión mientras existan usuarios `security`.
4. Abrir `http://localhost/devioz-parking-php/`.

## Crear la cuenta

1. Iniciar sesión como administrador.
2. Ir a **Usuarios** y elegir **Nuevo personal de seguridad**.
3. Usar datos sintéticos o autorizados y una contraseña temporal segura.
4. Confirmar que aparece el rol «Personal de seguridad» y un evento de auditoría.

## Validación del rol

1. Iniciar sesión con la nueva cuenta: debe redirigir a `/frontend/security/dashboard.php`.
2. Comprobar métricas de plazas, ingresos, salidas y reservas; no debe aparecer dinero.
3. En Reservas, buscar una placa y revisar vigencia/pago. Registrar ingreso solo con reserva confirmada, vigente, pagada y sin cancelación pendiente.
4. Registrar salida y comprobar reserva, plaza y auditoría.
5. En Espacios, revisar estados sin controles de edición.
6. En Vehículos, buscar por placa y comprobar que no existan botones de modificación.
7. En Cámaras, verificar lectura y reproducción. La imagen física requiere puente/DVR real.
8. Verificar perfil, preferencias, notificaciones, tema claro/oscuro y cierre de sesión.

## URLs que deben rechazarse

Con una sesión `security`, abrir directamente:

- `/frontend/admin/pagos.php`
- `/frontend/admin/usuarios.php`
- `/frontend/admin/finanzas.php`
- `/frontend/admin/auditoria.php`
- `/frontend/admin/nuevo-administrador.php`
- `/frontend/admin/nuevo-personal-seguridad.php`

También deben rechazarse peticiones directas para aprobar/rechazar pagos, resolver cancelaciones, cerrar mensualidades, crear/modificar/eliminar cámaras y crear grabaciones.

## Regresión por rol

- Administrador: pagos, cancelaciones, usuarios, finanzas, auditoría y configuración de cámaras siguen disponibles.
- Conductor: vehículos propios, reserva, pago, renovación, cancelación, historial y configuración siguen disponibles.

## Capturas recomendadas

Panel de seguridad sin finanzas; menú completo; reservas con habilitación de ingreso; plaza antes/después; vehículo consultado; cámara en vivo o mensaje verificable de dependencia; rechazo 403 de Finanzas; auditoría del ingreso/salida; cuenta de seguridad en Usuarios.

## Reversión

1. Desactivar temporalmente las cuentas `security` y acordar su tratamiento.
2. Para una reversión completa, eliminar o reasignar esas cuentas solo con autorización y respaldo.
3. Ejecutar `database/rollbacks/20261129_security_role.sql`; el script se detiene si aún existen cuentas `security`.
4. Volver al commit estable únicamente mediante Git no destructivo; no usar `reset --hard`.
