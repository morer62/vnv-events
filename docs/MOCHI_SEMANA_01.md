# Mochi · Semana 01: La merienda

Siete vídeos de 15 minutos, con 50 escenas por vídeo. La historia empieza en la mesa y termina en un picnic. El recorrido completo suma 105 minutos y 350 escenas.

El [vocabulario de la semana](../content/mochi/week-01.json) reúne 50 objetivos distintos: ocho el primer día y siete en cada uno de los seis siguientes. «Por favor» cuenta como una expresión. Las 15 claves de la unidad original de Mochi se conservan para que el cuento, el juego y el repaso compartan vocabulario.

## Cómo practicar

Cada escena dura unos 18 segundos de media. Cada palabra aparece varias veces: primero en una situación sencilla, después en una frase breve y más tarde combinada con una palabra conocida. El niño puede señalar, hacer un gesto o decir la frase. Deja una pausa antes de mostrar la respuesta; si necesita ayuda, da una pista y vuelve a ofrecerle el turno.

En el primer vídeo, la manzana y la banana se presentan juntas para que la primera combinación ya tenga sentido. A partir del segundo, el repaso recupera al menos una palabra de un día anterior. En los días 6 y 7, la cocina y el parque permiten practicar lo aprendido en otros contextos.

Las frases se dicen en español. La palabra en inglés es una referencia para el adulto en el panel, no se muestra en el vídeo. La repetición sirve para practicar, sin exigir que el niño memorice las 50 palabras en una semana.

## Día 1 · La merienda

**Objetivo:** Reconocer los alimentos y objetos de una merienda. Señalar primero y después nombrar lo que hay en la mesa.

**Palabras (8):** manzana, banana, agua, mesa, vaso, plato, pan, leche.

**Práctica:** Señala la fruta y di: «La manzana y la banana».

**Primera combinación:** Presenta la manzana y la banana juntas. Luego cambia de lugar el vaso y el plato y pregunta dónde está cada uno.

## Día 2 · Los colores de la mesa

**Objetivo:** Distinguir los colores de los objetos y nombrarlos en una frase.

**Palabras (7):** rojo, amarillo, azul, verde, color, sol, flor.

**Práctica:** Elige un vaso y di: «El vaso es azul».

**Repaso:** Vuelve al vaso y al plato. Cambia el color de uno y deja el otro igual. Pregunta: «¿Qué color ves?».

## Día 3 · Comer y beber

**Objetivo:** Elegir una acción y asociarla con un alimento o una bebida.

**Palabras (7):** comer, beber, quiero, lavar, cortar, abrir, cerrar.

**Práctica:** Haz el gesto y di: «Quiero beber agua».

**Repaso:** Retoma el pan y el agua. Invita a hacer el gesto de comer o beber. Solo un adulto corta los alimentos.

## Día 4 · Pedir con cariño

**Objetivo:** Practicar cómo pedir, aceptar o rechazar algo con amabilidad.

**Palabras (7):** yo, tú, por favor, gracias, hola, sí, no.

**Práctica:** Pide lo que te gusta: «Quiero pan, por favor».

**Repaso:** Alterna los turnos con agua o pan. Ofrece dos respuestas posibles: «Sí, quiero leche» y «No, gracias».

## Día 5 · Tamaños y cantidades

**Objetivo:** Comparar tamaños, contar hasta tres y pedir una cantidad diferente.

**Palabras (7):** grande, pequeño, más, uno, dos, tres, menos.

**Práctica:** Compara dos vasos y di: «Quiero el vaso grande».

**Repaso:** Usa dos vasos de distinto tamaño y vuelve a la petición del día 4. Practica «Quiero más agua, por favor».

## Día 6 · Repaso en la cocina

**Objetivo:** Preparar la mesa y elegir qué comer y con qué utensilio.

**Palabras (7):** cocina, cuchara, tenedor, servilleta, fruta, queso, yogur.

**Práctica:** Prepara la mesa y di: «La cuchara está en la mesa».

**Repaso:** Vuelve a nombrar el plato, el vaso y la fruta. Pide que elijan un utensilio y que indiquen dónde colocarlo.

