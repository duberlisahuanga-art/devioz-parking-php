# Análisis integral del proyecto DEVIOZ PARKING

**Fecha de elaboración:** 29 de noviembre de 2026
**Propósito:** insumo técnico para la revisión y complementación de un informe de prácticas preprofesionales de Ingeniería de Sistemas
**Alcance de la revisión:** código fuente, scripts SQL, configuración pública, documentación, interfaces, pruebas, historial Git y metadatos de la base local `devioz_parking`
**Rama revisada:** `mejora-ui-ux-v2`
**Último commit observado:** `8fce337` — Agregar manual de usuario completo

## Resumen ejecutivo

DEVIOZ PARKING es una aplicación web de gestión de estacionamiento mensual desarrollada con PHP 8.2, MariaDB, PDO, HTML, CSS, Bootstrap y JavaScript sin framework de aplicación. Atiende dos roles: conductor y administrador. El conductor puede administrar sus vehículos, reservar una plaza, renovar mensualidades, solicitar cancelaciones y presentar comprobantes Yape. El administrador controla reservas, ingresos y salidas, plazas, pagos, usuarios, finanzas, auditoría, cámaras y grabaciones. El sistema incorpora autenticación, autorización por rol y propiedad, CSRF, sesiones revocables, consultas PDO preparadas, carga controlada de archivos, auditoría y pruebas automatizadas.

La arquitectura es una aplicación PHP renderizada en servidor con separación práctica entre vistas/entry points en `frontend/`, controladores, modelos y servicios en `backend/`, y persistencia MariaDB. No existe evidencia suficiente para denominarla MVC formal ni para atribuirle un framework backend. El esquema está distribuido entre `database/sql/schema.sql`, SQL complementario y migraciones versionadas. La base local contiene las estructuras principales, pero se verificó una deriva crítica: la migración `20261015_password_recovery.sql` figura aplicada en `schema_migrations`, mientras la tabla `password_resets` no existe; por tanto, la recuperación de contraseña puede fallar hasta reconciliar el esquema mediante un procedimiento respaldado.

El control no destructivo `C:\xampp\php\php.exe tools\quality.php` finalizó con **BASELINE OK**: 131 archivos PHP con sintaxis válida, 11 casos de política de ingreso correctos, PHPUnit 7 pruebas/13 aserciones correctas, PHPStan sin errores y PHPCS sin errores bloqueantes, aunque conserva 24 advertencias de estilo. Este resultado no cubre integración, navegador, seguridad completa, rendimiento ni el DVR físico. La documentación registra numerosas pruebas aisladas previas, pero no todas fueron repetidas durante este análisis.

El estado general es **funcional en desarrollo local y parcialmente preparado para despliegue**, con módulos centrales implementados. Permanecen pendientes la prueba del DVR Hikvision real, acceso remoto con dominio/HTTPS/TURN, teléfonos físicos, entrega SMTP real, respaldo externo, reconciliación del esquema, pruebas de carga y una validación formal con usuarios y organización.

## Índice

