# Mochi · 50 animales en español

Primer capítulo de animales para revisar en familia. Dura 25:00 y se distingue de la unidad de merienda. Es un vídeo de práctica, no un examen ni una evaluación de la voz.

| Inicio | Grupo |
| --- | --- |
| 00:00 | Bienvenida |
| 00:20 | Animales de compañía |
| 05:12 | En la granja |
| 10:04 | En la selva y la sabana |
| 14:56 | En el jardín y el bosque |
| 19:48 | En el mar y la costa |
| 24:40 | Elige tu animal favorito |

Cada grupo tiene una introducción de 10 segundos, diez animales de 27 segundos y un juego de 12 segundos. El nombre se oye dos veces, hay una pausa para contestar, dos frases sencillas y una pregunta sin mostrar el nombre. En cada juego aparece una pareja y se invita a señalar un animal antes de revelar la respuesta.

El registro está en [animales-01.json](../content/mochi/animales-01.json). Solo se envían los textos de este guion a la síntesis de voz de Paola (es-VE-PaolaNeural). No se graba audio del público ni se incluyen datos familiares.

## Reproducir la producción

Se usan los requisitos del [estudio de Mochi](MOCHI_SEMANA_01.md): Node, FFmpeg, Arial Rounded MT Bold, @napi-rs/canvas en artifacts/mochi/studio/node_modules y edge_tts. Ejecutar en el siguiente orden:

```text
node tools/mochi-animales.cjs voice
node tools/mochi-animales-stage.cjs
node tools/mochi-animales-render.cjs audio
node tools/mochi-animales-render.cjs render
node tools/mochi-animales-render.cjs finish
node tools/mochi-animales-review.cjs
```

El montaje verifica 18.000 fotogramas (12 fps), audio y vídeo de 1.500 s y decodificación completa. No se sobrescribe el MP4 existente. Para renderizar otra versión, conservar primero la anterior en un directorio independiente.

Entregables en artifacts/mochi: Mochi-Animales.mp4, Mochi-Animales.srt, Mochi-Animales-registro.csv, Mochi-Animales-miniatura.png, Mochi-Animales-lamina.png y Mochi-Animales.html. Este último abre el vídeo local con el índice de nombres. Mantener los seis archivos juntos. La producción no publica en YouTube ni cambia la web.
