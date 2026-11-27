# Manual de usuario de DEVIOZ PARKING

## 1. Presentación

DEVIOZ PARKING es un sistema web para gestionar la operación de un estacionamiento. Permite registrar vehículos, reservar plazas, enviar comprobantes de pago, controlar ingresos y salidas, administrar usuarios, consultar las finanzas y supervisar cámaras y grabaciones. El contenido y las acciones disponibles dependen del rol de la cuenta: **conductor** o **administrador**.

## 2. Acceso al sistema

En el entorno local, abra un navegador e ingrese a:

`http://localhost/devioz-parking-php/`

Para que la aplicación funcione, Apache y MySQL deben estar iniciados en XAMPP. La portada ofrece las opciones **Iniciar sesión** y **Crear cuenta**. Si ya existe una sesión activa, mostrará el nombre del usuario, **Ir a mi panel** y **Cerrar sesión**.

### 2.1. Crear una cuenta de conductor

1. Pulse **Crear cuenta** en la portada.
2. Ingrese el nombre, correo electrónico, número de celular y contraseña solicitados.
3. Revise los términos indicados por el formulario.
4. Confirme el registro.
5. Inicie sesión con el correo y la contraseña registrados.

El registro público crea cuentas de conductor. Las cuentas administrativas solamente pueden ser creadas por otro administrador desde el módulo **Usuarios**.

### 2.2. Iniciar sesión

1. Pulse **Iniciar sesión**.
2. Escriba el correo electrónico y la contraseña.
3. Pulse **Ingresar**.

El sistema abrirá el panel correspondiente al rol de la cuenta. Si la cuenta está inactiva, no podrá utilizar el sistema hasta que un administrador la active.

### 2.3. Recuperar la contraseña

1. Desde el acceso, seleccione **¿Olvidaste tu contraseña?**.
2. Ingrese el correo asociado a la cuenta.
3. Siga el enlace de recuperación recibido por correo.
4. Registre y confirme la nueva contraseña.

La entrega del correo depende de que el servicio SMTP esté configurado. Si no recibe el mensaje, revise la carpeta de correo no deseado y solicite ayuda al administrador.

### 2.4. Cerrar sesión

Utilice **Cerrar sesión** en el menú lateral o en la portada. Cerrar la pestaña o regresar a la portada no cierra automáticamente la sesión.

## 3. Navegación general

Después de iniciar sesión, la aplicación presenta un menú lateral y una barra superior.

- El **menú lateral** permite ingresar a los módulos autorizados.
- El botón de menú permite abrir o cerrar la navegación en teléfonos y pantallas pequeñas.
- La **campana** abre el centro de notificaciones.
- El botón de **tema** alterna entre la apariencia clara y oscura.
- **Configuración** permite editar el perfil, la contraseña y las preferencias.
- El nombre y el rol de la cuenta aparecen en la parte superior.

Los mensajes verdes informan que una acción se completó; los mensajes amarillos comunican estados pendientes o advertencias; los mensajes rojos indican que una acción no pudo realizarse y explican qué debe corregirse.

## 4. Configuración de la cuenta

El módulo **Configuración** está disponible para conductores y administradores.

### 4.1. Perfil

Permite actualizar el nombre, correo electrónico y número de celular. El celular es opcional; cuando se registra debe contener nueve dígitos, sin `+51`, espacios ni separadores.

### 4.2. Contraseña

Para cambiarla, ingrese la contraseña actual, la nueva contraseña y su confirmación. La nueva contraseña debe cumplir la longitud y las reglas mostradas por el formulario.

### 4.3. Apariencia y notificaciones

El selector de tema cambia la apariencia del sistema. Las preferencias de notificación permiten activar o desactivar los avisos disponibles para la cuenta.

### 4.4. Centro de notificaciones

La campana muestra avisos relacionados con operaciones del sistema. Las notificaciones pueden marcarse como leídas y el historial leído puede eliminarse. Borrar el historial de notificaciones no elimina reservas, pagos ni registros operativos.

## 5. Manual del conductor

El menú del conductor incluye **Dashboard**, **Reservar plaza**, **Mis reservas**, **Mis vehículos** y **Pagos Yape**.

### 5.1. Dashboard del conductor

Muestra un resumen de la cuenta, la reserva vigente, el vehículo asociado, los pagos recientes y la disponibilidad de plazas. Desde las acciones rápidas se puede registrar un vehículo, crear una reserva o consultar pagos y reservas.

### 5.2. Registrar un vehículo