1. [Información general del proyecto](#1-información-general-del-proyecto)
2. [Objetivos del proyecto](#2-objetivos-del-proyecto)
3. [Análisis de requerimientos](#3-análisis-de-requerimientos)
4. [Módulos y funcionalidades](#4-módulos-y-funcionalidades)
5. [Procesos del negocio](#5-procesos-del-negocio)
6. [Arquitectura del sistema](#6-arquitectura-del-sistema)
7. [Tecnologías y herramientas](#7-tecnologías-y-herramientas-utilizadas)
8. [Base de datos](#8-diseño-y-estructura-de-la-base-de-datos)
9. [Backend y servicios](#9-backend-y-servicios)
10. [Frontend e interfaces](#10-frontend-e-interfaces-de-usuario)
11. [Seguridad](#11-seguridad-del-sistema)
12. [Metodología de desarrollo](#12-metodología-de-desarrollo)
13. [Pruebas y calidad](#13-pruebas-y-calidad-del-software)
14. [Implementación y despliegue](#14-implementación-y-despliegue)
15. [Diagramas](#15-diagramas-del-sistema)
16. [Resultados e impacto](#16-resultados-e-impacto-del-proyecto)
17. [Estado actual](#17-estado-actual-del-proyecto)
18. [Evidencias académicas](#18-evidencias-para-el-informe-académico)
19. [Matriz de trazabilidad](#19-matriz-de-trazabilidad)
20. [Información faltante](#20-información-faltante-para-el-informe)
21. [Conclusiones](#conclusiones-del-análisis)

## Convenciones de certeza

| Etiqueta | Significado |
| --- | --- |
| **Verificado** | Sustentado directamente por código, SQL, configuración, historial o ejecución realizada en esta revisión. |
| **Documentado** | Afirmado por documentación del repositorio; puede corresponder a una ejecución anterior. |
| **Inferido** | Deducción razonable a partir de varias evidencias, sin confirmación organizacional. |
| **Propuesto** | Redacción recomendada para el informe; no constituye un dato histórico confirmado. |
| **No disponible** | No existe evidencia suficiente en el proyecto. |

## 1. Información general del proyecto

### 1.1. Identificación

| Elemento | Resultado | Certeza y evidencia |
| --- | --- | --- |
| Nombre | **DEVIOZ PARKING** | Verificado en `composer.json`, `frontend/index.php`, `frontend/includes/layout.php` y manual de usuario. |
| Tipo | Sistema web de gestión de estacionamiento mensual | Verificado en `composer.json` y funcionalidades implementadas. |
| Descripción | Plataforma para gestionar conductores, vehículos, plazas, reservas mensuales, pagos Yape, ingresos/salidas, finanzas, auditoría y videovigilancia. | Verificado en menús, controladores y vistas. |
| Entorno actual | Desarrollo local con XAMPP en Windows | Verificado en configuración, rutas y documentación. |
| URL local | `http://localhost/devioz-parking-php/` | Verificado en `APP_BASE_URL`, manual y documentación. |
| Zona horaria | `America/Lima` | Verificado en `backend/config/app.php` y reglas de reserva. |
| Precio mensual base | S/ 100,00 | Verificado por `MONTHLY_PRICE` en `backend/bootstrap.php:19`. |
| Licencia | Propietaria | Verificado en `composer.json`. |

### 1.2. Finalidad y alcance funcional

La finalidad verificable es centralizar la operación mensual del estacionamiento y la relación con conductores. El alcance implementado incluye:

- Registro, autenticación, cierre de sesión y configuración de cuentas.
- Roles de administrador y conductor, activación/desactivación y creación administrativa.
- Catálogo y registro de vehículos con propiedad por usuario.
- Reserva y renovación mensual de plazas, exclusión de plazas ocupadas y ciclo de vida.
- Presentación y revisión manual de pagos Yape con comprobantes.
- Registro administrativo de ingreso, salida y revisión de cancelaciones.
- Croquis y disponibilidad de 40 plazas.
- Finanzas: pagos aprobados, egresos, balance y exportación CSV.
- Notificaciones configurables y auditoría de actividad.
- Cámaras: configuración, visor HLS/WebRTC preparado, webcam, grabaciones manuales y biblioteca temporal.
- PWA administrativa limitada al módulo de cámaras y aviso público sin conexión.

No se verificó una integración automática con la API de Yape, reconocimiento de placas, control de barreras, facturación electrónica, OCR, aplicación móvil nativa, grabación continua del DVR ni disponibilidad productiva.

### 1.3. Problemática y necesidades

**Inferencia basada en la implementación:** el sistema busca resolver la dispersión de información y el control manual de plazas, mensualidades, pagos, movimientos y evidencias de vigilancia. La aplicación atiende necesidades de disponibilidad en tiempo cercano a la operación, trazabilidad de acciones, asociación entre conductor/vehículo/plaza, revisión de comprobantes y resumen financiero.

No existe en el repositorio un levantamiento AS-IS, entrevistas, encuestas o documento institucional que describa el proceso anterior. Por ello, no debe afirmarse que la organización utilizaba papel, Excel u otro medio específico sin confirmación externa.

### 1.4. Usuarios beneficiarios y responsabilidades

| Actor | Responsabilidades verificadas | Beneficio esperado |
| --- | --- | --- |
| Conductor | Gestionar vehículos propios, reservar, pagar, consultar vigencia, renovar y solicitar cancelación. | Autogestión y consulta centralizada. |
| Administrador | Gestionar operación, pagos, usuarios, finanzas, auditoría y cámaras; registrar ingresos y salidas. | Control operativo, financiero y trazabilidad. |
| Responsable técnico | Instalar, migrar, respaldar, configurar secretos, SMTP y cámaras. | Operación y recuperación reproducibles. |
| Organización propietaria | No identificada documentalmente. | Información consolidada para gestión y decisión. |

### 1.5. Beneficios esperados

- Reducción de duplicidad en la asignación de plazas mediante transacciones y bloqueos.
- Disponibilidad centralizada de reservas, pagos, plazas y usuarios.
- Trazabilidad mediante auditoría e identidad del actor.
- Separación de responsabilidades entre conductor y administrador.
- Mejor control de ingresos, egresos y saldo.
- Evidencia de comprobantes y grabaciones con acceso autenticado.

Estos son beneficios esperados o técnicamente habilitados; el repositorio no contiene mediciones antes/después ni indicadores organizacionales que demuestren porcentajes de mejora.

### 1.6. Estado actual

**Diagnóstico:** módulos de negocio centrales implementados y probados en distintos niveles; entorno productivo y cámaras físicas parcialmente preparados. El proyecto no debe declararse listo para producción sin reconciliar el esquema, verificar restauración, HTTPS, secretos, correo, DVR, teléfonos físicos, rendimiento y aceptación de usuarios.

## 2. Objetivos del proyecto

No se encontró un documento de objetivos institucionales aprobado. Los siguientes objetivos son **propuestos a partir de la implementación real**.

### 2.1. Objetivo general propuesto

Desarrollar un sistema web que centralice y controle la gestión operativa, administrativa y financiera de DEVIOZ PARKING, permitiendo administrar usuarios, vehículos, plazas, reservas mensuales, pagos, movimientos y evidencias de videovigilancia con trazabilidad y acceso según roles.

### 2.2. Objetivos específicos propuestos

| Código | Objetivo específico | Funcionalidades relacionadas | Resultado esperado |
| --- | --- | --- | --- |
| OE-01 | Digitalizar el registro y control de conductores y vehículos. | Registro, usuarios, estados, vehículos y catálogo. | Información consistente por propietario. |
| OE-02 | Controlar la disponibilidad y asignación mensual de plazas. | Croquis, reservas, renovación, transacciones y ciclo automático. | Evitar asignaciones incompatibles o simultáneas. |
| OE-03 | Gestionar el pago de mensualidades mediante comprobantes Yape. | Carga, consulta, aprobación/rechazo y estados. | Trazabilidad entre pago y reserva. |
| OE-04 | Controlar el ingreso, salida y cancelación de reservas. | Política de ingreso, check-in/out y revisión de cancelación. | Operación coherente con vigencia y pago. |
| OE-05 | Proporcionar información financiera y operativa para decisión. | Dashboard, finanzas, filtros y CSV. | Consulta de ingresos, egresos y saldo. |
| OE-06 | Registrar acciones relevantes y eventos de seguridad. | Auditoría, notificaciones y respaldo de auditoría. | Seguimiento de actores y cambios. |
| OE-07 | Integrar capacidades de vigilancia y consulta de grabaciones. | Cámaras, puente WebRTC, webcam y biblioteca. | Monitoreo y evidencia audiovisual controlada. |

### 2.3. Resultados esperados

- Sistema accesible por navegador y adaptable a escritorio/móvil.
- Gestión separada por roles y recursos propios.
- Reserva mensual asociada a usuario, vehículo, plaza y pago.
- Estado operativo actualizado de las plazas.
- Reporte financiero derivado de datos aprobados.
- Historial de actividad consultable.
- Preparación progresiva de videovigilancia con límites explícitos.

## 3. Análisis de requerimientos

### 3.1. Requerimientos funcionales

| Código | Nombre | Descripción | Módulo | Evidencia principal | Estado |
| --- | --- | --- | --- | --- | --- |
| RF-01 | Registro público | Crear únicamente cuentas de conductor. | Autenticación | `AuthController::register()` | Implementado |
| RF-02 | Inicio/cierre de sesión | Autenticar cuentas activas y cerrar por POST. | Autenticación | `AuthController::login/logout`, `backend/auth/*.php` | Implementado |
| RF-03 | Recuperación de contraseña | Solicitar enlace, entregar por SMTP y restablecer credencial. | Autenticación | `PasswordRecoveryService`, vistas de recuperación | **Parcial: tabla real ausente y SMTP real pendiente** |
| RF-04 | Perfil y preferencias | Editar nombre, correo, celular, contraseña y avisos. | Configuración | `SettingsController`, `UserPreference` | Implementado |
| RF-05 | Gestión de usuarios | Buscar, filtrar, activar/desactivar y crear administradores. | Usuarios | `AdminController`, `frontend/admin/usuarios.php` | Implementado |
| RF-06 | Gestión asistida | Administrador opera el panel de un conductor sin suplantar identidad. | Usuarios | `DriverContext` | Implementado |
| RF-07 | Vehículos | Registrar, listar y eliminar vehículos propios. | Vehículos | `VehicleController`, `Vehicle` | Implementado |
| RF-08 | Catálogo vehicular | Sugerir 70 marcas y 1.678 modelos; entrada manual controlada. | Vehículos | `VehicleCatalog`, endpoint API | Implementado para autos; motos manuales |
| RF-09 | Reserva mensual | Seleccionar plaza/vehículo/fecha y crear mensualidad. | Reservas | `ReservationController::store()` | Implementado |
| RF-10 | Exclusión de plaza | Impedir dos reservas abiertas sobre una plaza. | Reservas | transacciones y `FOR UPDATE` | Implementado |
| RF-11 | Renovación | Renovar una mensualidad finalizada una sola vez. | Reservas | `renew()`, `renewed_from_id` único | Implementado |
| RF-12 | Cancelación | Solicitar, aprobar o rechazar cancelación con motivo/nota. | Reservas | métodos de `ReservationController` | Implementado |
| RF-13 | Ingreso/salida | Registrar check-in y check-out bajo reglas de negocio. | Reservas | `entryBlockReason`, `checkin`, `checkout` | Implementado |
| RF-14 | Ciclo automático | Cerrar mensualidades vencidas y liberar plazas elegibles. | Reservas | `ReservationLifecycleService`, tarea CLI | Implementado; depende de tarea operativa |
| RF-15 | Pago Yape | Adjuntar número y comprobante a una reserva elegible. | Pagos | `PaymentController::submit()` | Implementado manualmente |
| RF-16 | Revisión de pago | Aprobar/rechazar pagos de forma idempotente. | Pagos | `PaymentController::review()` | Implementado |
| RF-17 | Comprobantes | Mostrar archivo sólo a propietario o administrador. | Archivos | `VoucherService`, `comprobante.php` | Implementado |
| RF-18 | Croquis | Mostrar 40 plazas y sus estados con actualización periódica. | Espacios | `espacios.php`, `parking-live.js` | Implementado |
| RF-19 | Finanzas | Consultar ingresos, egresos, saldo, categorías y movimientos. | Finanzas | `FinanceController`, `Expense`, `Payment` | Implementado |
| RF-20 | Egresos | Crear/editar egresos y comprobantes. | Finanzas | `FinanceController::save()` | Implementado; no se observó eliminación |
| RF-21 | Exportación | Exportar movimientos financieros en CSV. | Finanzas | `frontend/admin/finanzas.php?export=csv` | Implementado |
| RF-22 | Auditoría | Registrar y filtrar eventos, identidad, IP y metadatos. | Auditoría | `AuditService`, `AuditLog` | Implementado |
| RF-23 | Notificaciones | Listar, marcar y borrar únicamente leídas propias. | Notificaciones | `NotificationController`, endpoint JSON | Implementado |
| RF-24 | Configuración de cámaras | CRUD de cámaras/canales y ajustes HMI. | Cámaras | `CameraController`, `Camera` | Implementado |
| RF-25 | Webcam | Conectar, pausar, capturar y grabar cámara del equipo. | Cámaras | `cameras.js`, `webcam-recording.js` | Implementado en navegador compatible |
| RF-26 | Biblioteca | Filtrar grabaciones por mes, día, hora y página. | Grabaciones | `CameraRecordingService`, `grabaciones.php` | Implementado para webcam |
| RF-27 | Reproducir/descargar | Servir grabaciones privadas a administradores. | Grabaciones | acciones `play/download` | Implementado |
| RF-28 | Vídeo DVR | Señalizar WebRTC mediante go2rtc y cuatro canales. | Cámaras | `camera-stream.php`, `CameraBridgeService` | Implementado con fuente sintética; campo real pendiente |
| RF-29 | PWA de cámaras | Instalar acceso administrativo y mostrar aviso offline. | Cámaras | manifest, service worker | Implementado con alcance limitado |
| RF-30 | Dashboard | Mostrar KPIs, tendencias y accesos operativos. | Dashboards | vistas admin/conductor | Implementado |

### 3.2. Requerimientos no funcionales

| Código | Requerimiento | Evidencia | Estado |
| --- | --- | --- | --- |
| RNF-01 | Compatibilidad PHP 8.2+ | `composer.json`, PHP 8.2.12 instalado | Cumplido en local |
| RNF-02 | Persistencia MariaDB/utf8mb4 | SQL, PDO y MariaDB 10.4.32 | Cumplido en local |
| RNF-03 | Seguridad de sesiones | HttpOnly, SameSite=Lax, Secure bajo HTTPS, modo estricto | Implementado |
| RNF-04 | Integridad concurrente | transacciones, bloqueos, índices únicos y locks nombrados | Implementado en flujos críticos |
| RNF-05 | Interfaz responsiva | Bootstrap, CSS propio, pruebas 1440×900 y 390×844 documentadas | Implementado; no certifica todos los dispositivos |
| RNF-06 | Accesibilidad | labels, teclado, foco, temas y pruebas axe seleccionadas | Parcial; no existe auditoría WCAG completa |
| RNF-07 | Mantenibilidad | controladores/modelos/servicios, Composer, PHPStan y PHPCS | Parcial; archivos grandes y backups aumentan deuda |
| RNF-08 | Observabilidad | logs PHP, auditoría y logs privados de cámaras | Parcial; sin monitoreo central ni alertas productivas |
| RNF-09 | Recuperabilidad | scripts/documentos de respaldo y restauración | Parcial; falta copia externa y esquema real presenta deriva |
| RNF-10 | Rendimiento | índices de búsqueda y paginación en módulos seleccionados | Parcial; sin prueba de carga representativa |
| RNF-11 | Disponibilidad | operación local XAMPP | No demostrada para producción |
| RNF-12 | Privacidad de archivos | rutas privadas, autorización, `no-store` y MIME real | Implementado; validar Apache definitivo |

### 3.3. Reglas de negocio verificadas

1. Una cuenta pública siempre se registra como conductor activo.
2. Una cuenta inactiva no puede operar y sus sesiones quedan invalidadas mediante `session_version`.
3. Un vehículo pertenece a un usuario; un conductor no puede operar recursos de otro.
4. La placa se normaliza y debe cumplir la política alfanumérica de hasta siete caracteres con guion opcional.
5. Una plaza sólo puede mantener una reserva abierta (`confirmed` o `active`).
6. La reserva mensual termina un día antes del mismo día del mes siguiente, ajustando fin de mes.
7. El importe base de la mensualidad es S/ 100,00 en la implementación actual.
8. Sólo reservas elegibles aceptan pago; canceladas, vencidas o con cancelación pendiente no deben pagarse.
9. Sólo existe un pago activo (`pending` o `paid`) por reserva mediante índice único generado.
10. Un comprobante subido deja el pago pendiente; sólo la revisión administrativa lo aprueba.
11. El ingreso requiere reserva confirmada, pago aprobado, periodo vigente en Lima y ausencia de cancelación pendiente.
12. El check-in cambia reserva a activa y plaza a ocupada; el check-out cierra y libera según transacción.
13. La cancelación del conductor requiere revisión administrativa.
14. Una reserva previa sólo puede originar una renovación.
15. El saldo financiero es pagos aprobados menos egresos, no un valor almacenado arbitrariamente.
16. Las grabaciones manuales duran como máximo dos minutos y 20 MiB, con hasta tres pendientes por administrador.

### 3.4. Restricciones

- Despliegue base bajo `/devioz-parking-php` y Apache/XAMPP.
- Sin framework backend ni compilación frontend.
- Yape es un proceso manual; no existe confirmación automática del proveedor.
- Catálogo vehicular sin motos y sin cobertura garantizada del parque peruano.
- Webcam y MediaRecorder dependen del navegador/contexto seguro.
- DVR real, dominio, TURN y red externa dependen de infraestructura no incluida.
- La PWA no ofrece operación de cámaras sin red.
- La configuración productiva debe venir del entorno; `.env` no se carga automáticamente.

### 3.5. Entradas, procesos y salidas

| Proceso | Entradas | Procesamiento | Salidas |
| --- | --- | --- | --- |
| Autenticación | correo, contraseña, IP | límites, hash, estado y sesión | sesión o mensaje controlado |
| Reserva | conductor, vehículo, plaza, fecha | propiedad, compatibilidad, bloqueo y transacción | mensualidad confirmada y plaza reservada |
| Pago | reserva, operación, archivo | elegibilidad, MIME/tamaño y unicidad | pago pendiente y notificación |
| Ingreso | reserva | vigencia/pago/cancelación y bloqueo | reserva activa y plaza ocupada |
| Finanzas | filtros o datos de egreso | validación, suma de pagos/egresos | movimientos, balance y CSV |
| Cámara | canal, calidad, SDP | rol, CSRF, límites y puente local | respuesta SDP/vídeo o error genérico |

## 4. Módulos y funcionalidades

| Módulo | Finalidad y flujo | Usuarios | Archivos principales | Tablas | Estado |
| --- | --- | --- | --- | --- | --- |
| Portada/autenticación | Presentación, login, registro, sesión y recuperación. | Invitado, ambos roles | `frontend/index.php`, `login.php`, `backend/auth/`, `AuthController` | `users`, `password_resets`, `audit_logs` | Parcial por deriva de recuperación |
| Configuración | Perfil, contraseña, tema y preferencias. | Ambos | `configuracion.php`, `SettingsController` | `users`, `user_preferences` | Implementado |
| Notificaciones | Centro de avisos y estados de lectura. | Ambos | `notificaciones.php`, `Notification*` | `notifications`, `user_preferences` | Implementado |
| Dashboard conductor | Resumen de reserva, vehículo, pagos y plazas. | Conductor/admin gestionando | `conductor/dashboard.php` | varias | Implementado |
| Vehículos | CRUD parcial: alta/listado/eliminación, catálogo y validación. | Conductor/admin gestionando | `vehiculos.php`, `VehicleController`, `VehicleCatalog` | `vehicles`, catálogo | Implementado |
| Reservas conductor | Crear, consultar, pagar, cancelar y renovar. | Conductor/admin gestionando | `reservar.php`, `reservas.php`, `ReservationController` | `reservations`, `spaces`, `vehicles`, `payments` | Implementado |
| Pagos conductor | Carga de comprobante e historial. | Conductor/admin gestionando | `conductor/pagos.php`, `PaymentController` | `payments`, `reservations` | Implementado |
| Dashboard admin | KPIs, gráficos, alertas y actividad. | Admin | `admin/dashboard.php` | varias | Implementado |
| Reservas admin | Búsqueda/filtros, check-in/out y cancelaciones. | Admin | `admin/reservas.php`, filtros/modelo/controlador | `reservations`, relacionadas | Implementado |
| Espacios | Croquis y detalle en vivo. | Admin; resumen para conductor | `admin/espacios.php`, `parking-live.js` | `spaces`, `parkings` | Implementado |
| Pagos admin | Búsqueda, filtros, comprobantes y decisión. | Admin | `admin/pagos.php`, `PaymentController` | `payments`, `reservations` | Implementado |
| Usuarios | Filtros, estados, nuevo admin y gestión de conductor. | Admin | `admin/usuarios.php`, `nuevo-administrador.php` | `users`, `audit_logs` | Implementado |
| Finanzas | Ingresos, egresos, balance, detalle y CSV. | Admin | `finanzas.php`, `FinanceController`, `Expense` | `payments`, `expenses` | Implementado |
| Auditoría | Consulta y filtros de eventos. | Admin | `auditoria.php`, `AuditLog`, `AuditService` | `audit_logs` | Implementado |
| Cámaras HMI | CRUD de canales, visor y diagnóstico. | Admin | `camaras.php`, `camera-stream.php`, servicios bridge/ICE | `cameras` | Parcial: DVR físico pendiente |
| Grabaciones | Captura manual, guardado, calendario, reproducción y descarga. | Admin | `grabaciones.php`, `CameraRecordingService` | `camera_recordings` | Implementado para webcam |
| PWA cámaras | Instalación y aviso offline público. | Admin | manifest, `sw.js`, `camera-pwa.js` | ninguna | Implementado limitado |
| Mantenimiento | Migraciones, catálogo, auditoría, ciclo y recuperación. | Técnico | `tools/` | varias | Implementado con configuración externa |

CRUD verificado: usuarios (crear/leer/cambiar estado, sin borrado), vehículos (crear/leer/eliminar, sin edición), cámaras (CRUD), egresos (crear/leer/editar, sin eliminación visible), notificaciones (crear/leer/actualizar/eliminar leídas), reservas/pagos mediante transiciones de dominio en lugar de CRUD genérico.

## 5. Procesos del negocio

### 5.1. Proceso principal: reserva, pago e ingreso

```mermaid
flowchart TD
    A[Conductor registra vehículo] --> B[Selecciona plaza disponible]
    B --> C[Servidor valida propiedad, tipo y fecha]
    C --> D{¿Plaza sigue libre?}
    D -- No --> B
    D -- Sí --> E[Transacción: crea reserva confirmada y reserva plaza]
    E --> F[Conductor paga por Yape y adjunta comprobante]
    F --> G[Pago pendiente]
    G --> H{Administrador valida comprobante}
    H -- Rechaza --> I[Pago rechazado / reserva sin pagar]
    H -- Aprueba --> J[Pago pagado]
    J --> K{Reserva vigente y sin cancelación pendiente}
    K -- No --> L[Ingreso bloqueado con motivo]
    K -- Sí --> M[Administrador registra ingreso]
    M --> N[Reserva activa / plaza ocupada]
    N --> O[Administrador registra salida]
    O --> P[Reserva finalizada / plaza disponible]
```

Entradas: usuario, vehículo, plaza, fecha, operación y comprobante. Salidas: reserva, estados de pago/plaza, auditoría y notificaciones. Decisiones: disponibilidad, propiedad, vigencia, pago y cancelación.

### 5.2. Cancelación

El conductor presenta motivo; el sistema conserva la reserva como operativa y marca solicitud pendiente; el administrador revisa y aprueba/rechaza en transacción. Al aprobar se rechazan pagos pendientes relacionados, se actualiza reserva/plaza y se registra auditoría/notificación. No se encontró evidencia de reembolso automático.

### 5.3. Renovación y cierre automático

`ReservationLifecycleService` utiliza un lock de base para identificar reservas vencidas, cerrar las que no tienen un vehículo dentro y liberar plazas sin otra reserva abierta. Desde el historial, el conductor puede generar una renovación una sola vez; se vuelve a validar la plaza y se exige nuevo pago.

### 5.4. Gestión financiera

Los ingresos proceden exclusivamente de pagos con estado `paid`; los egresos se registran con categoría, fecha, método y evidencia opcional. El balance se calcula al consultar. El administrador filtra por periodo y exporta CSV. No hay contabilidad, facturación ni conciliación bancaria automática.

### 5.5. Videovigilancia

El administrador configura canales. Para WebRTC, el navegador solicita conectividad/ICE, envía oferta SDP autenticada a PHP, PHP valida cámara/calidad y comunica con go2rtc en loopback. La webcam usa `getUserMedia` y puede generar una grabación manual que se valida y guarda fuera de acceso HTTP directo. El histórico del DVR no se importa.

### 5.6. Mejora respecto a un proceso manual

El TO-BE implementado centraliza estados, aplica validaciones consistentes, conserva trazabilidad y evita decisiones concurrentes contradictorias. No se describe el AS-IS porque no existe evidencia de cómo trabajaba la organización antes del sistema.

## 6. Arquitectura del sistema

### 6.1. Tipo de arquitectura

Aplicación web monolítica PHP renderizada en servidor, organizada por capas prácticas:

- **Presentación y entry points:** `frontend/`.
- **Control de casos de uso:** `backend/controllers/`.
- **Persistencia:** `backend/models/` con PDO.
- **Servicios transversales:** `backend/services/`.
- **Autenticación/autorización:** `backend/auth/`.
- **Base y migraciones:** `database/`.
- **Automatización/operación:** `tools/` y `deploy/`.

La estructura se aproxima a MVC con servicios, pero las vistas contienen coordinación HTTP y algunos accesos SQL directos (por ejemplo dashboards y pagos), por lo que **no se clasifica como MVC puro**.

### 6.2. Árbol relevante

```text
devioz-parking-php/
├── backend/
│   ├── auth/              # sesión, roles, propiedad y contexto administrado
│   ├── config/            # configuración pública y local privada
│   ├── controllers/       # casos de uso
│   ├── models/            # consultas y persistencia
│   ├── services/          # auditoría, archivos, cámaras, correo, ciclos
│   ├── uploads/           # comprobantes protegidos
│   ├── bootstrap.php      # composición de la aplicación
│   └── support.php        # validación, errores y transacciones
├── frontend/
│   ├── admin/             # panel administrativo y endpoints de cámaras
│   ├── conductor/         # panel y operaciones del conductor
│   ├── api/               # catálogo vehicular JSON
│   ├── assets/            # CSS, JavaScript, imágenes y PWA
│   └── includes/          # layout y recuperación
├── database/
│   ├── sql/               # esquema base y semillas
│   ├── migrations/        # migraciones versionadas
│   └── import/            # catálogo vehicular local
├── tests/                 # unitarias, integración, concurrencia y navegador
├── tools/                 # instalación, calidad, migración y operación
├── docs/                  # decisiones, evidencia y manual
└── deploy/                # plantillas de Apache y cámaras
```

### 6.3. Patrones identificados

| Patrón/técnica | Evidencia | Alcance |
| --- | --- | --- |
| Active Record estático simplificado | modelos con métodos estáticos y PDO global | Persistencia; no ORM formal |
| Service Layer | clases `*Service` | Efectos transversales y lógica compleja |
| Front Controller | No existe uno único | Cada archivo PHP es entry point |
| PRG | formularios usan flash y redirección | Varias acciones POST |
| Transacción de aplicación | helper `transaction()` y transacciones explícitas | Reservas, pagos, finanzas |
| Idempotencia | índices únicos y comparación de estado/archivo | Pagos, notificaciones, grabaciones |
| Repository | No evidenciado formalmente | No atribuir |

### 6.4. Diagrama de arquitectura

```mermaid
flowchart TB
    U[Usuario en navegador] -->|HTTP/HTTPS| A[Apache 2.4 + PHP 8.2]
    A --> V[Vistas y endpoints frontend]
    V --> AU[Autenticación y permisos]
    V --> C[Controladores]
    C --> S[Servicios]
    C --> M[Modelos PDO]
    S --> M
    M --> DB[(MariaDB devioz_parking)]
    S --> FS[(Almacenamiento privado)]
    S --> SMTP[SMTP mediante PHPMailer]
    V --> JS[JavaScript/Bootstrap/HLS.js]
    JS --> CAM[Webcam / MediaRecorder]
    V --> BR[CameraBridgeService]
    BR --> G[go2rtc en loopback]
    G --> DVR[DVR RTSP - pendiente de campo]
```

## 7. Tecnologías y herramientas utilizadas

| Tecnología | Versión verificable | Finalidad/aplicación |
| --- | --- | --- |
| PHP | 8.2.12 local; requisito `^8.2` | Backend, vistas, CLI y reglas de negocio |
| MariaDB | 10.4.32 | Persistencia relacional e InnoDB |
| PDO MySQL | extensión de PHP | Consultas preparadas y transacciones |
| Apache HTTP Server | 2.4.58 local | Servidor web XAMPP |
| HTML5/CSS3 | estándares web | Estructura y diseño |
| JavaScript | nativo, sin bundler | Interactividad, AJAX, cámaras y PWA |
| Bootstrap | 5.3.3 CDN | Componentes y diseño responsivo |
| Bootstrap Icons | 1.11.3 CDN | Iconografía |
| HLS.js | 1.6.13 CDN | Reproducción HLS compatible |
| PHPMailer | 7.1.1 bloqueado | Recuperación por SMTP |
| PHPUnit | 11.5.57 | Pruebas unitarias |
| PHPStan | 2.3.1, nivel 5 | Análisis estático |
| PHP_CodeSniffer | 3.13.6 | Estilo PSR-12 seleccionado |
| Playwright | 1.64.1 bloqueado | Pruebas E2E Chromium |
| axe-core Playwright | 4.13.0 | Comprobaciones de accesibilidad seleccionadas |
| Node.js portátil | 22.23.3 | Ejecución de pruebas; no está en PATH |
| Composer | lockfile v2 presente | Dependencias PHP/autoload |
| npm | lockfile v3 presente | Dependencias de pruebas JS |
| Git | 2.56.0.windows.1 | Control de versiones |
| XAMPP | paquete local | Apache, PHP, MariaDB y phpMyAdmin |
| go2rtc | 1.9.14 preparado | Puente RTSP→WebRTC |
| Cloudflared | 2026.10.6 preparado | Túnel HTTPS; no activado |
| FFmpeg/FFprobe | 9.0.2 preparado | Diagnóstico/futura exportación |
| Open Vehicle DB | revisión `2733dcc...` | Snapshot local de marcas/modelos |
| Mermaid | formato documental | Diagramas de este análisis |

Servicios externos: SMTP (configurable; Gmail documentado, entrega real pendiente), Yape manual sin API, DVR Hikvision no probado, CDN jsDelivr para UI/HLS, y plantillas opcionales de Cloudflare/TURN sin cuentas activadas.

## 8. Diseño y estructura de la base de datos

### 8.1. Resumen

- Base: `devioz_parking`.
- Motor: MariaDB 10.4.32; tablas de aplicación InnoDB.
- Codificación objetivo: `utf8mb4` / `utf8mb4_unicode_ci`.
- Esquema base: `database/sql/schema.sql`.
- Extensiones: cuatro SQL baseline y cinco migraciones en `database/migrations/`.
- Registro: `schema_migrations` con checksum.
- Vistas, funciones y triggers: **ninguno encontrado** en la base real.
- Procedimientos persistentes: **ninguno**; `devioz_migrate_camera_channels` es temporal y se elimina al migrar.

### 8.2. Diccionario resumido de datos

| Tabla | Finalidad | Campos principales y tipos | Claves/relaciones |
| --- | --- | --- | --- |
| `users` | Cuentas | `id BIGINT`, `name/email/password`, `phone`, `role/status ENUM`, `session_version` | PK id; email único |
| `parkings` | Estacionamientos | slug, nombre, dirección, coordenadas, capacidad, estado | owner→users; slug único |
| `spaces` | Plazas | parking, código, piso, tipo y estado ENUM | parking→parkings; (parking,código) único |
| `vehicles` | Vehículos | propietario, placa, marca, modelo, color, tipo | user→users; placa única |
| `reservations` | Mensualidades | cuatro FK, fechas, check-in/out, estados, importe, cancelación, renovación | usuario/parking/plaza/vehículo/revisor; renovación única |
| `payments` | Pagos | reserva, importe, método, operación, comprobante, estado | reservation→reservations; pago activo único generado |
| `cameras` | Canales/configuración | parking, nombre, canal, rutas, protocolo, calidad, imagen/OSD | parking→parkings; canal único por parking |
| `camera_recordings` | Grabaciones webcam | public_id, parking, creador, formato, estado, duración, tamaño, hash, fechas | parking/creador; public_id único |
| `audit_logs` | Trazabilidad | actor, acción, entidad, descripción, metadata, IP, fecha | user nullable→users |
| `expenses` | Egresos | categoría, concepto, DECIMAL, fecha, método, descripción, comprobante | creador→users; índices temporales |
| `notifications` | Avisos | usuario, tipo, título, mensaje, URL, event_key, lectura | user→users; evento único por usuario |
| `user_preferences` | Preferencias | cuatro banderas de avisos | PK/FK user→users |
| `vehicle_catalog_makes` | Marcas locales | slug/id fuente, nombre, activo | slug único; índice de búsqueda |
| `vehicle_catalog_models` | Modelos locales | make, slug/id fuente, nombre, tipo fuente, activo | make→makes; pareja única |
| `schema_migrations` | Control de versión | versión, checksum, fecha | PK versión |
| `password_resets` | Tokens de recuperación | usuario, hash token, correo, fingerprint, token cifrado, vencimiento/intentos | Definida en migración, **ausente en base real** |

### 8.3. Integridad e índices relevantes

- PK autoincrementales en entidades principales.
- FK con cascada para vehículos de usuario, pagos de reserva, preferencias y notificaciones.
- Restricciones `RESTRICT` en grabaciones para conservar autores/parkings.
- `uq_payments_active_reservation` evita más de un pago pendiente/pagado por reserva.
- `uq_reservation_renewal` evita dos renovaciones del mismo origen.
- Índices por vencimiento, fechas de egresos, búsqueda de catálogo y biblioteca de grabaciones.
- Restricciones CHECK aparecen en SQL complementario, pero no fueron reportadas por `information_schema.TABLE_CONSTRAINTS` en la base local; se requiere verificar su aplicación efectiva en MariaDB 10.4.

### 8.4. Diagrama entidad-relación

```mermaid
erDiagram
    USERS ||--o{ VEHICLES : posee
    USERS ||--o{ RESERVATIONS : realiza
    USERS ||--o{ PARKINGS : administra
    USERS ||--o{ AUDIT_LOGS : origina
    USERS ||--o{ EXPENSES : registra
    USERS ||--o{ NOTIFICATIONS : recibe
    USERS ||--|| USER_PREFERENCES : configura
    USERS ||--o{ CAMERA_RECORDINGS : crea
    USERS ||--o| PASSWORD_RESETS : solicita
    PARKINGS ||--o{ SPACES : contiene
    PARKINGS ||--o{ RESERVATIONS : recibe
    PARKINGS ||--o{ CAMERAS : configura
    PARKINGS ||--o{ CAMERA_RECORDINGS : agrupa
    VEHICLES ||--o{ RESERVATIONS : utiliza
    SPACES ||--o{ RESERVATIONS : asigna
    RESERVATIONS ||--o{ PAYMENTS : genera
    RESERVATIONS ||--o| RESERVATIONS : renueva
    VEHICLE_CATALOG_MAKES ||--o{ VEHICLE_CATALOG_MODELS : contiene
```

`PASSWORD_RESETS` se representa porque forma parte del diseño y del código, pero está ausente en la base local observada.

### 8.5. Diferencias esquema–implementación

1. `schema.sql` no representa por sí solo el esquema completo actual.
2. `schema_migrations` registra nueve baselines/migraciones, incluida recuperación.
3. `users.session_version` sí existe, pero `password_resets` no, aunque la migración figura aplicada: **deriva de esquema de prioridad alta**.
4. Tablas y columnas de finanzas, notificaciones, catálogo, grabaciones y cámaras provienen de scripts posteriores.
5. No existe un snapshot consolidado del esquema actual; una instalación debe aplicar baseline, migraciones e importaciones en orden.

## 9. Backend y servicios

### 9.1. Controladores

| Controlador | Responsabilidad |
| --- | --- |
| `AuthController` | login, registro y logout |
| `VehicleController` | vehículos propios y validación de catálogo/placa |
| `ReservationController` | reserva, renovación, ingreso/salida y cancelación |
| `PaymentController` | presentación y revisión de pagos |
| `AdminController` | dashboard, usuarios, estados, pagos y auditoría |
| `FinanceController` | filtros, resumen y egresos |
| `CameraController` | validación y CRUD de cámaras |
| `SettingsController` | perfil, contraseña y preferencias |
| `NotificationController` | consulta y cambios de lectura |

### 9.2. Servicios principales

`AuditService`, `RateLimiter`, `VoucherService`, `PasswordRecoveryService`, `RecoveryMailer`, `NotificationService`, `ReservationLifecycleService`, `CameraRecordingService`, `CameraBridgeService`, `CameraIceService`, `VehicleCatalogImporter`, `AuditArchive` y `AuditPermissions`.

### 9.3. Inventario de endpoints

| Ruta | Métodos/acciones | Autorización | Respuesta/efecto |
| --- | --- | --- | --- |
| `/backend/auth/login.php` | POST | invitado + CSRF | crea sesión/redirige |
| `/backend/auth/register.php` | POST | invitado + CSRF | crea conductor |
| `/backend/auth/logout.php` | POST | sesión + CSRF | destruye sesión |
| `/frontend/index.php` | GET | pública/sesión opcional | landing y modal |
| `/frontend/login.php` | GET | pública | login independiente |
| `/frontend/recuperar-password.php` | GET/POST | pública + CSRF | solicitud uniforme |
| `/frontend/restablecer-password.php` | GET/POST | token/sesión + CSRF | nueva contraseña |
| `/frontend/configuracion.php` | GET/POST | autenticado + CSRF | perfil/clave/preferencias |
| `/frontend/notificaciones.php` | GET/POST | autenticado + CSRF en POST | JSON de avisos |
| `/frontend/comprobante.php` | GET | propietario/admin | archivo privado inline |
| `/frontend/api/vehicle-catalog.php` | GET | autenticado | JSON marcas/modelos |
| `/frontend/conductor/dashboard.php` | GET | conductor o contexto admin | panel |
| `/frontend/conductor/vehiculos.php` | GET/POST | conductor/contexto + CSRF | alta/eliminación |
| `/frontend/conductor/reservar.php` | GET/POST | conductor/contexto + CSRF | nueva reserva |
| `/frontend/conductor/reservas.php` | GET/POST | conductor/contexto + CSRF | pago/cancelación/renovación |
| `/frontend/conductor/pagos.php` | GET/POST | conductor/contexto + CSRF | comprobante/historial |
| `/frontend/admin/dashboard.php` | GET | admin | KPIs |
| `/frontend/admin/reservas.php` | GET/POST | admin + CSRF | filtros y transiciones |
| `/frontend/admin/espacios.php` | GET | admin | croquis |
| `/frontend/admin/vehiculos.php` | GET | admin | listado |
| `/frontend/admin/pagos.php` | GET/POST | admin + CSRF | revisión |
| `/frontend/admin/usuarios.php` | GET/POST | admin + CSRF | filtros/estado/contexto |
| `/frontend/admin/nuevo-administrador.php` | GET/POST | admin + CSRF | alta admin |
| `/frontend/admin/finanzas.php` | GET/POST | admin + CSRF | resumen/egreso/CSV |
| `/frontend/admin/auditoria.php` | GET | admin | filtros/detalle |
| `/frontend/admin/camaras.php` | GET/POST | admin + CSRF | configuración/vistas |
| `/frontend/admin/camera-stream.php` | GET status/connectivity; POST SDP | admin, límites y CSRF | JSON bridge/ICE |
| `/frontend/admin/grabaciones.php` | GET/HEAD/POST | admin; CSRF en cambios | JSON, stream/descarga |

### 9.4. Errores y validación

Los errores de validación se muestran de forma controlada; errores inesperados generan referencia en logs mediante `public_error_message()`. Los endpoints JSON asignan 400/401/403/404/405/413/422/429/500 según el caso. PDO usa excepciones, fetch asociativo y emulación desactivada. Las listas dinámicas de identificadores usan listas permitidas en los puntos revisados.

## 10. Frontend e interfaces de usuario

### 10.1. Inventario

| Interfaz | Finalidad | Usuarios | Archivo |
| --- | --- | --- | --- |
| Landing | presentación, sesión, login/registro | público/ambos | `frontend/index.php` |
| Login | acceso alternativo | público | `frontend/login.php` |
| Recuperación | solicitar/restablecer contraseña | público | páginas de recuperación |
| Dashboard conductor | resumen personal | conductor | `conductor/dashboard.php` |
| Reservar | plaza y datos de mensualidad | conductor | `conductor/reservar.php` |
| Mis reservas | curso, historial, pago, cancelación, renovación | conductor | `conductor/reservas.php` |
| Mis vehículos | catálogo y gestión | conductor | `conductor/vehiculos.php` |
| Pagos Yape | carga e historial | conductor | `conductor/pagos.php` |
| Dashboard admin | KPIs y gráficos | admin | `admin/dashboard.php` |
| Reservas admin | operación y filtros | admin | `admin/reservas.php` |
| Espacios | croquis | admin | `admin/espacios.php` |
| Vehículos admin | consulta global | admin | `admin/vehiculos.php` |
| Pagos admin | revisión y filtros | admin | `admin/pagos.php` |
| Usuarios | cuentas y contexto gestionado | admin | `admin/usuarios.php` |
| Nuevo administrador | alta administrativa | admin | `admin/nuevo-administrador.php` |
| Finanzas | movimientos, modales y CSV | admin | `admin/finanzas.php` |
| Auditoría | búsqueda y detalle | admin | `admin/auditoria.php` |
| Cámaras | vivo, webcam, configuración y PWA | admin | `admin/camaras.php` |
| Configuración | perfil, clave, tema y avisos | ambos | `frontend/configuracion.php` |

### 10.2. UX y validación

- Bootstrap 5 y CSS propio con azul `#2563eb` y tema claro/oscuro.
- Sidebar adaptable, navegación móvil y persistencia local de tema/colapso.
- Formularios con validación HTML y validación obligatoria en servidor.
- Modales para autenticación, pagos, comprobantes, finanzas y cámaras.
- Teclado y ARIA en componentes seleccionados; axe se usa en pruebas.
- Actualización periódica del croquis, AJAX para catálogo/notificaciones/cámaras.
- Gráficos del dashboard implementados con HTML/CSS/SVG, sin biblioteca de gráficos.

Limitaciones: archivos PHP/JS grandes, estilos inline en la landing, dependencia CDN en UI, verificación visual centrada en Chromium y ausencia de evaluación completa con lectores de pantalla.

## 11. Seguridad del sistema

### 11.1. Medidas implementadas

| Control | Evidencia |
| --- | --- |
| Hash de contraseña | `password_hash`/`password_verify`; política 8–72 bytes y rechazo de NUL |
| Sesión | regeneración al autenticar, HttpOnly, SameSite Lax, Strict Mode, Secure en HTTPS |
| Revocación | `session_version` al cambiar estado/contraseña |
| CSRF | token aleatorio, `hash_equals`, POST para cambios |
| Roles | `require_admin`, `require_driver` y control en servidor |
| Propiedad | reserva, vehículo y comprobante validados por usuario |
| PDO | parámetros, errores por excepción, emulación desactivada |
| XSS | helper `h()`/`htmlspecialchars`; JSON con flags seguros en API |
| Rate limiting | archivos bloqueados con HMAC para login, registro, recuperación y cámaras |
| Archivos | MIME real, tamaño, nombre generado, path allowlist, `no-store`, CSP sandbox |
| Auditoría | eventos exitosos y rechazos; conexión independiente de contingencia |
| Cabeceras | nosniff, frame SAMEORIGIN, Referrer-Policy; HSTS en producción |
| Producción | exige HTTPS, secreto largo, usuario SQL no root y contraseña no vacía |
| Proxy | sólo confía encabezados desde IP configurada |
| Cámaras | API go2rtc en loopback, SDP limitado, errores sin credenciales, ICE temporal |

### 11.2. Pendientes y riesgos

| Prioridad | Hallazgo/recomendación | Estado |
| --- | --- | --- |
| Alta | Reconciliar `password_resets` ausente pese a migración registrada. | Verificado |
| Alta | Probar restauración completa y mantener respaldo físico fuera del equipo. | Pendiente documentado |
| Alta | Verificar configuración productiva efectiva: HTTPS, cookies, secretos y usuario SQL mínimo. | Pendiente |
| Alta | Probar autorización de todos los segmentos de vídeo y DVR físico. | Pendiente |
| Media | Auditar ASVS con matriz completa; pruebas actuales no certifican cumplimiento. | Pendiente |
| Media | Revisar CSP global; actualmente se observa CSP específica para comprobantes. | Recomendado |
| Media | Revisar dependencias externas/CDN y considerar integridad/subresource o alojamiento controlado. | Recomendado |
| Media | Ejecutar análisis de dependencias (`composer audit`, npm audit) en entorno con red autorizada. | No ejecutado |
| Baja | Reducir advertencias PHPCS y separar side effects de `app.php`. | Deuda técnica |

No se inspeccionaron ni se copiaron secretos de `backend/config/local.php`, almacenamiento privado, DVR o SMTP.

## 12. Metodología de desarrollo

### 12.1. Evidencia disponible

- Historial Git con commits por mejora entre octubre y noviembre de 2026.
- Documentación por funcionalidad, verificación y pendientes.
- Regla explícita “una mejora, un commit” en `docs/git-workflow.md`.
- Pruebas unitarias, integración y navegador asociadas a mejoras.
- Migraciones y procedimientos de recuperación.

### 12.2. Dictamen

No existe evidencia suficiente de Scrum, Kanban u otra metodología formal: no se encontraron Product Backlog, Sprint Backlog, historias con criterios uniformes, ceremonias, responsables o cronograma de sprints. Se observa un **proceso incremental e iterativo orientado a mejoras**, con control de versiones, documentación y verificación técnica. Para el informe se debe describir esta práctica verificable y sólo declarar una metodología académica si el desarrollador aporta evidencia real.

### 12.3. Evolución verificable

El historial muestra endurecimiento y calidad, filtros/auditoría, finanzas, cámaras, recuperación, sesiones en landing, gestión de conductores, creación de administradores, identidad visual, WebRTC/PWA y manual de usuario. No deben inventarse horas, reuniones o responsables.

## 13. Pruebas y calidad del software

### 13.1. Inventario

- Unitarias: `tests/unit/SecurityPolicyTest.php`.
- Política de ingreso: `tests/reservation_entry_policy.php`.
- Integración: `tests/integration.php`.
- Concurrencia: `tests/concurrency.php` y workers.
- Restauración: `tests/restore.php`.
- Pruebas específicas: administradores, gestión de conductor, catálogo, ciclo, filtros, cámaras, grabaciones y preparación remota.
- E2E Playwright: 17 archivos en `tests/browser/`, proyectos escritorio y móvil.
- Accesibilidad seleccionada: axe-core en escenarios de navegador.

### 13.2. Resultado ejecutado el 29/11/2026

Comando: `C:\xampp\php\php.exe tools\quality.php`.

| Control | Resultado real |
| --- | --- |
| PHP lint | 131 archivos correctos |
| Skills | 5 manifests con validación básica |
| Política de ingreso | 11/11 casos correctos |
| PHPUnit | 7 pruebas, 13 aserciones, 100 % correctas |
| PHPStan nivel 5 | Sin errores |
| PHPCS | 0 errores; 24 advertencias en cinco archivos |
| Resultado | `BASELINE OK` |

Durante PHPUnit se escribió en el log un texto sintético semejante a una contraseña para verificar que el mensaje inesperado no llegue al usuario; no corresponde a una credencial real.

### 13.3. Limitaciones de la evidencia

No se ejecutaron durante este análisis las pruebas de integración, navegador, concurrencia, restauración ni cámaras porque requieren bases temporales, servicios o runtimes adicionales. Sus resultados históricos están documentados, pero no se presentan como ejecución actual. Tampoco se realizaron pruebas de carga, pentesting, DVR físico, correo real o teléfonos físicos.

### 13.4. Calidad y mantenibilidad

Fortalezas: tipos estrictos, validación, capas reconocibles, transacciones, migraciones con checksum, pruebas variadas y documentación extensa. Deuda: vistas/controladores grandes, SQL directo en algunas vistas, duplicados `.backup.php`, scripts históricos `migrar_*.sh`, esquema no consolidado, advertencias de estilo y documentación que puede quedar desactualizada frente al código.

## 14. Implementación y despliegue

### 14.1. Requisitos de software verificados

- Windows con XAMPP o servidor equivalente.
- Apache 2.4+, PHP 8.2 con Fileinfo, Mbstring, OpenSSL, PDO y PDO MySQL.
- MariaDB 10.4+.
- Composer para PHPMailer y herramientas de desarrollo.
- Node.js 20+ sólo para pruebas Playwright; existe Node portátil 22.23.3.
- Navegador moderno; Chromium se usa en automatización.
- Opcionales de cámaras: go2rtc, FFmpeg, Cloudflared y TURN.

No se documentan requisitos mínimos de CPU, RAM, disco, ancho de banda ni retención. Deben medirse según usuarios, vídeo y almacenamiento.

### 14.2. Instalación local inferida de scripts

1. Clonar/copiar el proyecto bajo `C:\xampp\htdocs\devioz-parking-php`.
2. Ejecutar `composer install` y, para pruebas, `npm install`/`npm ci`.
3. Crear `devioz_parking` con `database/sql/schema.sql` y datos iniciales sólo si corresponde.
4. Ejecutar `tools/migrate.php` con cuenta de migración.
5. Importar catálogo con `tools/import-vehicle-catalog.php`.
6. Ejecutar `tools/setup-local.php` para cuenta SQL limitada y configuración privada, si no existe.
7. Iniciar Apache/MariaDB y abrir la URL local.
8. Ejecutar `tools/quality.php` y pruebas pertinentes sobre bases aisladas.

Este procedimiento debe validarse en una instalación limpia; la deriva detectada demuestra que el registro de migraciones no basta sin comprobar tablas reales.

### 14.3. Producción

Existe `deploy/apache-production.conf.example` con HTTPS/TLS y ocultación de versión, pero no evidencia de un servidor productivo activo. Producción exige variables de entorno; el proyecto no carga `.env` automáticamente y omite `local.php` con `APP_ENV=production`. Deben configurarse backups, cron/tareas, permisos, certificados, SMTP, monitoreo, rotación de logs y recuperación.

### 14.4. Mantenimiento

- Aplicar migraciones con usuario separado y respaldo probado.
- Ejecutar ciclo de reservas y cola de correos mediante tarea programada.
- Respaldar MariaDB, comprobantes, grabaciones y configuración privada fuera de Git.
- Verificar espacio para grabaciones y política de retención.
- Mantener herramientas de cámaras fuera del acceso HTTP.

## 15. Diagramas del sistema

### 15.1. Casos de uso equivalentes

```mermaid
flowchart LR
    C((Conductor)) --> CV[Gestionar vehículos]
    C --> CR[Reservar y renovar plaza]
    C --> CP[Presentar pago Yape]
    C --> CC[Solicitar cancelación]
    C --> CN[Consultar notificaciones/configuración]
    A((Administrador)) --> AR[Gestionar reservas e ingreso/salida]
    A --> AP[Revisar pagos]
    A --> AU[Gestionar usuarios]
    A --> AF[Gestionar finanzas]
    A --> AA[Consultar auditoría]
    A --> AC[Gestionar cámaras y grabaciones]
    A --> GC[Gestionar operaciones de un conductor]
    T((Responsable técnico)) --> M[Instalar, migrar, respaldar y configurar servicios]
```

### 15.2. Diagrama de componentes

```mermaid
flowchart TB
    subgraph Browser
      HTML[Vistas HTML/Bootstrap]
      APP[app.js / theme.js / finance.js]
      VIDEO[cameras.js / WebRTC / MediaRecorder]
    end
    subgraph PHP
      EP[Entry points frontend]
      AUTH[Auth y permisos]
      CTRL[Controladores]
      SERV[Servicios]
      MOD[Modelos PDO]
    end
    subgraph Data
      DB[(MariaDB)]
      FILES[(Uploads y storage privado)]
    end
    HTML --> EP
    APP --> EP
    VIDEO --> EP
    EP --> AUTH --> CTRL
    CTRL --> SERV
    CTRL --> MOD
    SERV --> MOD --> DB
    SERV --> FILES
```

### 15.3. Secuencia de reserva y pago

```mermaid
sequenceDiagram
    actor C as Conductor
    participant V as Vista PHP
    participant RC as ReservationController
    participant DB as MariaDB
    participant PC as PaymentController
    actor A as Administrador
    C->>V: selecciona vehículo, plaza y fecha
    V->>RC: store(datos)
    RC->>DB: bloquea plaza y busca reserva abierta
    alt plaza disponible
      RC->>DB: crea reserva + marca plaza reservada
      DB-->>C: reserva confirmada
    else ocupada
      DB-->>C: error controlado
    end
    C->>PC: operación Yape + comprobante
    PC->>DB: crea pago pendiente
    A->>PC: aprobar/rechazar
    PC->>DB: bloquea pago y reserva; actualiza estados
    DB-->>C: notificación de resultado
```

### 15.4. Flujo de información

```mermaid
flowchart LR
    I[Formularios/archivos/acciones] --> VH[Validación HTTP y CSRF]
    VH --> RB[Reglas de negocio y permisos]
    RB --> TX[Transacciones/consultas PDO]
    TX --> DB[(Datos operativos)]
    RB --> AL[Auditoría]
    RB --> NO[Notificaciones]
    DB --> PR[Presentación HTML/JSON/CSV/archivo]
    AL --> DB
    NO --> DB
```

### 15.5. Navegación

```mermaid
flowchart TD
    L[Landing] --> LOGIN[Login/Registro/Recuperación]
    LOGIN --> R{Rol}
    R -- Conductor --> DC[Dashboard conductor]
    DC --> RV[Reservar]
    DC --> MR[Mis reservas]
    DC --> MV[Mis vehículos]
    DC --> PY[Pagos Yape]
    R -- Administrador --> DA[Dashboard admin]
    DA --> RA[Reservas]
    DA --> ES[Espacios]
    DA --> VA[Vehículos]
    DA --> PA[Pagos]
    DA --> CA[Cámaras/Grabaciones]
    DA --> US[Usuarios]
    DA --> FI[Finanzas]
    DA --> AU[Auditoría]
    DC --> CFG[Configuración/Notificaciones]
    DA --> CFG
```

### 15.6. Actividad de recuperación de contraseña

```mermaid
flowchart TD
    A[Solicitar recuperación] --> B[Respuesta pública uniforme]
    B --> C{Cuenta activa y tabla disponible}
    C -- No --> Z[No se revela existencia]
    C -- Sí --> D[Token aleatorio, hash y cifrado]
    D --> E[Worker SMTP]
    E --> F[Usuario abre enlace de un solo uso]
    F --> G[Valida token, expiración, cuenta y fingerprint]
    G --> H[Cambia hash y aumenta session_version]
    H --> I[Consume token, audita y notifica]
```

## 16. Resultados e impacto del proyecto

### 16.1. Resultados comprobados técnicamente

- Aplicación funcional con dos roles y rutas protegidas.
- Persistencia de reservas, pagos, vehículos, usuarios, egresos y auditoría.
- Controles concurrentes en reservas/pagos.
- Dashboard, filtros, CSV y notificaciones.
- Catálogo local importado y biblioteca de grabaciones.
- Baseline de calidad correcto al 29/11/2026.

### 16.2. Beneficios esperados, no medidos

- Menor esfuerzo de consulta y consolidación manual.
- Menor riesgo de doble asignación.
- Mejor trazabilidad y disponibilidad de información.
- Mayor control financiero y operativo.
- Mejor atención al conductor mediante autogestión.

No existen estadísticas de productividad, reducción de tiempos, satisfacción, ahorro, ingresos ni impacto social/económico. Deben obtenerse con indicadores y validación organizacional.

## 17. Estado actual del proyecto

### 17.1. Funcionalidades terminadas

Autenticación principal, usuarios/roles, perfil, vehículos, reservas, pagos manuales, ingreso/salida, cancelación, renovación, espacios, finanzas, auditoría, notificaciones, dashboard, webcam, grabaciones manuales, biblioteca y PWA limitada.

### 17.2. Parciales o pendientes

- Recuperación: código completo, pero tabla real ausente y entrega SMTP real pendiente.
- DVR: bridge y pruebas sintéticas; falta dispositivo/firmware/canales reales.
- Acceso remoto: herramientas y plantillas; faltan cuenta, dominio, HTTPS, TURN y campo.
- Grabaciones DVR: biblioteca sólo de webcam; falta histórico físico, recorte y MP4 compartible.
- Producción: plantilla disponible; no hay despliegue demostrado.

### 17.3. Errores y limitaciones identificados

1. Deriva `schema_migrations`/`password_resets`.
2. Esquema no consolidado.
3. Advertencias PHPCS y mezcla símbolo/side effect en `app.php`.
4. Archivos `.backup.php` y scripts de migración histórica aumentan ambigüedad.
5. Node/npm no están en PATH; se depende de runtime portátil para ciertas pruebas.
6. Sin datos de capacidad, rendimiento o retención.
7. Dependencias UI CDN requieren conectividad o estrategia local.
8. No hay README raíz de instalación integral.

### 17.4. Recomendaciones priorizadas

1. Respaldar y reconciliar `password_resets`; corregir ledger sólo mediante procedimiento documentado.
2. Generar un snapshot de esquema consolidado verificable y prueba de instalación limpia.
3. Ejecutar integración/E2E en fixture nuevo después de reconciliar esquema.
4. Configurar y probar SMTP real sin exponer secretos.
5. Completar pruebas de campo de DVR, móviles y acceso remoto.
6. Definir backup externo, retención, monitoreo y recuperación.
7. Reducir advertencias, dividir archivos grandes y retirar backups del árbol funcional tras revisión.
8. Elaborar README de instalación/despliegue y matriz ASVS seleccionada.
9. Medir rendimiento y capacidad con escenarios reales.
10. Validar requisitos y aceptación con usuarios de la organización.

## 18. Evidencias para el informe académico

| Evidencia | Ubicación | Captura/uso recomendado |
| --- | --- | --- |
| Landing y autenticación | `frontend/index.php` | Portada y modal mostrando acceso y registro |
| Panel conductor | `frontend/conductor/dashboard.php` | Resumen de reserva/plaza sin datos sensibles |
| Reserva | `reservar.php`, `ReservationController` | Selección de plaza y confirmación |
| Pago | vistas de pagos, `PaymentController` | Estado pendiente y revisión admin |
| Dashboard admin | `frontend/admin/dashboard.php` | KPIs y gráficos con datos anonimizados |
| Croquis | `frontend/admin/espacios.php` | Estados de plazas y leyenda |
| Finanzas | `frontend/admin/finanzas.php` | Balance, filtros y CSV sin datos personales |
| Auditoría | `frontend/admin/auditoria.php` | Filtros y detalle anonimizado |
| Cámaras | `frontend/admin/camaras.php` | Interfaz; indicar si señal es sintética/webcam |
| Arquitectura | `backend/`, `frontend/`, `database/` | Árbol en VS Code y diagrama de este archivo |
| Base de datos | `database/sql`, migraciones | DER y estructura en phpMyAdmin sin filas sensibles |
| Seguridad | `session.php`, `permissions.php`, `VoucherService` | Fragmentos breves de controles |
| Pruebas | `tests/`, `tools/quality.php` | Terminal con BASELINE OK y limitaciones |
| Evolución | `git log` y `docs/git-workflow.md` | Historial de commits por mejora |
| Manual | `docs/manual-de-usuario.md` | Evidencia de documentación entregable |

Capturas sugeridas: una por actor, reserva completa en estados clave, pago pendiente/aprobado, croquis, finanzas, auditoría, configuración de cámaras, estructura del repositorio, DER y ejecución de calidad. Ocultar correos reales, nombres, IP, tokens, rutas privadas y comprobantes.

## 19. Matriz de trazabilidad

| Objetivo | RF | Módulo/función | Archivos | Tablas | Pruebas/evidencia | Estado |
| --- | --- | --- | --- | --- | --- | --- |
| OE-01 | RF-01,05–08 | cuentas y vehículos | Auth/Admin/Vehicle controllers | users, vehicles, catálogo | unit, integration, vehicle-catalog, users-status | Implementado |
| OE-02 | RF-09–14,18 | reserva/ciclo/croquis | ReservationController, Lifecycle, vistas | reservations, spaces | entry-policy, lifecycle, filters, concurrency | Implementado |
| OE-03 | RF-15–17 | pago y comprobante | PaymentController, VoucherService | payments, reservations | integration, flows | Implementado manual |
| OE-04 | RF-12–14 | ingreso/salida/cancelación | ReservationController | reservations, spaces, payments | entry-policy, lifecycle | Implementado |
| OE-05 | RF-19–21,30 | finanzas/dashboard | FinanceController, dashboards | payments, expenses | expense-validation, integration | Implementado |
| OE-06 | RF-22–23 | auditoría/notificaciones | Audit/Notification services | audit_logs, notifications | audit.spec, flows.spec | Implementado |
| OE-07 | RF-24–29 | cámaras/grabaciones | Camera*, grabaciones, JS | cameras, camera_recordings | camera suites | Parcial campo real |
| Transversal | RF-02–04 | sesión/configuración/recuperación | auth, settings, recovery | users, preferences, password_resets | unit, recovery.spec | Parcial por deriva |

## 20. Información faltante para el informe

### Organización y contexto

- Razón social, RUC, rubro, sede, misión, visión y organigrama.
- Área donde se realizaron las prácticas, jefe inmediato y usuarios involucrados.
- Problema institucional validado, causas, efectos y evidencia.
- Proceso AS-IS real y documentos utilizados antes del sistema.
- Alcance acordado, exclusiones y criterios de aceptación firmados.

### Gestión académica y del proyecto

- Fechas reales de inicio/fin, horas, cronograma y actividades por periodo.
- Metodología realmente utilizada, reuniones, responsables, backlog o historias.
- Participación individual del practicante y aportes de terceros.
- Entregables aceptados y actas/constancias.

### Resultados y validación

- Indicadores base y posteriores: tiempos, errores, ocupación, cobro y productividad.
- Encuestas, entrevistas, pruebas de aceptación y observaciones de usuarios.
- Costos, presupuesto, retorno esperado y recursos de hardware.
- Impacto social/económico validado por la organización.
- Incidentes, soporte y disponibilidad real.

### Infraestructura y producción

- Servidor definitivo, dominio, certificados, red, backup y responsable operativo.
- Modelo/firmware DVR, cámaras, codec, retención y permisos.
- Proveedor SMTP, TURN/VPN y políticas de seguridad.
- Capacidad, concurrencia, volumen, RPO/RTO y periodo de retención.
- Evidencia de despliegue productivo o staging.

### Fuentes académicas

- Marco teórico, antecedentes, normas institucionales UCV y formato de citación.
- Referencias bibliográficas sobre sistemas de estacionamiento, seguridad, UX, bases de datos y metodología.
- Aprobación para utilizar capturas y datos anonimizados.

## Conclusiones del análisis

1. DEVIOZ PARKING posee un alcance funcional amplio y coherente con un sistema de gestión mensual de estacionamiento.
2. Las reglas de reserva, pago e ingreso muestran controles de integridad, autorización y concurrencia superiores a un CRUD básico.
3. El proyecto cuenta con documentación y pruebas variadas, pero la evidencia no autoriza afirmar disponibilidad productiva, certificación de seguridad o accesibilidad completa.
4. La principal inconsistencia actual es la ausencia de `password_resets` pese a que su migración figura aplicada; debe resolverse antes de presentar recuperación de contraseña como operativa.
5. El módulo de cámaras está técnicamente avanzado, pero la evidencia real del DVR, acceso remoto y dispositivos físicos sigue pendiente.
6. Para el informe académico todavía se necesita información institucional, metodología real, cronograma, indicadores y validación de usuarios que no puede derivarse del código.

## Componentes no analizados o analizados parcialmente

- `vendor/` y `node_modules/`: excluidos por ser dependencias de terceros; se revisaron manifests y lockfiles.
- Binarios, imágenes, vídeos, logs y `tools/runtime/`: excluidos del contenido; se revisaron referencias, versiones y scripts de instalación.
- `backend/config/local.php` y almacenamiento privado: excluidos para no exponer secretos.
- Datos personales y filas operativas: no se inspeccionaron; sólo se consultó `information_schema` y el ledger de migraciones.
- DVR Hikvision, SMTP real, Cloudflare, TURN y red del cliente: no disponibles en el entorno de análisis.
- Revisión visual manual actual en navegador: no realizada; se usó código y evidencia histórica documentada.
- Pruebas de integración/E2E actuales: no ejecutadas para evitar crear fixtures/servicios adicionales; sólo se ejecutó el baseline no destructivo.

---

**Archivos de referencia principales:** `composer.json`, `package.json`, `backend/bootstrap.php`, `backend/auth/`, `backend/controllers/`, `backend/models/`, `backend/services/`, `frontend/`, `database/`, `tests/`, `tools/quality.php`, `docs/development-quality.md`, `docs/client-readiness-2026-10-15.md`, `docs/camera-preparation-2026-10-30.md`, `docs/manual-de-usuario.md` y el historial Git de la rama revisada.
