# Actualización del rol Personal de seguridad

## 1. Resumen ejecutivo

Se incorporó el rol técnico `security` con panel operativo propio y mínimo privilegio. Puede consultar reservas, plazas y vehículos, registrar ingresos/salidas y monitorear cámaras/grabaciones autorizadas. No puede gestionar pagos, cancelaciones, usuarios, finanzas, auditoría administrativa ni configuración de cámaras. La implementación permanece en `feature/rol-personal-seguridad`, sin integración ni publicación remota.

## 2. Objetivo

Separar el control vehicular y la vigilancia de las responsabilidades administrativas y financieras, conservando las reglas existentes de DEVIOZ PARKING.

## 3. Estado inicial

Existían `admin` y `driver`; `users.role` era `ENUM('admin','driver')`; ingreso/salida y cámaras exigían administrador; no existía panel de seguridad.

## 4. Estado final

El código admite `admin`, `security` y `driver`; contiene rutas `frontend/security/`, permisos de servidor, creación administrativa de cuentas, migración/reversión, notificaciones operativas y pruebas.

## 5. Arquitectura actualizada

Se mantiene el monolito PHP por capas. Se añadió `SecurityController`, vistas del rol y funciones de autorización. No se incorporó framework ni infraestructura nueva.

## 6. Tres actores

- Administrador: administración, finanzas, supervisión y respaldo operativo.
- Personal de seguridad: acceso vehicular y vigilancia con lectura acotada.
- Conductor: operaciones sobre sus propios vehículos, reservas y pagos.

## 7. Responsabilidades

La separación detallada está en [MATRIZ_ROLES_PERMISOS.md](MATRIZ_ROLES_PERMISOS.md). El menú refleja permisos, pero la autoridad se valida siempre en el backend.

## 8. Matriz definitiva

Consultar `docs/MATRIZ_ROLES_PERMISOS.md`.

## 9. Módulos del administrador

Dashboard, Reservas, Espacios, Vehículos, Pagos, Cámaras, Usuarios, Finanzas, Auditoría, Configuración y Notificaciones. Conserva ingreso/salida como respaldo.

## 10. Módulos de seguridad

Dashboard operativo, Reservas, Espacios, Vehículos, Cámaras, Configuración y Notificaciones. No existen accesos financieros o administrativos en su menú.

## 11. Módulos del conductor

Se conservan dashboard, vehículos propios, reservas, pagos, renovaciones, cancelaciones, historial, configuración y notificaciones.

## 12. Funciones compartidas

Autenticación, sesión, perfil, contraseña, preferencias, tema, notificaciones y cierre de sesión reutilizan componentes existentes.

## 13. Base de datos

Solo cambia `users.role` a `ENUM('admin','security','driver')`. No se crean tablas de personal. Las relaciones existentes continúan apuntando a `users.id`.

## 14. Migración

- Aplicación: `database/migrations/20261129_security_role.sql`.
- Reversión: `database/rollbacks/20261129_security_role.sql`.
- La reversión se detiene si existen cuentas `security`.
- No se ejecutó sobre `devioz_parking`.

## 15. Autenticación

`backend/auth/login.php` redirige `security` a `/frontend/security/dashboard.php`; `is_security()` permite resolver la ruta de panel desde la portada.

## 16. Autorización

Se añadieron `require_security()`, `require_operational_staff()` y `require_camera_viewer()`. Pagos, finanzas, usuarios, cancelaciones y configuración de cámaras conservan `require_admin()`.

## 17. Interfaces

El panel reutiliza `frontend/includes/layout.php`, Bootstrap, estilos y tema existentes. Se añadieron menús, etiquetas y páginas del rol sin una paleta alternativa.

## 18. Controladores

`SecurityController` entrega métricas, plazas y vehículos. `ReservationController::adminData`, `checkin` y `checkout` admiten personal operativo; las demás decisiones siguen administrativas.

## 19. Modelos y servicios

`User` filtra/resume el nuevo rol; notificaciones admiten ruta operativa; cámaras separan consulta de configuración; grabaciones separan lectura de creación.

## 20. Endpoints

Se añadieron `/frontend/security/{dashboard,reservas,espacios,vehiculos,camaras,grabaciones}.php`. El endpoint WebRTC existente acepta únicamente `admin` o `security`; las mutaciones administrativas siguen restringidas.

## 21. Auditoría

La creación de cuentas y los ingresos/salidas pasan por `AuditService`. El actor autenticado permanece identificable por usuario y rol.

## 22. Notificaciones

Las nuevas reservas notifican a administradores y personal de seguridad activo mediante rutas apropiadas. Pagos y cancelaciones pendientes siguen notificándose solo a administradores.

## 23. Requerimientos funcionales

Consultar [REQUERIMIENTOS_ACTUALIZADOS.md](REQUERIMIENTOS_ACTUALIZADOS.md).

