# Matriz de roles y permisos

| Funcionalidad | Administrador | Personal de seguridad | Conductor |
|---|---:|---:|---:|
| Iniciar sesión y usar panel propio | Sí | Sí | Sí |
| Consultar reservas | Todas | Todas, vista operativa | Propias |
| Crear reserva mensual | Gestión asistida existente | No | Sí |
| Consultar plazas | Sí | Sí | Disponibilidad |
| Consultar vehículos | Todos | Datos operativos | Propios |
| Registrar o eliminar vehículos | Gestión asistida existente | No | Propios |
| Registrar ingreso y salida | Sí, respaldo | Sí | No |
| Consultar estado de pago para acceso | Sí | Sí | Propio |
| Presentar comprobante | Gestión asistida existente | No | Sí |
| Aprobar o rechazar pagos | Sí | No | No |
| Renovar o solicitar cancelación | Gestión asistida existente | No | Sí |
| Resolver cancelaciones y cerrar vencidas | Sí | No | No |
| Gestionar usuarios y cuentas de seguridad | Sí | No | No |
| Gestionar finanzas y auditoría | Sí | No | No |
| Monitorear cámaras | Sí | Sí | No |
| Consultar/reproducir grabaciones locales | Sí | Sí | No |
| Crear grabaciones locales | Sí | No | No |
| Configurar o eliminar cámaras | Sí | No | No |
| Perfil, preferencias y notificaciones propias | Sí | Sí | Sí |

## Controles técnicos

- `require_admin()`: pagos, finanzas, usuarios, auditoría, cancelaciones, cierres y configuración de cámaras.
- `require_security()`: páginas exclusivas de `frontend/security/`.
- `require_operational_staff()`: consulta administrativa de reservas e ingreso/salida.
- `require_camera_viewer()`: consulta y señalización de vídeo para `admin` y `security`.
- La visibilidad del menú no sustituye estos controles del servidor.
