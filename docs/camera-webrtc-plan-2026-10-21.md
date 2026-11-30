# DVR Hikvision: vídeo en vivo y plan de pruebas de campo

## Decisión y alcance

Se elige **go2rtc v1.9.14** como puente portátil para Windows/XAMPP. Tanto
[go2rtc](https://github.com/AlexxIT/go2rtc) como
[webrtc-streamer](https://github.com/mpromonet/webrtc-streamer) permiten integrar
RTSP con WebRTC. go2rtc ofrece distribución de fuentes, API de señalización y un
ejecutable Windows sin introducir un framework PHP. La ruta normal retransmite
el vídeo compatible sin transcodificar; no se instala FFmpeg como dependencia
obligatoria ni se promete una latencia que todavía no se ha medido en el DVR.

El equipo declarado es Hikvision de cuatro canales analógicos. Falta registrar
el modelo exacto y firmware. Se comprobó desde este PC el acceso TCP a
`192.168.1.100:554` y `:80`; eso confirma conectividad, no autenticación ni imagen.
La dirección del PC durante la preparación es `192.168.1.113`.

```mermaid
flowchart LR
    D[DVR: RTSP H.264] --> G[go2rtc: una fuente compartida por calidad]
    G -->|Vídeo WebRTC: TCP/UDP 8555| B[Navegador de administrador]
    B -->|Sesión + CSRF + oferta SDP| P[PHP: permisos y canal permitido]
    P -->|API autenticada: 127.0.0.1:1984| G
```

Las credenciales RTSP permanecen en un archivo privado. El navegador recibe SDP
y vídeo; no recibe la URL RTSP, la contraseña del DVR ni la clave de la API.
El acceso a cámaras continúa reservado a administradores, incluidos los nuevos
administradores con permisos completos.

## Implementación

1. Instalador portátil con versión y SHA-256 fijados al artefacto oficial.
2. Configurador con contraseña oculta, usuario DVR de visualización, cuatro
   canales y dos calidades. La API sólo escucha en loopback y exige autenticación
   también a conexiones locales. El servidor RTSP de salida queda desactivado.
3. PHP valida sesión activa, rol, CSRF, tamaño y estructura SDP, calidad y canal.
   No admite direcciones de destino enviadas por el navegador. Los errores del
   puente se sustituyen por mensajes que no revelan credenciales.
4. Visor WebRTC de sólo vídeo: vista 2×2 con substream, vista individual con
   calidad ligera/principal, pausa local, captura, zoom y pantalla completa.
   El audio queda deshabilitado cuando no existe una pista de audio.
5. Reconexión limitada con esperas progresivas, detección de ausencia de
   fotogramas y liberación de conexiones al cambiar de vista. Las pestañas
   ocultas dejan de consumir vídeo y vuelven a conectar al mostrarse.
6. Diagnóstico con bitrate, fotogramas y RTT de red. **RTT no es la latencia entre
   la escena física y la imagen mostrada**. Medir esta última con un reloj visible
   en el encuadre y una grabación de la pantalla/reloj de referencia.
7. Supervisor local con sondeo de salud, reinicios limitados, espera progresiva
   y logs privados con rotación. Inicio/parada explícitos sin modificar servicios
   ajenos. No se instala todavía una tarea de arranque de Windows.

El botón «Conectar canales al DVR» actualiza las conexiones de los canales del
estacionamiento elegido; conserva nombres, estados y ajustes de imagen. Se
ejecuta por POST con CSRF y transacción; no se modifica automáticamente la base
operativa al instalar archivos.

## Puesta en marcha local

Con Apache y MySQL activos, desde la raíz del proyecto:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tools/install-go2rtc.ps1
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tools/configure-dvr-secret.ps1
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tools/start-camera-bridge.ps1
```

El configurador pide usuario y contraseña del DVR en esta terminal; la contraseña
se escribe o pega **durante la entrada oculta**, nunca como un comando aparte.
No compartirla en conversaciones ni capturas. Si cambia la IP del PC, usar
`-LanAddress IP_DEL_PC` al configurar y reiniciar el puente. Reservar las IP del
PC y DVR en el router para evitar cambios por DHCP.

En Administrador → Cámaras, comprobar servicio y preparar los cuatro canales.
Probar primero un canal y después la vista 2×2. «Puente disponible» sólo indica
que go2rtc responde; la imagen y los fotogramas recibidos confirman cada canal.

Para parar:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tools/stop-camera-bridge.ps1
```

La parada puede tardar unos segundos. Para cambiar credenciales/configuración:
parar, volver a configurar e iniciar. El supervisor no recarga archivos en vivo.
Archivos privados en `backend/storage/go2rtc/`; binario en
`tools/runtime/go2rtc-v1.9.14/`. Ambos directorios están fuera de Git y bloqueados
por las reglas de Apache. Evitar copiar o publicar los logs, que pueden contener
diagnóstico de origen emitido por el programa externo.

## Calidad y teléfono

En el DVR configurar inicialmente **H.264** para substream y stream principal;
H.265/H.264+ requieren validar compatibilidad con los navegadores utilizados.
Como punto de partida, probar substream de 10–15 fps y 256–768 kb/s, ajustando
según legibilidad y carga real. Son valores iniciales de ensayo, no resultados
medidos. No activar transcodificación de cuatro canales sin medir CPU.

En el teléfono conectado al mismo Wi-Fi abrir:

`http://192.168.1.113/devioz-parking-php/`

«localhost» en el teléfono apunta al propio teléfono. El móvil abre un canal por
defecto; la vista 2×2 se solicita explícitamente. Probar Android/Chrome e
iPhone/Safari físicos: una emulación de tamaño de pantalla no acredita esos
dispositivos ni sus decodificadores.

Windows debe permitir hacia este PC HTTP de Apache y TCP/UDP 8555 desde la red
local de confianza. La API 1984 permanece en loopback. No abrir puertos del
router ni publicar el DVR en Internet. El sistema no crea reglas amplias de
firewall automáticamente. Para despliegue final se necesita HTTPS, reserva de IP,
arranque supervisado y, si se requiere acceso externo, diseñar VPN o TURN con
autenticación y pruebas de red. Recibir vídeo del DVR no solicita la webcam del
teléfono; capturar su cámara sí requiere las condiciones de seguridad del navegador.

## Verificación y aceptación pendiente

Pruebas aisladas del backend:

```powershell
& C:\xampp\php\php.exe tests/camera_bridge.php
```

Prueba de medio real con fuente sintética H.264, servidor RTSP, go2rtc, PHP y
Chromium; crea una base temporal y preserva el fixture previo:

```powershell
& tools/runtime/node-v22.23.3-win-x64/node.exe tools/test-camera-webrtc.cjs
& tools/runtime/node-v22.23.3-win-x64/node.exe tools/test-camera-webrtc.cjs --regression
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/camera_supervisor.ps1
```

Esta prueba no sustituye la conexión con el DVR. El control general requerido es
`C:\xampp\php\php.exe tools/quality.php`; si el entorno rechaza su ejecución debe
informarse pendiente, sin afirmar que la entrega completó todos los controles.

Evidencia obtenida durante la implementación:

- 20 comprobaciones PHP en una base generada: validación, permisos, configuración
  idempotente de canales y ocultación de errores que contienen credenciales.
- 6 casos de navegador con vídeo H.264 sintético publicado en go2rtc y leído
  mediante RTSP antes de volver por WebRTC a PHP/Chromium: cuatro canales, calidad,
  pausa, recuperación, liberación de pistas y permisos, en dos tamaños de pantalla.
- 4 comprobaciones del supervisor en una instalación temporal: inicio saludable,
  recuperación tras matar únicamente su hijo de prueba, parada y cierre del hijo.
- 24 casos de regresión en escritorio y tamaño móvil: webcam, permisos,
  grabaciones, calendario, navegación, accesibilidad y configuración de cámaras.
- Revisión visual de capturas de escritorio y tamaño móvil, sin desbordamiento.
- Archivo privado inaccesible por HTTP: Apache respondió 403.

Durante la sesión se rechazó el permiso para ejecutar `tools/quality.php`.
Su ejecución y la publicación del commit quedan pendientes de autorización de
ese control. La configuración privada del DVR no estaba disponible al preparar
estas pruebas; no se acredita todavía imagen de las cámaras físicas.

| Ensayo de campo | Criterio de aceptación |
| --- | --- |
| Credenciales reales y cuatro canales | Imagen sostenida, canal físico correcto y ninguna contraseña en navegador |
| Ligera/principal | Cambio funcional y detalle suficiente para identificar el hecho esperado |
| Duración mínima 60 minutos | Sin congelamientos; registrar CPU, memoria, bitrate y evolución de latencia |
| Desconectar DVR/red y restaurar | Mensaje comprensible y recuperación automática dentro del presupuesto de reintentos |
| Cerrar sesión/desactivar usuario | Nuevas solicitudes rechazadas; visor cooperativo cierra al siguiente sondeo, cada 20 s |
| Reiniciar puente | Supervisor recupera sólo su proceso, sin afectar Apache/MySQL |
| Teléfonos físicos | Inicio, cambio de canal, giro, pausa y retorno desde segundo plano |
| Varios administradores | Medir consumo agregado y confirmar límites de sesiones del DVR |

La señalización autenticada no convierte cada paquete multimedia en una petición
PHP. La revocación de una conexión ya abierta depende del sondeo del cliente;
una revocación inmediata forzada desde servidor requeriría administrar sesiones
de medios adicionales. No se promete esa propiedad en esta fase.

## Siguientes fases del módulo

**La visualización WebRTC no importa el histórico del disco del DVR.** La
biblioteca existente contiene grabaciones manuales de webcam. Para ofrecer días,
horas, recorte MP4 y compartir de las cámaras físicas, hay que elegir y probar:

- Consulta/exportación del histórico del Hikvision mediante capacidades ISAPI
  del modelo/firmware, con validación de permisos y disco; o
- Grabador del servidor con segmentos, cuota y retención, índice temporal,
  recuperación tras corte y pruebas de disco lleno.

Después: exportación a MP4 compatible, trabajos de recorte en segundo plano,
descarga autenticada y compartir mediante archivo/enlace temporal. No presentar
los vídeos sintéticos ni la webcam como evidencia de estas funciones del DVR.
Finalizar con HTTPS, inicio tras reinicio de Windows, firewall mínimo aprobado,
respaldo de configuración y prueba de recuperación. Estas etapas necesitan
evidencia antes de declarar el módulo listo para entregar al cliente.