1. Ingrese a **Mis vehículos**.
2. Seleccione el tipo de vehículo.
3. Elija o escriba la marca y el modelo.
4. Ingrese el color y la placa.
5. Pulse **Registrar vehículo**.

La placa admite letras y números, puede incluir un guion y tiene un máximo de siete caracteres. Si la marca o el modelo no aparece en el catálogo, active la opción de ingreso manual. Cada vehículo pertenece a la cuenta que lo registró.

Para eliminar un vehículo, utilice el botón con el icono de papelera y confirme la acción. Un vehículo relacionado con operaciones que deben conservarse puede no estar disponible para eliminación.

### 5.3. Reservar una plaza

Antes de reservar debe existir al menos un vehículo registrado.

1. Ingrese a **Reservar plaza**.
2. En el paso **Elige una plaza**, seleccione una plaza disponible y compatible con el vehículo.
3. En **Datos de la reserva**, seleccione el vehículo y la fecha de inicio.
4. Revise el plan mensual, las fechas y el importe.
5. Pulse **Confirmar reserva**.

La selección visual no garantiza la asignación hasta que el servidor confirme la operación. Si otra persona tomó la plaza antes de confirmar, el sistema solicitará elegir otra. Una mensualidad cubre el periodo mostrado por la aplicación y requiere un pago aprobado.

### 5.4. Consultar reservas

En **Mis reservas** existen dos vistas:

- **En curso:** muestra las mensualidades actuales y las acciones disponibles.
- **Historial y renovación:** conserva reservas finalizadas o canceladas y permite renovar cuando corresponda.

Cada registro muestra plaza, vehículo, vigencia, estado, estado del pago, monto y acciones permitidas.

### 5.5. Renovar una mensualidad

1. Abra **Historial y renovación**.
2. Localice la mensualidad finalizada.
3. Pulse **Renovar mensualidad**.
4. Revise la nueva reserva creada.
5. Realice el nuevo pago.

La renovación utiliza la misma plaza y el mismo vehículo solamente si continúan disponibles y válidos. Cada renovación genera una nueva mensualidad y necesita un nuevo pago aprobado.

### 5.6. Solicitar una cancelación

1. Abra **Mis reservas**.
2. Pulse **Solicitar cancelación** en una reserva habilitada.
3. Escriba un motivo claro.
4. Pulse **Enviar solicitud**.

La solicitud queda pendiente hasta que un administrador la apruebe o rechace. Enviar una solicitud no cancela inmediatamente la reserva ni reemplaza el proceso de salida del vehículo.

### 5.7. Pagar mediante Yape

El pago puede iniciarse desde **Mis reservas** o **Pagos Yape**.

1. Seleccione la reserva sin pagar.
2. Realice el pago al número o código QR mostrado por la aplicación.
3. Ingrese el número de operación de Yape.
4. Adjunte el comprobante solicitado.
5. Revise los datos y envíe el formulario.

El pago quedará **Pendiente** hasta que un administrador revise el comprobante. Adjuntar un archivo no significa que el pago esté aprobado. Si el pago es rechazado, revise la observación y vuelva a presentar la información cuando la pantalla lo permita.

### 5.8. Condiciones para el ingreso

El ingreso al estacionamiento requiere una reserva confirmada, un pago aprobado, una mensualidad vigente según la hora de Lima y ninguna cancelación pendiente. El administrador registra el ingreso y la salida desde el módulo de reservas.

## 6. Manual del administrador

El menú administrativo incluye **Dashboard**, **Reservas**, **Espacios**, **Vehículos**, **Pagos**, **Cámaras**, **Usuarios**, **Finanzas** y **Auditoría**.

### 6.1. Dashboard administrativo

Presenta indicadores de plazas totales, disponibles, reservadas y ocupadas, pagos pendientes y saldo financiero. También muestra tendencias de ingresos, egresos y reservas, alertas de atención, accesos al croquis, pagos, finanzas y cámaras, y la actividad reciente.

Los indicadores son resúmenes. Para ejecutar o revisar una operación, ingrese al módulo correspondiente.

### 6.2. Reservas

El módulo permite consultar mensualidades en curso y el historial, registrar ingresos y salidas, revisar cancelaciones y utilizar filtros.

#### Buscar y filtrar

Se puede buscar por conductor, correo, placa o número de reserva. Los filtros incluyen estado, pago, plaza, tipo de vehículo, vigencia, rango de fechas y cancelación. **Limpiar filtros** restablece la consulta.