## 24. Requerimientos no funcionales

Se reforzaron separación de funciones, mínimo privilegio, integridad transaccional y trazabilidad. La accesibilidad visual y el DVR requieren validación manual.

## 25. Reglas de negocio

El ingreso exige reserva confirmada, cancelación no pendiente, periodo vigente en `America/Lima` y pago aprobado. La salida exige reserva activa. Cada vehículo puede mantener como máximo una reserva `confirmed` o `active`; el vehículo se bloquea durante la creación para evitar dos plazas concurrentes. Reserva y plaza se actualizan en una transacción.

## 26. Relaciones `include` y `extend`

Ingreso incluye validar autorización. Presentar pago incluye comprobante. Aprobar/rechazar pago extienden la revisión administrativa. La sesión activa es precondición, no inclusión.

## 27. Casos de uso

Código en `docs/CASOS_DE_USO_UNIFICADO.puml` con los tres actores y generalización hacia Usuario autenticado.

## 28. Contexto

Código en `docs/DIAGRAMA_CONTEXTO_ACTUALIZADO.puml`; diferencia ingresos vehiculares de ingresos económicos.

## 29. Componentes

Código en `docs/DIAGRAMA_COMPONENTES_ACTUALIZADO.puml`; añade panel de seguridad sin inventar servicios.

## 30. Despliegue

La topología no cambia: Apache/PHP, MariaDB y navegador. Un dispositivo del puesto de seguridad es otro cliente web, no un servidor nuevo. DVR/puente permanecen como dependencia existente.

## 31. Entidad-relación

No cambia la cardinalidad ni aparecen entidades nuevas; solo se amplía el dominio de `users.role`. Basta actualizar esa enumeración en el DER académico.

## 32. Otros diagramas

El proceso de reserva mensual no cambia sustancialmente. La secuencia de validación de comprobantes continúa siendo administrativa. Ishikawa no requiere modificación por este rol.

## 33. Casos de prueba

Consultar [MATRIZ_CASOS_DE_PRUEBA.md](MATRIZ_CASOS_DE_PRUEBA.md).

## 34. Resultados reales

- Baseline: 139 PHP, ingreso 11/11, PHPUnit 7/13, PHPStan sin errores, PHPCS sin errores bloqueantes.
- Integración: 126 comprobaciones correctas en base temporal.
- E2E: pendiente porque ya existía un fixture previo que se preservó.
- DVR y revisión visual: pendientes.

## 35. Errores detectados y corregidos

La nueva lectura de cámaras reveló que el fixture de integración no preparaba columnas históricas del HMI. Se alineó el fixture con dichas columnas. También se reordenó una expectativa de auditoría porque crear la cuenta genera correctamente un evento.

## 36. Limitaciones

No se aplicó la migración operativa; no se validó DVR físico, SMTP, navegador, responsive, teclado ni accesibilidad completa; el historial propio del DVR no está integrado.

## 37. Archivos creados

Controlador y siete recursos del panel de seguridad, página administrativa de alta, migración/reversión, prueba E2E y ocho documentos técnicos/diagramas.

## 38. Archivos modificados

Autenticación, permisos, sesión, usuarios, reservas, cámaras, grabaciones, notificaciones, layout, portada, esquema, fixtures y pruebas de integración. El detalle exacto se obtiene con `git diff mejora-ui-ux-v2...feature/rol-personal-seguridad --name-status`.

## 39. Historial de commits

- `069fbeb feat(auth): incorporar rol de personal de seguridad`
- `92bdda2 feat(security): implementar panel operativo y permisos`
- `5d10558 docs: documentar rol de personal de seguridad`

## 40. Instalación y validación

Seguir [GUIA_VALIDACION_MANUAL.md](GUIA_VALIDACION_MANUAL.md). Realizar respaldo/restauración antes de aplicar la migración y crear la cuenta desde Usuarios.

## 41. Reversión

La reversión de esquema exige cero cuentas `security`. La reversión de código debe realizarse mediante commits normales o cambio de rama, sin reescribir historial.

## 42. Recomendaciones académicas

Actualizar actores, matriz de permisos, casos de uso, contexto y componentes; en despliegue explicar que solo cambia el tipo de cliente; en DER actualizar el dominio del rol; conservar actividad de reserva, secuencia de pagos e Ishikawa salvo observación docente adicional.

## 43. Capturas necesarias

Alta de cuenta, login/redirección, dashboard sin finanzas, consulta de reservas/plazas/vehículos, ingreso/salida, cámaras, configuración propia, rechazo 403, auditoría y regresión de admin/conductor.

## 44. Conclusiones

El nuevo rol aplica separación de funciones sin duplicar el dominio ni alterar las reglas económicas. La lógica automatizada pasa baseline e integración, pero la aceptación permanece pendiente de migración autorizada y validación manual del usuario. No está integrada a la rama estable ni publicada en remoto.
