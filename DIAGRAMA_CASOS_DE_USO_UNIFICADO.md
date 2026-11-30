# Análisis específico para el diagrama UML unificado de casos de uso

**Proyecto:** DEVIOZ PARKING
**Fecha de análisis:** 29 de noviembre de 2026
**Alcance:** comportamiento implementado en el código fuente actual
**Propósito:** sustentar un único diagrama académico de casos de uso para Conductor y Administrador

## Criterio de interpretación UML

Este análisis distingue un objetivo observable del actor de una validación interna, una precondición o una secuencia de actividades. La relación `<<include>>` se propone solamente cuando el caso principal ejecuta obligatoriamente el comportamiento incluido. La relación `<<extend>>` se propone cuando un comportamiento adicional se inserta de manera condicional en un punto definido del caso base. Una sesión activa se documenta como precondición y no como inclusión repetida. Las flechas `include` van del caso principal al incluido; las flechas `extend` van del caso que amplía al caso base; y las generalizaciones van del actor especializado al actor general.

## 1. Actores del sistema

### 1.1 Actores reales

| Actor | Naturaleza | Responsabilidades y permisos verificados | Evidencia principal |
|---|---|---|---|
| Conductor | Rol persistido `driver` | Registrarse públicamente, autenticarse, gestionar sus vehículos, consultar plazas, crear reservas mensuales, presentar pagos Yape, renovar mensualidades vencidas, solicitar cancelaciones, consultar historial, administrar su perfil y preferencias, y gestionar sus notificaciones. Solo puede operar recursos propios. | `backend/controllers/AuthController.php::register`; `backend/auth/permissions.php::require_driver`; `backend/controllers/VehicleController.php`; `backend/controllers/ReservationController.php`; `backend/controllers/PaymentController.php` |
| Administrador | Rol persistido `admin` | Autenticarse, administrar cuentas, consultar plazas y vehículos, revisar pagos, gestionar reservas y cancelaciones, registrar ingresos/salidas, operar cuentas de conductores de forma asistida, gestionar finanzas, auditoría, cámaras, grabaciones, perfil, preferencias y notificaciones. | `backend/auth/permissions.php::require_admin`; `backend/controllers/AdminController.php`; `backend/controllers/FinanceController.php`; `backend/controllers/CameraController.php`; `backend/auth/DriverContext.php` |
| Visitante o aspirante a conductor | Estado previo a poseer cuenta; no es un rol almacenado | Consultar la parte pública, registrarse como conductor, iniciar sesión o solicitar recuperación de contraseña. El registro siempre crea el rol `driver`; no permite autorregistrar administradores. | `frontend/index.php`; `frontend/login.php`; `backend/auth/register.php`; `backend/controllers/AuthController.php::register`; `frontend/includes/recovery-page.php` |

No aparecen actores externos automatizados que ejecuten un caso de uso completo. Yape se utiliza como medio de pago manual: el sistema no consume una API de Yape ni recibe confirmación automática. El DVR/puente de cámaras y el correo SMTP son sistemas externos de soporte técnico, pero no sustituyen al Administrador como iniciador de los casos de uso mostrados.

### 1.2 Funcionalidades compartidas

Conductor y Administrador comparten:

- iniciar y cerrar sesión;
- consultar y actualizar el perfil;
- cambiar la contraseña;
- configurar preferencias de notificación;
- consultar, marcar y limpiar notificaciones.

Estas operaciones usan `require_auth()` y no dependen de un rol concreto (`backend/controllers/SettingsController.php`, `backend/controllers/NotificationController.php`, `backend/auth/session.php`).

### 1.3 Generalización entre actores

Sí corresponde una generalización hacia el actor conceptual **Usuario autenticado**, porque Conductor y Administrador heredan exactamente las asociaciones compartidas anteriores. Es un actor UML abstracto que representa una sesión válida, no un tercer rol almacenado en `users`.

No corresponde generalizar **Administrador** desde **Conductor**, ni viceversa. Aunque el administrador puede operar para un conductor, el código exige una selección explícita y validada mediante `DriverContext::managed()`; no le concede el rol `driver` ni hace que `require_driver()` acepte administradores. La gestión asistida es una capacidad administrativa independiente.

