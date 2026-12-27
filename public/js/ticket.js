// The patient's phone rings and vibrates when the number is called.
// Browsers allow that only after a touch, so the page has a button that turns it on.
import { ring } from './sound.js';

const lastCall = () => document.querySelector('[data-call]')?.dataset.call;

let heard = lastCall(); // opening the page after the call does not ring
let audio;

document.addEventListener('click', (event) => {
  if (!event.target.closest('.alert')) return;

  audio = new AudioContext();
  ring(audio);
  navigator.vibrate?.(200);
  navigator.wakeLock?.request('screen').catch(() => {}); // keeps the screen on, where the browser allows it
  showThatItIsOn();
});

document.addEventListener('page:changed', () => {
  showThatItIsOn();

  if (!lastCall() || lastCall() === heard) return;

  heard = lastCall();
  navigator.vibrate?.([400, 200, 400, 200, 400]);
  if (audio) [0, 2, 4].forEach((wait) => ring(audio, wait));
});

// The server does not know about the alert, so the button is marked again after every change
function showThatItIsOn() {
  const button = document.querySelector('.alert');
  if (!button || !audio) return;

  button.textContent = button.dataset.on;
  button.disabled = true;
}