#### Registrar un ingreso

1. Localice la reserva.
2. Compruebe que esté confirmada, pagada, vigente y sin cancelación pendiente.
3. Pulse **Ingreso**.
4. Confirme el resultado mostrado.

#### Registrar una salida

1. Localice la reserva activa del vehículo que se encuentra dentro.
2. Pulse **Salida**.
3. Verifique que la reserva y la plaza cambien al estado correspondiente.

#### Revisar una cancelación

1. Localice la solicitud pendiente.
2. Revise la reserva y el motivo indicado por el conductor.
3. Ingrese una nota si la pantalla la solicita.
4. Pulse **Aprobar** o **Rechazar**.

La aprobación o el rechazo afecta la operación real. Revise los datos antes de confirmar.

### 6.3. Espacios

Muestra el croquis de las 40 plazas y sus estados. La información se actualiza periódicamente.

- **Disponible:** puede utilizarse en una nueva reserva.
- **Reservada:** está asignada y pendiente de ingreso.
- **Ocupada:** el vehículo tiene un ingreso registrado.
- **Mantenimiento:** no debe asignarse mientras conserve ese estado.

Seleccione una plaza para consultar su detalle. La disponibilidad final siempre se valida al crear la reserva.

### 6.4. Vehículos

Presenta el listado general de vehículos registrados por los conductores. Permite consultar la placa, marca, modelo, tipo, color y propietario. La propiedad del vehículo se conserva en todas las operaciones.

### 6.5. Pagos

Muestra los comprobantes Yape y su estado.

1. Filtre o localice un pago pendiente.
2. Revise el conductor, la reserva, la plaza, el importe y el número de operación.
3. Abra el comprobante.
4. Compare la información del archivo con los datos registrados.
5. Pulse **Aprobar** o **Rechazar**.

La aprobación habilita las reglas que dependen de un pago válido. No apruebe un pago solamente porque existe un archivo; valide importe, operación, reserva y titular según el procedimiento del estacionamiento.

### 6.6. Usuarios

Permite buscar por nombre o correo y filtrar por rol y estado.

#### Activar o desactivar una cuenta

Utilice la acción correspondiente y confirme el cambio. Una cuenta inactiva no puede operar ni iniciar una nueva sesión. Revise que la desactivación no interrumpa una gestión necesaria.

#### Gestionar a un conductor

El botón **Gestionar conductor** permite abrir el panel del conductor seleccionado y realizar operaciones autorizadas en su nombre, como registrar vehículos, reservas y comprobantes. La franja **Gestionando a** identifica al conductor y al administrador responsable. Utilice **Volver a administración** para regresar.

Esta función no revela la contraseña del conductor ni cambia la identidad del administrador; las acciones quedan registradas con su autor real.

#### Crear un administrador

1. Ingrese a **Usuarios**.
2. Pulse **Nuevo administrador**.
3. Complete nombre, correo, contraseña y confirmación.
4. Envíe el formulario.

La nueva cuenta queda activa con rol administrativo. El correo debe ser único y la contraseña debe cumplir las reglas indicadas.

### 6.7. Finanzas

El módulo resume ingresos aprobados, egresos y saldo disponible. Permite filtrar movimientos por periodo y registrar o editar egresos.

Para registrar un egreso:

1. Pulse la opción de nuevo egreso.
2. Ingrese concepto, categoría, monto, fecha, hora, método y descripción.
3. Si selecciona **Otros**, complete el detalle solicitado.
4. Adjunte el comprobante cuando corresponda.
5. Revise y guarde.

Los importes deben ser mayores que cero y respetar la cantidad de decimales permitida. Al editar sin adjuntar un archivo nuevo, el comprobante anterior se conserva. El saldo se calcula con pagos aprobados menos egresos registrados.

### 6.8. Auditoría

Muestra el historial de acciones del sistema con fecha, usuario, acción y descripción. Puede buscar y filtrar por acción, módulo, fechas e identificadores avanzados. Abra el detalle para consultar la dirección IP y el registro relacionado cuando estén disponibles.

La auditoría es de consulta; no debe utilizarse para alterar operaciones ni atribuir registros antiguos a una persona distinta.

### 6.9. Cámaras en vivo

El módulo **Cámaras** permite seleccionar un estacionamiento, consultar canales configurados, utilizar una vista individual o una cuadrícula y administrar la configuración disponible.

La sección **Cámara de este equipo** permite probar la webcam del dispositivo:

1. Pulse **Conectar cámara**.
2. Autorice el permiso del navegador.
3. Utilice pausa, reanudación, captura o pantalla completa según disponibilidad.
4. Pulse **Desconectar** al terminar.

La webcam se solicita únicamente después de la acción del usuario y no utiliza micrófono. Si no aparece imagen, revise los permisos del navegador y de Windows, confirme que otra aplicación no esté usando la cámara y vuelva a intentar.

La visualización de canales físicos depende de la configuración del DVR, del servicio de retransmisión y de la conectividad disponible. Que el módulo abra no demuestra que un canal físico esté transmitiendo.

### 6.10. Grabaciones

La pestaña **Grabaciones** organiza los videos guardados por estacionamiento, mes, día y hora.

1. Seleccione el estacionamiento.
2. Abra **Grabaciones**.
3. Elija el mes y luego un día del calendario.
4. Seleccione **Todas las horas** o una hora específica.
5. Utilice **Reproducir** o **Descargar** en el video requerido.

Los contadores indican los videos relacionados con cada intervalo. Un video que cruza dos horas o días puede aparecer en más de un contador sin que exista un archivo duplicado. La biblioteca contiene grabaciones guardadas por el sistema; no representa necesariamente el historial completo del DVR ni una grabación continua de 24 horas.

## 7. Estados frecuentes

### Reservas

- **Confirmada:** reserva creada y pendiente de las siguientes etapas operativas.
- **Activa:** el ingreso del vehículo fue registrado.
- **Vencida o mensualidad finalizada:** terminó el periodo contratado.
- **Cancelada:** la reserva ya no continuará.

### Pagos

- **Sin pagar:** todavía no existe un pago válido para la reserva.
- **Pendiente:** el comprobante espera revisión administrativa.
- **Aprobado o pagado:** el administrador validó el pago.
- **Rechazado:** el comprobante o sus datos no fueron aceptados.

### Plazas

- **Disponible:** libre para reservar.
- **Reservada:** asignada a una reserva.
- **Ocupada:** contiene un vehículo con ingreso registrado.
- **Mantenimiento:** retirada temporalmente de la disponibilidad.

## 8. Recomendaciones de uso

- No comparta la contraseña ni deje una sesión abierta en un equipo público.
- Revise el usuario gestionado antes de registrar operaciones como administrador.
- No actualice repetidamente la página mientras se envía un formulario o archivo.
- Compruebe el mensaje final antes de repetir una reserva, pago o egreso.
- Mantenga los comprobantes originales de pagos y egresos según el procedimiento del negocio.
- Use **Cerrar sesión** al finalizar.
- En dispositivos móviles, abra el menú lateral para acceder a todos los módulos.

## 9. Solución de problemas

### La aplicación muestra “Error de conexión con la base de datos”

Compruebe que MySQL esté iniciado en XAMPP. Si continúa, informe al responsable técnico; no borre ni sustituya archivos de `C:\xampp\mysql\data`.

### La página no abre

Compruebe que Apache esté iniciado y que la dirección sea `http://localhost/devioz-parking-php/`.

### No puedo iniciar sesión

Revise el correo y la contraseña, confirme que la cuenta esté activa y utilice la recuperación de contraseña si es necesario.

### No puedo reservar

Confirme que existe un vehículo registrado y una plaza disponible compatible. Recargue la pantalla para obtener el estado actual.

### El pago continúa pendiente

La carga del comprobante requiere revisión administrativa. Consulte el estado en **Pagos Yape** y contacte al administrador si el tiempo de revisión excede el procedimiento acordado.

### No aparece la cámara

Revise los permisos del navegador y de Windows, confirme que la cámara no esté ocupada y utilice `localhost` para la prueba local. Los canales del DVR requieren configuración adicional del sistema de vigilancia.

### Una acción muestra un error

Lea el mensaje, corrija los campos indicados y vuelva a enviar una sola vez. Si persiste, conserve una captura del mensaje, la fecha, la hora y el módulo donde ocurrió para facilitar el soporte.

## 10. Soporte

Al solicitar ayuda indique el rol utilizado, el módulo, la acción realizada, el mensaje visible y la hora aproximada del problema. No envíe contraseñas, secretos de configuración ni copias completas de la base de datos por medios no autorizados.

---

**Documento:** Manual de usuario de DEVIOZ PARKING  
**Versión:** 1.0  
**Fecha:** 27 de noviembre de 2026  
**Zona horaria operativa:** America/Lima