## 2. Casos de uso del conductor

| Área | Caso de uso | Resultado observable | Precondiciones y reglas verificadas | Evidencia |
|---|---|---|---|---|
| Autenticación | Registrarse como conductor | Crea una cuenta activa `driver` e inicia sesión | Visitante; nombre, correo único y contraseña válidos; confirmación coincidente; límite de intentos | `AuthController::register`; `backend/auth/register.php` |
| Autenticación | Iniciar sesión | Establece la sesión y redirige al panel del rol | Cuenta activa, credenciales válidas y límites de intentos | `AuthController::login`; `backend/auth/login.php` |
| Autenticación | Cerrar sesión | Destruye la sesión y su cookie | Sesión activa para registrar auditoría; POST con CSRF en la interfaz | `AuthController::logout`; `backend/auth/logout.php` |
| Autenticación | Recuperar contraseña | Solicita token y establece una nueva contraseña | Implementación de código presente; depende de `password_resets` y correo/configuración | `PasswordRecoveryService`; `RecoveryMailer`; `frontend/includes/recovery-page.php` |
| Vehículos | Consultar vehículos propios | Lista los vehículos del conductor seleccionado | Sesión de conductor o contexto asistido válido | `VehicleController::index`; `Vehicle::forUser` |
| Vehículos | Registrar vehículo | Crea vehículo asociado a la cuenta | Placa peruana válida y única, tipo permitido, marca/modelo válidos | `VehicleController::store`; `VehicleCatalog::validateSelection` |
| Vehículos | Eliminar vehículo | Elimina un vehículo propio | Propiedad; no debe tener reserva confirmada o activa | `VehicleController::destroy`; `Vehicle::hasOpenReservation` |
| Disponibilidad | Consultar disponibilidad de plazas | Muestra plazas y su estado | Sesión activa; lectura del estacionamiento y plazas | `ReservationController::createData`; `Space::forParking`; `AdminController::dashboardForCurrentUser` |
| Reservas | Crear reserva mensual | Genera una reserva confirmada, sin pagar, y reserva la plaza | Vehículo propio ya registrado, plaza elegida disponible, fecha no pasada | `ReservationController::store` |
| Pagos | Presentar pago Yape | Registra pago pendiente y comprobante para revisión | Reserva propia elegible y sin pago activo; Yape; código de tres dígitos; archivo válido | `PaymentController::submit` |
| Renovaciones | Renovar mensualidad | Crea una nueva reserva enlazada a la anterior | Reserva propia vencida, sin cancelación pendiente, vehículo fuera, misma plaza libre | `ReservationController::renew` |
| Cancelaciones | Solicitar cancelación | Deja una solicitud pendiente para revisión | Reserva propia confirmada, sin otra solicitud; motivo mínimo de cinco caracteres | `ReservationController::requestCancellation` |
| Historial | Consultar reservas e historial | Muestra reservas actuales o históricas y sus estados | Sesión activa; alcance limitado al propietario | `ReservationController::index`; `Reservation::forUser`; `frontend/conductor/reservas.php` |
| Historial | Consultar pagos | Muestra los pagos y estados del conductor | Sesión activa y propiedad de las reservas | `frontend/conductor/pagos.php`; `Payment` |
| Cuenta | Gestionar configuración | Actualiza perfil, contraseña y preferencias | Sesión activa; validaciones específicas por operación | `SettingsController::profile`, `password`, `preferences` |
| Cuenta | Gestionar notificaciones | Consulta, marca como leídas o elimina las ya leídas | Sesión activa; operaciones de escritura con CSRF | `NotificationController::index`, `mark` |

## 3. Casos de uso del administrador

