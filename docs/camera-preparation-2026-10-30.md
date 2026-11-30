# Preparación de cámaras, acceso remoto y PWA

El desarrollo se realiza desde la casa del usuario. El DVR pertenece a la red del
cliente: su inaccesibilidad desde esta red no demuestra un fallo. No se modificó
la IP del DVR ni se guardaron credenciales de prueba como configuración operativa.
El acceso al módulo permanece reservado a administradores.

## Herramientas portátiles

| Herramienta | Versión | Uso |
| --- | --- | --- |
| go2rtc | 1.9.14 | RTSP a WebRTC; preparado anteriormente |
| Cloudflared | 2026.10.6 | Túnel para página HTTPS y señalización |
| FFmpeg / FFprobe | 9.0.2 essentials | Preparación de futuras exportaciones y diagnóstico de archivos |
| Node.js | 22.23.3 | Pruebas de navegador; ya disponible |

Cloudflared se obtiene del repositorio oficial de Cloudflare. El paquete Windows
de FFmpeg procede de Gyan, distribuidor enlazado por la página de FFmpeg. Se fijaron
versiones y SHA-256 publicados antes de ejecutar los binarios. Permanecen en
`tools/runtime/`, fuera de Git y del acceso HTTP. No se añadió un framework, no se
modificó PATH y no se registraron servicios globales ni se publicó un túnel.

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tools/install-camera-tools.ps1
```

La instalación no implementa por sí sola recorte, exportación ni grabación continua
del DVR. Esas funciones siguen siendo otra fase del módulo.

## PWA administrativa

- `frontend/admin/manifest.webmanifest`: nombre, alcance administrativo, iconos y
  entrada por la vista de cámaras, con URLs relativas al montaje de la aplicación.
- `frontend/admin/sw.js`: guarda únicamente el aviso estático `offline.html`.
  Las páginas autenticadas, respuestas API, SDP, grabaciones y vídeo no se guardan
  en Cache Storage. Los HTTP 401/403/500 del servidor no se sustituyen por contenido
  guardado cuando hay conexión.
- `frontend/assets/js/camera-pwa.js`: registro desde contexto seguro, botón cuando
  el navegador ofrece instalar y guía de Compartir en dispositivos Apple.
- Iconos de 180, 192 y 512 px derivados del logo existente; regeneración con
  `tools/build-camera-icons.ps1`.

La instalación se ofrece en la página de cámaras a administradores. El manifiesto
y el aviso sin conexión no contienen datos privados. Instalar la PWA no concede
permisos y no hace que las cámaras funcionen sin conexión.

En localhost se puede verificar el Service Worker sin certificado. Para teléfonos
físicos se necesita HTTPS; `http://IP-LAN/...` no es la excepción localhost del
teléfono. La emulación móvil no acredita instalación en Android/iOS reales.

## HTTPS y proxy de confianza

`RequestSecurity` conserva HTTPS directo. Sólo interpreta `X-Forwarded-Proto`
cuando el origen está expresamente listado en `TRUSTED_PROXY_IPS`. También acepta
`CF-Connecting-IP` únicamente desde ese proxy y con una dirección IP válida;
no interpreta cadenas arbitrarias de `X-Forwarded-For`.

La lista predeterminada está vacía: no se cambia la confianza de la instalación
local. Para un Cloudflared que conecta al origen `127.0.0.1:80`, preparar en el
entorno del servidor:

```text
TRUSTED_PROXY_IPS=127.0.0.1
APP_BASE_URL=/devioz-parking-php
```

Aplicar sólo al habilitar el proxy validado. Los encabezados reenviados desde otros
equipos siguen sin ser confiables. Antes de producción comprobar HTTPS, cookies
Secure, redirecciones, IP de cliente y acceso a archivos privados detrás del túnel.
No limitarse a desactivar la exigencia de HTTPS. En producción las variables
deben estar en el entorno real: este proyecto no carga `.env` automáticamente y
no utiliza `backend/config/local.php` cuando `APP_ENV=production`.

## Túnel preparado, pendiente de cuenta y dominio

El usuario todavía no tiene cuenta ni dominio. Cloudflared está instalado, pero
no se inició un túnel temporal ni permanente. Para la activación posterior:

1. Crear la cuenta, elegir una dirección estable y crear el túnel en la cuenta.
2. Guardar sus credenciales en el equipo que permanecerá conectado al DVR.
3. Generar la configuración privada sin mostrar tokens:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tools/configure-camera-tunnel.ps1 -Hostname parking.tu-dominio.example -TunnelId UUID_REAL -CredentialsFile C:\RUTA_PRIVADA\UUID_REAL.json
```

El script valida hostname y correspondencia del archivo con el túnel. Genera
`backend/storage/cloudflared/config.json`, con origen de Apache en loopback y
regla final 404. No inicia ni publica el sistema. Validar después con:

```powershell
& tools/runtime/cloudflared-2026.10.6/cloudflared.exe --config backend/storage/cloudflared/config.json tunnel ingress validate
```

Preparar y revisar el dominio, permisos, HTTPS y destino antes de ejecutar
`tunnel run`. No publicar la API go2rtc de 1984 ni las credenciales del DVR.
La activación pública requiere aprobación sobre esa configuración concreta.

## Vídeo remoto: configuración preparada y límites

El túnel HTTP transporta la aplicación y la señalización. El vídeo WebRTC necesita
una ruta multimedia directa o un relay TURN. La instalación de Cloudflared no
garantiza imagen desde 4G/5G.

El endpoint administrativo `camera-stream.php?action=connectivity` entrega
configuración ICE para cada conexión. Sin archivo privado mantiene LAN con lista
ICE vacía. Rechaza sesiones anónimas y conductores. Limita consultas y responde
con `Cache-Control: no-store`.

`CameraIceService` soporta configuración de coturn REST con credenciales firmadas
HMAC-SHA1, asociadas al administrador y con caducidad predeterminada de 600 s.
El secreto maestro permanece en servidor. El visor reutiliza la configuración
como máximo 60 s y solicita una nueva antes de negociar otra conexión.

Plantilla: `deploy/cameras/ice.example.json`. Una vez elegido el proveedor:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tools/configure-camera-relay.ps1 -TurnUrl 'turns:relay.tu-dominio.example:5349?transport=tcp'
```

El secreto se solicita en entrada oculta y se guarda en
`backend/storage/go2rtc/ice.private.json`. `CAMERA_ICE_CONFIG` permite una ubicación
privada alternativa. No se entrega al navegador una credencial TURN permanente.

**Esto prepara el lado del navegador; no configura un servicio TURN real ni
resuelve automáticamente el lado de go2rtc.** El go2rtc 1.9.14 instalado toma sus
servidores ICE al arrancar. Antes de declarar acceso remoto listo, configurar
su ruta de salida con el proveedor y resolver la renovación de credenciales si
también usa TURN. No copiar credenciales temporales al YAML y dejarlas caducar.
Probar CGNAT, redes restrictivas y reconexiones desde un teléfono fuera del Wi-Fi.

## Operación y verificación

El supervisor de go2rtc anterior sigue disponible. La tarea/servicio de arranque
automático debe instalarse en el equipo definitivo del cliente después de guardar
y verificar su configuración, no automáticamente en la laptop de desarrollo.
Reservar la IP en esa red y validar los puertos mínimos. La IP actual de casa no
debe sustituir la configuración de la red del DVR.

Pruebas específicas, siempre con base temporal y sin utilizar el DVR real:

```powershell
& C:\xampp\php\php.exe tests/camera_remote_preparation.php
& tools/runtime/node-v22.23.3-win-x64/node.exe tools/test-camera-webrtc.cjs --pwa
& tools/runtime/node-v22.23.3-win-x64/node.exe tools/test-camera-webrtc.cjs
& tools/runtime/node-v22.23.3-win-x64/node.exe tools/test-camera-webrtc.cjs --regression
```

El usuario pidió mantener pendiente `tools/quality.php`. No se ejecuta ni se
afirma que sus controles pasaron. La publicación de los commits queda pendiente
del control requerido por AGENTS.md. Conservar cambios ajenos en `docs/informe/`.

Evidencia obtenida en esta preparación:

- 24 comprobaciones específicas de confianza del proxy, HTTPS, IP y credenciales
  ICE temporales; 20 comprobaciones adicionales del backend del puente.
- 8 casos de navegador PWA/ICE, 6 casos con vídeo RTSP/WebRTC sintético real y
  24 regresiones de webcam, biblioteca y grabaciones, en escritorio y tamaño móvil.
- FFmpeg generó un MP4 H.264 de 320×180 y duración 2 s; FFprobe verificó esos datos.
- El binario Cloudflared validó una configuración de ingress de ejemplo sin
  ejecutar el túnel ni autenticar una cuenta externa.
- Apache entrega el manifiesto como `application/manifest+json`, el worker con
  `Cache-Control: no-cache` e iconos PNG; bloquea binarios y rutas privadas con 403.

Pendientes de campo: DVR real, teléfonos Android/iOS físicos, acceso mediante
datos móviles, cuenta/dominio y ruta multimedia. Con TURN también hay que validar
la renovación de las asignaciones del navegador antes de que caduquen sus
credenciales; renovar la configuración sólo para la siguiente negociación no
acredita sesiones remotas continuas. No se declara acceso remoto listo por las
pruebas sintéticas.

Referencias: [go2rtc WebRTC](https://raw.githubusercontent.com/AlexxIT/go2rtc/v1.9.14/internal/webrtc/README.md),
[Cloudflared](https://github.com/cloudflare/cloudflared/releases/tag/2026.10.6),
[FFmpeg Windows](https://www.gyan.dev/ffmpeg/builds/),
[PWA](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Guides/Making_PWAs_installable).
