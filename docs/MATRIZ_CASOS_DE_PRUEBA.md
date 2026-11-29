# Matriz de casos de prueba del rol Personal de seguridad

| Código | Rol | Módulo | Caso de prueba | Resultado esperado | Resultado obtenido | Estado | Evidencia |
|---|---|---|---|---|---|---|---|
| CP-AUT-001 | Seguridad | Autenticación | Reconocer rol `security` | Permiso específico y operativo | Cumplido | Aprobado | `tests/integration.php` |
| CP-ADM-001 | Admin | Usuarios | Crear cuenta de seguridad | Cuenta activa y auditada | Cumplido | Aprobado | Integración aislada |
| CP-SEG-001 | Seguridad | Dashboard | Consultar métricas operativas | Datos reales sin finanzas | Cumplido en backend | Aprobado | `SecurityController::dashboard` e integración |
| CP-SEG-002 | Seguridad | Reservas | Consultar reservas | Acceso permitido | Cumplido | Aprobado | Integración aislada |
| CP-SEG-003 | Seguridad | Pagos | Acceso administrativo directo | HTTP 403/denegación | Denegado por `require_admin()` | Aprobado | Integración aislada |
| CP-SEG-004 | Seguridad | Finanzas | Acceso administrativo directo | HTTP 403/denegación | Denegado | Aprobado | Integración aislada |
| CP-SEG-005 | Seguridad | Cancelaciones | Resolver solicitud | Denegación | Denegado | Aprobado | Integración aislada |
| CP-SEG-006 | Seguridad | Reservas | Cerrar mensualidad | Denegación | Denegado | Aprobado | Integración aislada |
| CP-SEG-007 | Seguridad | Cámaras | Consultar canales | Acceso de lectura | Cumplido | Aprobado | Integración aislada |
| CP-SEG-008 | Seguridad | Cámaras | Configurar canal | Denegación | Denegado | Aprobado | Integración aislada |
| CP-SEG-009 | Seguridad | Grabaciones | Crear grabación | Denegación | Denegado | Aprobado | Integración aislada |
| CP-SEG-010 | Seguridad | Navegador | Redirección y URLs directas | Panel seguridad y 403 administrativo | No ejecutado: fixture previo existente | Pendiente de validación | `tests/browser/security-role.spec.js` |
| CP-CON-001 | Conductor | Regresión | Flujos existentes | Sin regresiones | Baseline e integración correctos | Aprobado | `tools/quality.php`, 126 comprobaciones |
| CP-CON-002 | Conductor | Reservas | Reservar dos plazas con el mismo vehículo | Rechazar la segunda y conservar su plaza disponible | Cumplido | Aprobado | `tests/integration.php` |
| CP-CON-003 | Conductor | Reservas | Mostrar vehículos con reserva vigente en el selector | Excluirlos del selector | Cumplido | Aprobado | `Vehicle::availableForReservation` |
| CP-CAM-001 | Seguridad | DVR | Vídeo físico | Imagen real disponible | Requiere DVR/puente/red | Pendiente de validación | Validación manual |

## Ejecuciones realizadas

- `C:\xampp\php\php.exe tools\quality.php`: **BASELINE OK**, 139 archivos PHP, política 11/11, PHPUnit 7 pruebas/13 aserciones, PHPStan sin errores; advertencias de estilo no bloqueantes.
- `C:\xampp\php\php.exe tests\integration.php`: **126 comprobaciones correctas** sobre una base temporal eliminada al finalizar.
- E2E Playwright: no ejecutado porque `backend/storage/browser-fixture.json` ya existía antes del intento y no se eliminó para preservar trabajo ajeno.