| Área | Caso de uso | Alcance implementado | Evidencia |
|---|---|---|---|
| Autenticación | Iniciar/cerrar sesión | Acceso a panel administrativo y cierre seguro de sesión | `AuthController::login`, `logout`; `backend/auth/login.php` |
| Usuarios | Consultar y filtrar usuarios | Lista por búsqueda, rol y estado | `AdminController::users`; `frontend/admin/usuarios.php` |
| Usuarios | Activar o desactivar usuario | Cambia estado, revoca sesiones al desactivar y protege al último administrador | `AdminController::changeUserStatus`; `User::setStatus` |
| Usuarios | Crear administrador | Crea una cuenta administrativa activa | `AdminController::createAdministrator`; `frontend/admin/nuevo-administrador.php` |
| Plazas | Consultar plazas y ocupación | Croquis, estados, conductor, vehículo, vigencia y pago | `AdminController::spaces`; `Space::allDetailed`; `frontend/admin/espacios.php` |
| Plazas | Modificar plaza manualmente | **No implementado en la interfaz actual**; el estado cambia mediante reserva, ingreso, salida, cancelación o vencimiento | No hay acción POST en `frontend/admin/espacios.php`; cambios internos en `ReservationController` |
| Reservas | Consultar y filtrar reservas | Vista administrativa con filtros y mantenimiento del ciclo de vida | `ReservationController::adminData`; `ReservationFilters` |
| Reservas | Registrar ingreso | Activa la reserva y ocupa la plaza después de validar condiciones | `ReservationController::checkin`, `entryBlockReason` |
| Reservas | Registrar salida | Cambia a confirmada o vencida y actualiza la plaza | `ReservationController::checkout` |
| Reservas | Cerrar mensualidad vencida | Expira la reserva y libera la plaza | `ReservationController::closeExpired` |
| Pagos | Revisar comprobantes | Consulta pagos y permite decidir sobre los pendientes | `AdminController::payments`; `frontend/admin/pagos.php` |
| Pagos | Aprobar pago | Marca el pago como `paid` y sincroniza la reserva | `AdminController::confirmPayment`; `PaymentController::confirm/review` |
| Pagos | Rechazar pago | Marca el pago rechazado y devuelve la reserva a `unpaid` | `AdminController::rejectPayment`; `PaymentController::reject/review` |
| Cancelaciones | Revisar solicitud de cancelación | Consulta motivo y estado pendiente | `frontend/admin/reservas.php`; `ReservationController::adminData` |
| Cancelaciones | Aprobar cancelación | Cancela/libera cuando procede y rechaza pagos pendientes asociados | `ReservationController::approveCancellation` |
| Cancelaciones | Rechazar cancelación | Conserva la reserva y registra obligatoriamente una nota | `ReservationController::rejectCancellation` |
| Gestión asistida | Operar cuenta de conductor | Accede a panel, vehículos, reservas y pagos del conductor activo seleccionado | `DriverContext::managed`, `user`, `path`; enlaces desde `frontend/admin/usuarios.php` |
| Finanzas | Gestionar finanzas | Consulta ingresos/egresos/saldo, crea o actualiza egresos y exporta CSV | `FinanceController::overview`, `createExpense`, `updateExpense`; `frontend/admin/finanzas.php` |
| Auditoría | Consultar auditoría | Filtra y consulta eventos registrados | `AdminController::audit`; `AuditLog::all`; `frontend/admin/auditoria.php` |
| Cámaras | Gestionar cámaras y vídeo en vivo | CRUD de canales, conexión al puente y visualización WebRTC cuando está configurado | `CameraController`; `CameraBridgeService`; `frontend/admin/camaras.php` |
| Grabaciones | Gestionar grabaciones | Graba desde el equipo, guarda, consulta calendario/biblioteca, reproduce y descarga | `CameraRecordingService`; `frontend/admin/grabaciones.php`; `frontend/assets/js/webcam-recording.js` |
| Cuenta | Gestionar configuración y notificaciones | Mismas operaciones compartidas del usuario autenticado | `SettingsController`; `NotificationController` |

## 4. Relaciones `include`

Las siguientes relaciones son obligatorias dentro del comportamiento del caso principal. Algunas representan subfunciones de negocio relevantes aunque su validación final se ejecute internamente en el servidor.

