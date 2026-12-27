// The demo: three real pages in three frames. This file only makes them work together.

const [phone, desk, screen] = ['phone', 'desk', 'screen'].map((name) => document.querySelector(`iframe[name=${name}]`));
const employee = document.querySelector('#employee');
const sound = document.querySelector('#sound');

// Each page keeps the size it was designed for, and is then shrunk to fit its frame
const fit = new ResizeObserver((changes) => {
  for (const { target: device } of changes) {
    device.style.setProperty('--scale', device.clientWidth / device.firstElementChild.offsetWidth);
  }
});
document.querySelectorAll('.device').forEach((device) => fit.observe(device));

// The phone takes its number, and then the employee's page opens in the same clinic.
// The same happens when the visitor takes a number from another clinic.
document.querySelector('#start').submit();

phone.addEventListener('load', () => {
  const { clinics } = phone.contentDocument.body.dataset; // the clinic that the phone's page follows
  const option = employee.querySelector(`[data-clinic="${clinics}"]`);

  if (option && !(option.selected && desk.contentDocument.body.dataset.clinics)) {
    option.selected = true;
    openDesk();
  }
});

employee.addEventListener('change', openDesk);

function openDesk() {
  document.body.style.setProperty('--color', employee.selectedOptions[0].dataset.color);
  employee.form.submit();
}

for (const frame of [phone, desk, screen]) {
  frame.addEventListener('load', () => {
    frame.contentDocument.documentElement.style.scrollbarWidth = 'none'; // Windows draws a thick bar inside the frame

    // A frame lights up when its page changes
    frame.contentDocument.addEventListener('page:changed', () => {
      const stop = frame.closest('section');

      stop.classList.remove('changed');
      void stop.offsetWidth; // starts the animation again if it is still running
      stop.classList.add('changed');
    });
  });
}

// The TV's own button is too small here, so this one presses it
screen.addEventListener('load', () => {
  const button = screen.contentDocument.querySelector('.sound');

  if (button) button.hidden = true;
  else soundIsOn();
});

sound.addEventListener('click', () => {
  screen.contentDocument.querySelector('.sound')?.click();
  soundIsOn();
});

function soundIsOn() {
  sound.textContent = sound.dataset.on;
  sound.disabled = true;
}
