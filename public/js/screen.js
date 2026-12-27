// The waiting room TV: shows and says every call, one after the other.
import { ring } from './sound.js';

const button = document.querySelector('.sound');
const noVoice = document.querySelector('.no-voice');
const audio = new AudioContext();
const heard = new Map(); // number => the time of its last call
const queue = []; // calls to announce, the oldest first

let soundIsOn = false;
let busy;

const calls = () => [...document.querySelectorAll('.call[data-number]')];
const pause = (seconds) => new Promise((done) => setTimeout(done, seconds * 1000));

// Calls from before the page opened are old news
calls().forEach((call) => heard.set(call.dataset.number, call.dataset.time));

document.addEventListener('page:changed', () => {
  const fresh = calls()
    .filter((call) => heard.get(call.dataset.number) !== call.dataset.time)
    .reverse()
    .sort((a, b) => a.dataset.time - b.dataset.time);

  for (const call of fresh) {
    heard.set(call.dataset.number, call.dataset.time);
    queue.push({ ...call.dataset });
  }

  if (busy) bringForward(busy);
  else announce();
});

async function announce() {
  // Two rooms can call at the same moment. Each number gets its own time on the screen.
  while ((busy = queue.shift())) {
    bringForward(busy);

    if (soundIsOn) {
      await pause(ring(audio));
      await say(busy.ar, 'ar');
      await say(busy.en, 'en');
    } else {
      await pause(4);
    }
  }
}

// Every call has its own large panel, and only one of them is visible
function bringForward({ number }) {
  if (!calls().some((call) => call.dataset.number === number)) return; // finished already: keep the newest

  calls().forEach((call) => (call.hidden = call.dataset.number !== number));
}

// The voices belong to this computer. "Natural" ones, such as the Saudi voices in Microsoft Edge, come first.
function voiceFor(language) {
  const voices = window.speechSynthesis?.getVoices() ?? [];

  for (const code of { ar: ['ar-SA', 'ar'], en: ['en-US', 'en'] }[language]) {
    const found = voices.filter((voice) => voice.lang.replace('_', '-').startsWith(code));
    if (found.length) return found.find((voice) => voice.name.includes('Natural')) ?? found[0];
  }
}

function say(text, language) {
  const voice = voiceFor(language);
  if (!voice) return;

  const speech = new SpeechSynthesisUtterance(text);
  speech.voice = voice;
  speech.lang = voice.lang;
  speech.rate = 0.9;

  const finished = new Promise((done) => (speech.onend = speech.onerror = done));
  speechSynthesis.speak(speech);

  return Promise.race([finished, pause(12)]); // some browsers never say that they have finished
}

// Browsers stay silent until someone touches the page. A TV can start its browser
// with permission to play sound, and then this runs without the button.
async function startSound() {
  if (soundIsOn || audio.state !== 'running') return;

  soundIsOn = true;
  button.remove();
  await pause(ring(audio));

  if (!voiceFor('ar')) {
    noVoice.hidden = false;
    await pause(20);
    noVoice.hidden = true;
  }
}

button.addEventListener('click', () => audio.resume());
audio.addEventListener('statechange', startSound);
startSound();
voiceFor('ar'); // some browsers load their voices only after the first question