| Caso de uso principal | Caso de uso incluido | Justificación | Archivo y función que respaldan la relación |
|---|---|---|---|
| Crear reserva mensual | Validar disponibilidad de plaza | Toda creación vuelve a consultar y bloquea la plaza con estado `available`; si ya no está disponible, la reserva no se crea. No basta con haberla consultado antes. | `backend/controllers/ReservationController.php::store` (`SELECT ... FROM spaces ... status='available' FOR UPDATE`) |
| Crear reserva mensual | Seleccionar vehículo propio | La reserva exige `vehicle_id` y verifica que pertenezca al conductor. La selección es obligatoria; **registrar** el vehículo previamente no forma parte de esta ejecución. | `ReservationController::store`; `Vehicle::findOwned` |
| Presentar pago Yape | Adjuntar comprobante | El envío siempre exige un archivo cargado, tamaño permitido y MIME admitido; sin comprobante se rechaza la operación. | `backend/controllers/PaymentController.php::submit` |
| Solicitar cancelación | Registrar motivo | El caso no puede completarse sin motivo saneado de al menos cinco caracteres. | `backend/controllers/ReservationController.php::requestCancellation` |
| Registrar ingreso vehicular | Validar condiciones de ingreso | Antes de activar la reserva se ejecuta obligatoriamente `entryBlockReason`; cualquier motivo de bloqueo impide el ingreso. | `ReservationController::checkin`; `ReservationController::entryBlockReason` |
| Operar cuenta de conductor de forma asistida | Seleccionar conductor activo | Todas las operaciones asistidas requieren el parámetro de conductor, una sesión administrativa y que la cuenta seleccionada exista, sea `driver` y esté activa. | `backend/auth/DriverContext.php::managed`, `user` |

### Relaciones deliberadamente no modeladas como `include`

- **Iniciar sesión** no se incluye desde cada caso protegido: una sesión activa es una precondición comprobada por `require_auth()`, `require_driver()` o `require_admin()`.
- **Registrar vehículo** no se incluye en **Crear reserva mensual**: el vehículo debe existir previamente y la pantalla de reserva solo ofrece los ya registrados. Si no existe ninguno, se dirige al usuario al módulo de vehículos (`frontend/conductor/reservar.php`; `ReservationController::createData`).
- **Consultar disponibilidad** no se incluye como sustituto de **Validar disponibilidad**. Consultar es una interacción informativa; validar es la comprobación transaccional obligatoria al confirmar la reserva.
- **Presentar pago** no se incluye en **Crear reserva**: la reserva se guarda con `payment_status='unpaid'` y el comprobante se presenta después mediante una operación independiente.
- **Renovar mensualidad** no incluye **Crear reserva mensual** en el sentido UML. La renovación crea técnicamente un nuevo registro, pero ejecuta reglas propias y no invoca `ReservationController::store`; usa `ReservationController::renew`.
- Aprobar y rechazar no se incluyen simultáneamente en una revisión, porque son decisiones alternativas.

## 5. Relaciones `extend`

| Caso de uso que extiende | Caso de uso base | Condición de ejecución | Justificación | Archivo y función que respaldan la relación |
|---|---|---|---|---|
| Recuperar contraseña | Iniciar sesión | El visitante no recuerda su contraseña y elige recuperación | Es un flujo alternativo condicional que permite volver a autenticarse; no forma parte de todo inicio de sesión. Su operatividad depende de la infraestructura indicada en el apartado de funcionalidades parciales. | `frontend/recuperar-password.php`; `frontend/restablecer-password.php`; `PasswordRecoveryService` |
| Aprobar pago | Revisar comprobante de pago | El comprobante está `pending`, la reserva sigue siendo elegible y el administrador decide aprobar | La revisión posee un punto de decisión; aprobar agrega la transición `paid` y actualiza el estado de pago de la reserva. | `frontend/admin/pagos.php`; `AdminController::confirmPayment`; `PaymentController::confirm`, `review` |
| Rechazar pago | Revisar comprobante de pago | El comprobante está `pending` y el administrador decide rechazar | Es la alternativa de decisión que marca `rejected` y devuelve la reserva a `unpaid`. | `AdminController::rejectPayment`; `PaymentController::reject`, `review` |
| Aprobar cancelación | Revisar solicitud de cancelación | La solicitud está `pending`, el vehículo no está dentro y el administrador decide aprobar | Amplía la revisión con cancelación/liberación de plaza y tratamiento de pagos pendientes. | `frontend/admin/reservas.php`; `ReservationController::approveCancellation` |
| Rechazar cancelación | Revisar solicitud de cancelación | La solicitud está `pending`, el administrador decide rechazar y registra una nota mínima de cinco caracteres | Amplía la revisión conservando la reserva y notificando el rechazo motivado. | `frontend/admin/reservas.php`; `ReservationController::rejectCancellation` |

