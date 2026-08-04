import { readFile, writeFile } from 'node:fs/promises';
import { EdgeTTS } from 'edge-tts-universal';

const [entrada, salida] = process.argv.slice(2);
if (!entrada || !salida) {
  throw new Error('Faltan las rutas de entrada y salida.');
}

const mensaje = (await readFile(entrada, 'utf8')).trim();
if (!mensaje) {
  throw new Error('El mensaje está vacío.');
}

const tts = new EdgeTTS(mensaje, 'es-US-PalomaNeural', {
  rate: '+15%',
  volume: '+0%',
  pitch: '+0Hz'
});

const resultado = await tts.synthesize();
const audio = Buffer.from(await resultado.audio.arrayBuffer());
await writeFile(salida, audio);
