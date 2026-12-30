# Mochi Educational · primera unidad

Esta ampliación usa la rama original de Mochi del repositorio VNV Events. No forma parte del asistente comercial de VNV ni del servidor antiguo de Roku. El gestor usa el inicio de sesión, la selección de propietario, la conexión de repositorio y el kernel de VNV. Solo SITE_KEY=mochi activa el enrutamiento familiar.

En mochi.vnvevents.com, la raíz `/` sirve la portada pública de Mochi Educativo y `/learn/` conserva el acceso anterior. Las rutas familiares se sirven bajo `/learn/`, con cookies limitadas a ese prefijo. La entrada de adultos es `/learn/login` (correo y contraseña) y el registro es `/learn/signup`. El acceso privado de Mochi AI en `/login` no pertenece a este sistema.

Los adultos de nivel 1 o 2 gestionan únicamente sus propios perfiles infantiles de nivel 5 en `/learn/panel/mochi`. El adulto abre el perfil desde el panel, sin correo ni contraseña del menor. Para volver al panel debe iniciar sesión de nuevo.

## Recorrido

- /mochi-play?solo=1: juego en la misma pantalla. Sin entrega de un perfil por un adulto, solo hay demostración temporal (sin nombre ni eventos en la base). No se requiere televisor ni emparejamiento.
- /login → /panel/mochi: el adulto crea o edita perfiles y ajusta idioma, duración, intensidad, sonido y dificultad. M1 ofrece dos opciones, M2 tres y M3 cuatro. Son niveles configurables, no etiquetas fijas por niño.
- Play on this device: entrega explícita de una sesión infantil. Se renueva el identificador de sesión y se elimina el acceso parental de ese navegador. Volver al panel exige autenticarse otra vez. Un segundo navegador adulto puede pausar, reanudar o terminar la sesión.
- /mochi-play y /mochi-play?remote=1: recorrido original opcional. Siguen disponibles los cuatro juegos y la lógica previa de emparejamiento. No se necesita Roku.
- Manager y Player mantienen las variantes de Expo del repositorio móvil. Manager recibe /panel/mochi con el mecanismo Panel/Tokenapi. Player solo muestra la prueba sin registro. No se comparte una cuenta de adulto entre aplicaciones.

## La merienda

MochiLesson contiene 15 conceptos bilingües y siete escenas: alimentos, colores, acciones, peticiones, tamaños, repaso y aplicación en un picnic. Cada historia tiene una introducción ilustrada y tres preguntas. La hoja imprimible usa los mismos conceptos. La voz es opcional: clips locales anteriores y voz inglesa instalada si el dispositivo la ofrece. No se graba ni se evalúa la voz del niño. No hay servicios de IA externos en la sesión.

La progresión avanza al completar una historia, no por el calendario. Una pista o un segundo intento se distingue de un acierto independiente. Repetir la instrucción se registra por separado. Explorar y pulsar repetidamente no suma aciertos académicos. Un toque no prueba intención, diagnóstico ni dominio de la palabra. El informe muestra hechos y sugerencias para practicar, no calificaciones clínicas.

Se conservan las tablas originales de la fase 0. Una sesión directa tiene code_expires_at=0 y no se puede emparejar. El progreso del cuento durante la sesión reside en el servidor. El historial utiliza mochi_play_events y el registro de finalización permite retomar la próxima historia. La demo no escribe en las tablas de perfiles, eventos ni sesiones.

## Pruebas locales

Desde el repositorio web, con PHP 8.2, PDO SQLite, Node y Playwright con Chromium:

- php tests/mochi_pairing_test.php
- php tests/mochi_solo_test.php
- node tests/mochi_solo_browser_test.js

El navegador usa localhost:8100, una base SQLite temporal y una contraseña aleatoria. Si el checkout no tiene vendor, se puede indicar VNV_TEST_VENDOR_DIR con la ruta de las dependencias de VNV. Nunca se lee la base de producción. Las capturas de prueba quedan bajo artifacts/mochi/ y no se versionan. El ensayo verifica login, token móvil, entrega del dispositivo, dos sesiones simultáneas, impresión y aislamiento de informes. El test de emparejamiento original sigue usando localhost:8099.

## Pendientes y límites de publicación

Validar el dominio HTTPS, la base separada, SITE_BUSINESS_USER_ID explícito, un administrador activo y los secretos propios del sitio. La migración de la fase 0 solo corresponde a la base de Mochi. No importar registros ni credenciales de producción de VNV. Las versiones físicas de iOS y Android deben verificar WebView, persistencia de cookies y reautenticación familiar. No exponer perfiles infantiles ni enviar datos individuales a proveedores externos.

Para las siguientes etapas: biblioteca de unidades editable, elección de ritmo y metas semanales, repaso espaciado y evaluación por habilidad, nuevas actividades imprimibles, contenido audiovisual original con los personajes autorizados y más unidades educativas. No se incluye publicación en YouTube, análisis de voz, conexión a Roku, ni builds de tiendas. La historia ilustrada no es un video producido.