### Casos opcionales que no constituyen `extend`

Renovar una mensualidad y solicitar una cancelación son objetivos independientes iniciados por el conductor sobre una reserva elegible. Que sus botones aparezcan condicionalmente en el historial no basta para afirmar que extienden «Consultar historial». Por ello se representan con asociaciones directas y restricciones, no con `extend`.

## 6. Validación de procesos específicos

### 6.1 Vehículo y reserva

Registrar un vehículo es obligatorio **antes de poder reservar**, pero es opcional respecto del acto de navegar o consultar disponibilidad. No se registra dentro del proceso de reserva. `ReservationController::createData()` carga `Vehicle::forUser()`, la interfaz avisa «Primero registra un vehículo» cuando la lista está vacía, y `ReservationController::store()` exige un `vehicle_id` propio. UML: **Registrar vehículo** es un caso independiente; **Seleccionar vehículo propio** sí es una inclusión obligatoria de **Crear reserva mensual**.

### 6.2 Consulta y validación de disponibilidad

Son operaciones diferentes:

1. **Consultar disponibilidad** muestra estados al usuario mediante `Space::forParking()` y paneles/resúmenes.
2. **Validar disponibilidad** sucede al confirmar la reserva dentro de una transacción y con `FOR UPDATE` para evitar una doble asignación concurrente.

La consulta no garantiza que la plaza continúe libre; por eso la validación es obligatoria en la creación.

### 6.3 Reserva y comprobante

Presentar el comprobante no es parte obligatoria de crear la reserva. `ReservationController::store()` crea la reserva `confirmed` y `unpaid`. Posteriormente `PaymentController::submit()` recibe una reserva propia elegible, el código de seguridad y el archivo, crea un pago `pending` y actualiza la reserva a `payment_status='pending'`. Es un caso de uso independiente. Dentro de **Presentar pago Yape**, adjuntar el comprobante sí es obligatorio.

### 6.4 Renovación

La renovación reutiliza entidades y reglas de dominio, pero no invoca el flujo normal `store()`. `ReservationController::renew()` exige una reserva vencida, salida registrada, ausencia de cancelación pendiente, vehículo todavía propio y misma plaza disponible. Después crea una nueva reserva, la enlaza mediante `renewed_from_id`, reserva la plaza y requiere un nuevo pago. Por tanto, debe mostrarse como caso independiente, no como `include` de «Crear reserva».

### 6.5 Cancelación y motivo

El motivo es obligatorio: se limpia a un máximo de 1000 caracteres y debe contener al menos cinco. La solicitud solo procede para una reserva propia con estado `confirmed` y sin solicitud pendiente. Se modela `Solicitar cancelación ..> Registrar motivo : <<include>>`.

### 6.6 Aprobación o rechazo de pagos

El administrador consulta pagos mediante `AdminController::payments()`. Las acciones `confirm` y `reject` de `frontend/admin/pagos.php` delegan en `PaymentController::review()`:

- bloquea la reserva y el pago;
- exige que el pago esté `pending`;
- al aprobar, vuelve a comprobar que la reserva sea elegible;
- al aprobar, marca pago/reserva como `paid`;
- al rechazar, marca el pago `rejected` y la reserva `unpaid`;
- audita y notifica al conductor.

### 6.7 Aprobación o rechazo de cancelaciones

Ambas decisiones exigen solicitud `pending`. Al aprobar no se permite que el vehículo esté dentro; se rechazan pagos todavía pendientes, se cancela la reserva cuando corresponde y se libera la plaza. Al rechazar, la reserva permanece y la nota administrativa es obligatoria con cinco caracteres como mínimo. Ambas decisiones se auditan y notifican.

### 6.8 Validaciones de ingreso y salida

Antes del ingreso, `entryBlockReason()` exige:

- reserva `confirmed`;
- cancelación no pendiente;
- fecha actual de `America/Lima` dentro del periodo contratado, incluyendo extremos;
- pago aprobado (`paid`).

