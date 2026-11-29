# Requerimientos actualizados por el rol Personal de seguridad

| Código | Requerimiento | Descripción | Actor | Módulo | Estado | Evidencia técnica |
|---|---|---|---|---|---|---|
| RF-SEG-01 | Autenticar personal de seguridad | Redirigir una cuenta activa `security` a su panel | Seguridad | Autenticación | Implementado | `backend/auth/login.php`, `frontend/security/dashboard.php` |
| RF-SEG-02 | Consultar panel operativo | Mostrar plazas, movimientos y reservas sin información financiera | Seguridad | Dashboard | Implementado | `SecurityController::dashboard` |
| RF-SEG-03 | Consultar reservas | Buscar y consultar datos operativos de reservas | Seguridad | Reservas | Implementado | `ReservationController::adminData`, `frontend/security/reservas.php` |
| RF-SEG-04 | Registrar ingreso | Aplicar pago, vigencia, cancelación y estado antes de ocupar plaza | Admin/Seguridad | Reservas | Implementado | `ReservationController::checkin`, `entryBlockReason` |
| RF-SEG-05 | Registrar salida | Actualizar reserva y plaza en transacción | Admin/Seguridad | Reservas | Implementado | `ReservationController::checkout` |
| RF-SEG-06 | Consultar plazas | Visualizar estados y asociación operativa | Seguridad | Espacios | Implementado | `SecurityController::spaces` |
| RF-SEG-07 | Consultar vehículos | Buscar placa/marca/modelo y revisar autorización | Seguridad | Vehículos | Implementado | `SecurityController::vehicles` |
| RF-SEG-08 | Monitorear cámaras | Consultar canales y vídeo WebRTC si el puente está disponible | Seguridad | Cámaras | Implementado, dependiente del DVR | `CameraController::index`, `CameraBridgeService::signal` |
| RF-SEG-09 | Consultar grabaciones | Listar y reproducir grabaciones locales sin crearlas ni eliminarlas | Seguridad | Cámaras | Implementado | `frontend/security/grabaciones.php`, `CameraRecordingService` |
| RF-ADM-01 | Crear cuentas de seguridad | Alta auditada por administrador | Administrador | Usuarios | Implementado | `AdminController::createSecurityUser` |
| RF-ADM-02 | Conservar administración | Mantener pagos, cancelaciones, finanzas, auditoría y cámaras | Administrador | Varios | Se mantiene | Controles `require_admin()` |
| RF-CON-01 | Conservar operaciones propias | Mantener reservas, vehículos, pagos y cancelaciones del conductor | Conductor | Varios | Se mantiene | Controladores existentes y regresión de integración |
| RF-COM-01 | Gestionar cuenta propia | Perfil, contraseña, preferencias, notificaciones y cierre de sesión | Todos | Configuración | Se mantiene | `SettingsController`, `NotificationController` |

## Requerimientos no funcionales afectados

| Código | Área | Requerimiento | Estado |
|---|---|---|---|
| RNF-SEG-01 | Autorización | Aplicar mínimo privilegio en servidor y no solo en el menú | Implementado y probado en integración |
| RNF-SEG-02 | Integridad | Mantener reserva y plaza sincronizadas durante ingreso/salida | Implementado mediante transacciones existentes |
| RNF-SEG-03 | Trazabilidad | Registrar actor y rol en operaciones operativas | Implementado mediante `AuditService` |
| RNF-SEG-04 | Confidencialidad | Ocultar finanzas, comprobantes y configuración sensible a seguridad | Implementado; validación E2E pendiente |
| RNF-SEG-05 | Usabilidad | Conservar layout, tema y navegación responsive | Implementado; revisión visual manual pendiente |
| RNF-SEG-06 | Disponibilidad | Vídeo depende de DVR, puente WebRTC y red | Dependencia operativa, no garantizada por el código |
