// A soft "ding dong" made from two sound waves, so there is no audio file to download.
// Returns how many seconds it lasts.
export function ring(audio, wait = 0) {
  const start = audio.currentTime + wait;

  for (const [pitch, delay] of [[660, 0], [523, 0.5]]) {
    const wave = audio.createOscillator();
    const volume = audio.createGain();

    wave.frequency.value = pitch;
    volume.gain.setValueAtTime(0, start + delay);
    volume.gain.linearRampToValueAtTime(0.6, start + delay + 0.02);
    volume.gain.exponentialRampToValueAtTime(0.001, start + delay + 1.3);

    wave.connect(volume).connect(audio.destination);
    wave.start(start + delay);
    wave.stop(start + delay + 1.3);
  }

  return 1.8;
}