El ingreso cambia la reserva a `active`, registra `check_in_at` y pone la plaza `occupied`, todo dentro de una transacción.

Antes de la salida, `checkout()` exige que la reserva exista y esté `active`. Al salir registra `check_out_at`; si el periodo venció, marca `expired` y libera la plaza, y si sigue vigente vuelve a `confirmed` y conserva la plaza `reserved`. No se exige una nueva validación de pago en la salida porque ya fue exigida para el ingreso.

### 6.9 Operaciones del conductor realizadas por el administrador

El administrador puede seleccionar un conductor activo y operar su panel, vehículos, reservas y pagos mediante `managed_driver_id`. `DriverContext::managed()` conserva separado al actor administrativo del propietario de negocio y `DriverContext::path()` propaga el contexto únicamente por rutas de conductor. En ese contexto puede:

- consultar el panel del conductor;
- registrar o eliminar sus vehículos respetando las mismas reglas;
- crear reservas para ese conductor;
- renovar y solicitar cancelaciones;
- presentar un pago con comprobante;
- consultar reservas, historial y pagos.

Esto no permite al administrador suplantar una sesión de conductor ni cambia el rol persistido. Cada selección se valida contra usuario existente, rol `driver` y estado `active`.

### 6.10 Funcionalidades que requieren sesión activa

Todas las funciones internas requieren sesión activa salvo registro, inicio de sesión, solicitud/restablecimiento de contraseña y contenido público. `require_auth()` controla configuración y notificaciones; `require_driver()` o `DriverContext` controla acciones del conductor; `require_admin()` controla usuarios, reservas administrativas, pagos, finanzas, auditoría, cámaras y grabaciones. Los cambios POST además verifican CSRF en el punto de entrada o mediante `run_post_action()`.

### 6.11 Funcionalidades parciales o dependientes del entorno

| Funcionalidad | Estado comprobado | Consecuencia para el diagrama |
|---|---|---|
| Gestión manual de plazas | Solo consulta; no existe formulario/controlador para crear, editar, eliminar o poner una plaza en mantenimiento | Rotular como **Consultar plazas y ocupación**, no como CRUD completo de plazas |
| Recuperación de contraseña | Código y migración existen, pero su operación depende de tabla `password_resets` y del correo; en la base local revisada previamente la migración figuraba aplicada y la tabla no estaba presente | Puede mostrarse con estereotipo o nota `parcial/dependiente de configuración`, sin afirmarla plenamente operativa |
| Vídeo DVR/WebRTC | Código del puente y UI presentes; requiere configuración privada, servicio go2rtc/DVR y red | Mostrar «Gestionar cámaras y vídeo» con nota de dependencia externa |
| Historial del DVR | La propia interfaz declara que aún no está integrado | No incluirlo como funcionalidad implementada |
| Grabación desde cámara del equipo | Implementada para archivos generados desde el navegador, con biblioteca, reproducción y descarga | Sí puede incluirse como «Gestionar grabaciones locales» |
| Entrega de correo real | Depende de SMTP/configuración de producción | No representarla como actor o caso autónomo confirmado |
| Pago Yape automático | No existe integración API; revisión manual | Usar «Presentar pago Yape» y «Revisar comprobante», no «Procesar pago automático» |

## 7. Diagrama UML unificado en PlantUML

El diagrama prioriza objetivos principales. Se omiten validaciones técnicas como CSRF, propiedad, MIME, transacciones y bloqueos salvo aquellas que constituyen un subcomportamiento de negocio relevante. Las notas aclaran dependencias sin convertirlas en casos de uso inexistentes.

