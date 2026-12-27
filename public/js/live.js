// Keeps an open page up to date without reloading it.
//
// When something changes in a clinic, the server sends one short message to every open page.
// It travels through a WebSocket that Laravel Reverb keeps open. The page then asks for itself
// again and swaps in the parts marked data-live, so all the HTML still comes from Blade.
//
// If the connection is lost, the page asks every few seconds until it comes back.

const { clinics, delay = 0 } = document.body.dataset;
const lastHtml = new Map([...document.querySelectorAll('[data-live]')].map((part) => [part.id, part.outerHTML]));

let connected = false;
let loading = false;
let again = false;
let timer;

async function refresh() {
  if (loading) {
    again = true; // something changed while the last answer was on its way
    return;
  }

  loading = true;
  again = false;
  clearTimeout(timer);

  try {
    const response = await fetch(location.href, { cache: 'no-store' });

    if (response.redirected) return location.reload(); // the employee was signed out
    if (response.ok) swap(new DOMParser().parseFromString(await response.text(), 'text/html'));
  } catch {
    // No network now. The timer below tries again.
  }

  loading = false;
  timer = setTimeout(refresh, again ? 0 : connected ? 30_000 : 4_000);
}

function swap(page) {
  let changed = false;

  for (const part of page.querySelectorAll('[data-live]')) {
    if (lastHtml.get(part.id) === part.outerHTML) continue;

    lastHtml.set(part.id, part.outerHTML);
    const old = document.getElementById(part.id);

    // A question the patient has just opened stays open
    if (old.querySelector('details[open]')) part.querySelector('details')?.setAttribute('open', '');

    old.replaceWith(part);
    changed = true;
  }

  if (!changed) return;

  document.title = page.title;
  document.body.className = page.body.className;
  document.body.style.cssText = page.body.style.cssText;
  document.dispatchEvent(new Event('page:changed'));
}

function listen() {
  const { key, host, port, scheme } = JSON.parse(document.querySelector('meta[name=live]').content);

  const socket = new Pusher(key, {
    cluster: '',
    wsHost: host ?? location.hostname,
    wsPort: port,
    wssPort: port,
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
  });

  socket.connection.bind('state_change', ({ current }) => {
    connected = current === 'connected';
    refresh(); // catch what was missed while the connection was down
  });

  socket.subscribe('clinics').bind('changed', ({ clinic }) => {
    if (clinics !== 'all' && clinics !== String(clinic)) return;

    // Hundreds of phones can wait in one clinic. A small random delay spreads their requests.
    setTimeout(refresh, Math.random() * delay);
  });
}

if (window.Pusher) listen();

timer = setTimeout(refresh, 4_000);

// Phones stop pages that are not in front. Look again as soon as the patient comes back.
document.addEventListener('visibilitychange', () => document.hidden || refresh());