## Día 7 · Un picnic en el parque

**Objetivo:** Usar palabras conocidas en otro lugar, al preparar una salida al parque.

**Palabras (7):** picnic, parque, cesta, manta, césped, árbol, jugar.

**Práctica:** Prepara la cesta y di: «Llevamos fruta al picnic».

**Repaso:** Invita a elegir qué llevar, a pedirlo con cortesía y a describir lo que se ve en el parque. Retoma «Quiero agua, por favor» y «El árbol es grande».

## Guía del contenido

- `id` identifica el objetivo y `es` y `en` contienen sus dos formas.
- `icon` acompaña a la palabra. Para «mesa», la silla señala el lugar de la merienda; la escena debe mostrar la mesa.
- `phrase` presenta el término en una frase breve. `combo` lo combina con vocabulario conocido.
- `task` invita a repetir una frase del día. La secuencia de 50 escenas se genera por separado.

## Producción local

Las ilustraciones 2D son animaciones originales en Canvas. La ranita conserva los ojos ámbar, las mejillas rosadas y la silueta del personaje de Roku. Cada vídeo tiene 25 s de bienvenida, 50 turnos de 17 s y 25 s de cierre. Seis rondas de ocho turnos y dos de repaso; en los días 2 a 7 hay una palabra anterior por ronda. El vídeo no graba ni evalúa la voz de los niños.

Desde el checkout de Mochi, en Windows con Node, FFmpeg, Arial Rounded MT Bold y el módulo `edge_tts` de Python instalado, ejecuta:

```text
npm install --no-save --ignore-scripts --prefix ./artifacts/mochi/studio @napi-rs/canvas@1.2.1
node tools/mochi-week.cjs
node tools/mochi-voice.cjs 7
node tools/mochi-stage.cjs
node tools/mochi-covers.cjs
node tools/mochi-render.cjs 1 7
node tools/mochi-review.cjs --verify
```

Abre `artifacts/mochi/Semana-01.html` en el navegador para revisar los capítulos sin conexión, ir a la primera aparición de cada palabra y abrir cada archivo. `Palabras-semana-01.csv` es el registro único exportado. La opción `--verify` comprueba la duración, el número de turnos, los subtítulos y la decodificación de cada película, no la calidad de interpretación ni la pronunciación.

La narración usa la voz sintética es-VE-SebastianNeural. Solo se envían frases del guion, nunca datos de familias. El caché de voces y la pista PCM son material de trabajo. Los MP4 (1280 × 720), subtítulos SRT, registros CSV y miniaturas PNG quedan en `artifacts/mochi`, fuera de Git y del sitio público. Para generar un solo día indica el número, por ejemplo `node tools/mochi-render.cjs 1`. No se sobrescriben los MP4. Antes de publicar hay que escuchar el audio y verificar la pronunciación, el ritmo y la legibilidad en pantallas pequeñas.

## Canales propuestos

- Español: **Mochi Aprendizaje y Terapia del Habla**. Inglés: **Mochi Learning & Speech Therapy**. El montaje y las frases en inglés requieren un guion nuevo, no una traducción automática del audio.
- Recomiendo presentar la serie como práctica de vocabulario en familia, no como tratamiento. Alternativas si se prefiere un nombre educativo: **Mochi · Aprendemos a hablar** y **Mochi · Learning & Language**.
- [Lista de canales](https://www.youtube.com/channel_switcher) · [Crear un canal de marca](https://support.google.com/youtube/answer/1646861?hl=es) · [Público infantil](https://support.google.com/youtube/answer/9528076?hl=es). Indicar que la serie está dirigida a niños. Los nombres son propuestas, no canales verificados.

Consulta para Claude, sin datos de menores: «Evalúa estas ilustraciones 2D para un vídeo de vocabulario infantil: una ranita verde, un pingüino y un gato, fondo crema, un objeto central, palabra grande y pausas de respuesta. ¿Qué elementos compiten con la palabra, dónde mejorarías la legibilidad y qué animaciones quitarías? Sugiere tres cambios concretos para mantener la atención con poco movimiento».