```plantuml
@startuml
title DEVIOZ PARKING — Diagrama unificado de casos de uso

left to right direction
skinparam shadowing false
skinparam packageStyle rectangle
skinparam actorStyle awesome
skinparam usecase {
  BackgroundColor #EFF6FF
  BorderColor #2563EB
  ArrowColor #334155
}
skinparam rectangle {
  BorderColor #2563EB
}

actor "Usuario autenticado" as Usuario <<abstract>>
actor Conductor as Conductor
actor Administrador as Admin

Conductor --|> Usuario
Admin --|> Usuario

rectangle "DEVIOZ PARKING" {
  package "Acceso y cuenta" {
    usecase "Registrarse como\nconductor" as UC_Registro
    usecase "Iniciar sesión" as UC_Login
    usecase "Recuperar\ncontraseña" as UC_Recuperar
    usecase "Gestionar perfil y\npreferencias" as UC_Config
    usecase "Gestionar\nnotificaciones" as UC_Notif
  }

  package "Operación del conductor" {
    usecase "Gestionar vehículos" as UC_Vehiculos
    usecase "Consultar disponibilidad\nde plazas" as UC_ConsultarDisp
    usecase "Crear reserva\nmensual" as UC_Reserva
    usecase "Seleccionar vehículo\npropio" as UC_SelVehiculo
    usecase "Validar disponibilidad\nde plaza" as UC_ValidarDisp
    usecase "Presentar pago\nYape" as UC_Pago
    usecase "Adjuntar\ncomprobante" as UC_Comprobante
    usecase "Renovar\nmensualidad" as UC_Renovar
    usecase "Solicitar\ncancelación" as UC_SolicitarCancel
    usecase "Registrar motivo" as UC_Motivo
    usecase "Consultar historial de\nreservas y pagos" as UC_Historial
  }

  package "Administración" {
    usecase "Gestionar usuarios" as UC_Usuarios
    usecase "Consultar plazas\ny ocupación" as UC_Plazas
    usecase "Gestionar reservas" as UC_GestionReservas
    usecase "Registrar ingreso\nvehicular" as UC_Ingreso
    usecase "Validar condiciones\nde ingreso" as UC_ValidarIngreso
    usecase "Registrar salida\nvehicular" as UC_Salida
    usecase "Revisar comprobante\nde pago" as UC_RevisarPago
    usecase "Aprobar pago" as UC_AprobarPago
    usecase "Rechazar pago" as UC_RechazarPago
    usecase "Revisar solicitud\nde cancelación" as UC_RevisarCancel
    usecase "Aprobar cancelación" as UC_AprobarCancel
    usecase "Rechazar cancelación" as UC_RechazarCancel
    usecase "Operar cuenta de conductor\nde forma asistida" as UC_Asistida
    usecase "Seleccionar conductor\nactivo" as UC_SelConductor
    usecase "Gestionar finanzas" as UC_Finanzas
    usecase "Consultar auditoría" as UC_Auditoria
    usecase "Gestionar cámaras\ny vídeo" as UC_Camaras
    usecase "Gestionar grabaciones\nlocales" as UC_Grabaciones
  }
}

' Conductor a la izquierda
Conductor -right- UC_Registro
Conductor -right- UC_Vehiculos
Conductor -right- UC_ConsultarDisp
Conductor -right- UC_Reserva
Conductor -right- UC_Pago
Conductor -right- UC_Renovar
Conductor -right- UC_SolicitarCancel
Conductor -right- UC_Historial

' Funciones heredadas por ambos roles
Usuario --> UC_Login
Usuario --> UC_Config
Usuario --> UC_Notif

' Administrador a la derecha
Admin -left- UC_Usuarios
Admin -left- UC_Plazas
Admin -left- UC_GestionReservas
Admin -left- UC_Ingreso
Admin -left- UC_Salida
Admin -left- UC_RevisarPago
Admin -left- UC_RevisarCancel
Admin -left- UC_Asistida
Admin -left- UC_Finanzas
Admin -left- UC_Auditoria
Admin -left- UC_Camaras
Admin -left- UC_Grabaciones

' Inclusiones obligatorias
UC_Reserva ..> UC_SelVehiculo : <<include>>
UC_Reserva ..> UC_ValidarDisp : <<include>>
UC_Pago ..> UC_Comprobante : <<include>>
UC_SolicitarCancel ..> UC_Motivo : <<include>>
UC_Ingreso ..> UC_ValidarIngreso : <<include>>
UC_Asistida ..> UC_SelConductor : <<include>>

' Extensiones condicionales: flecha desde la extensión hacia la base
UC_Recuperar ..> UC_Login : <<extend>>\n[contraseña olvidada]
UC_AprobarPago ..> UC_RevisarPago : <<extend>>\n[comprobante pendiente y válido]
UC_RechazarPago ..> UC_RevisarPago : <<extend>>\n[decisión de rechazo]
UC_AprobarCancel ..> UC_RevisarCancel : <<extend>>\n[vehículo fuera]
UC_RechazarCancel ..> UC_RevisarCancel : <<extend>>\n[nota de rechazo válida]

note bottom of UC_Asistida
  Permite ejecutar operaciones del conductor
  seleccionado sin cambiar el rol del administrador.
end note

note bottom of UC_Camaras
  Vídeo DVR/WebRTC depende del puente,
  DVR y configuración de red.
end note

note bottom of UC_Grabaciones
  Biblioteca implementada para grabaciones
  generadas desde la cámara del equipo.
  Historial propio del DVR no integrado.
end note

note bottom of UC_Recuperar
  Código implementado; operación dependiente
  de esquema y correo configurados.
end note

@enduml
```

## 8. Justificación de claridad y alcance del diagrama

- Las funciones compartidas se asocian una sola vez al actor abstracto `Usuario autenticado` y se heredan mediante generalización.
- Registro permanece asociado a Conductor porque el único autorregistro crea ese rol, aunque temporalmente la persona aún sea visitante.
- No se conecta «Iniciar sesión» mediante `include` con las demás funciones; la sesión es una precondición.
- La gestión de plazas se denomina «Consultar plazas y ocupación» para no atribuir un CRUD inexistente.
- Renovación, cancelación y pago se mantienen como objetivos independientes, aunque dependan del estado de una reserva.
- Las decisiones administrativas se expresan como extensiones de la revisión, con flechas orientadas desde aprobar/rechazar hacia el caso base.
- La gestión asistida no convierte Administrador en una especialización de Conductor.
- Las dependencias externas o parciales se documentan mediante notas, no como funcionalidades terminadas.

## 9. Evidencia fuente principal revisada

- `backend/auth/session.php`
- `backend/auth/permissions.php`
- `backend/auth/DriverContext.php`
- `backend/auth/login.php`
- `backend/auth/register.php`
- `backend/controllers/AuthController.php`
- `backend/controllers/VehicleController.php`
- `backend/controllers/ReservationController.php`
- `backend/controllers/PaymentController.php`
- `backend/controllers/AdminController.php`
- `backend/controllers/FinanceController.php`
- `backend/controllers/SettingsController.php`
- `backend/controllers/NotificationController.php`
- `backend/controllers/CameraController.php`
- `backend/services/CameraBridgeService.php`
- `backend/services/CameraRecordingService.php`
- `backend/services/PasswordRecoveryService.php`
- `backend/models/Vehicle.php`
- `backend/models/Reservation.php`
- `backend/models/Payment.php`
- `backend/models/Space.php`
- `frontend/conductor/vehiculos.php`
- `frontend/conductor/reservar.php`
- `frontend/conductor/reservas.php`
- `frontend/conductor/pagos.php`
- `frontend/admin/usuarios.php`
- `frontend/admin/espacios.php`
- `frontend/admin/reservas.php`
- `frontend/admin/pagos.php`
- `frontend/admin/finanzas.php`
- `frontend/admin/auditoria.php`
- `frontend/admin/camaras.php`
- `frontend/admin/grabaciones.php`
- `frontend/configuracion.php`
- `frontend/notificaciones.php`
- `database/sql/schema.sql` y migraciones relacionadas

## Conclusión

El sistema posee dos roles persistidos principales, Conductor y Administrador, con capacidades compartidas que justifican un actor UML abstracto `Usuario autenticado`. No existe herencia funcional directa entre Administrador y Conductor: la capacidad administrativa de operar para un conductor se implementa mediante un contexto asistido explícito. Las relaciones `include` válidas se concentran en subcomportamientos obligatorios de reserva, pago, cancelación, ingreso y gestión asistida; las relaciones `extend` corresponden a recuperación condicional y decisiones alternativas de revisión. El diagrama propuesto evita convertir precondiciones, validaciones técnicas o simples opciones de menú en relaciones UML incorrectas y diferencia las funciones completas de las dependientes del entorno.
