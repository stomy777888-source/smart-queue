# Smart Queue

[![Tests](https://github.com/stomy777888-source/smart-queue/actions/workflows/tests.yml/badge.svg)](https://github.com/stomy777888-source/smart-queue/actions/workflows/tests.yml)

A hospital queue without paper. Patients scan a QR code at the entrance, take a number on their phone, and see how many people are ahead of them. There is no app to install, and the system never asks for a name or an ID.

### [Try it online](https://smart-queue-sattam.onrender.com/demo)

The demo is on a free server that sleeps when nobody uses it, so the first page can take about a minute.

![The demo: an employee presses Next, and the waiting room screen and the patient's phone change at the same moment](docs/demo.gif)

Built with PHP, Laravel 13 and MySQL. The pages work in Arabic, English and Urdu.

![The clinics page in Arabic, a patient's number in English, the clinics page in Urdu, and the poster for the entrance](docs/patient-pages.png)

The design follows the coloured lines painted on hospital floors: every clinic has one colour, from the first page to the patient's number.

![An employee's desk, the waiting room screen, and the patient's phone when the number is called](docs/call.png)

## What it does

**Patients**
- Scan the code and press once to take a number. A phone holds one number in each clinic, and numbers start again from 1 every day.
- See the queue in front of them move by itself, and cancel if they leave.
- See how long the wait may be, before and after taking a number.
- See the room the moment they are called. The phone can also ring and vibrate.
- Read everything in Arabic, English or Urdu. The pages open in the phone's language, and the patient can change it.

**Employees**
- Sign in and call the next patient with one button. They can call the same number again, or mark that the patient did not come.
- See who is waiting and for how long, and stop giving new numbers at the end of the day.
- Each employee works in one room of one clinic, and cannot touch another clinic.

**Managers**
- See the average wait, the busy times and the clinic with the longest wait, for today, 7 days or 30 days.

![The manager's page: the average wait, a map of busy times, and the wait in each clinic](docs/statistics.png)

**The waiting room**
- A TV page with the newest call in large, and the numbers in every room beside it. It says every call in Arabic, then in English.
- An A4 poster with the QR code in all three languages, ready to print.

## Run it on your computer

You need PHP 8.3 or newer, Composer and MySQL (XAMPP works).

```bash
git clone https://github.com/stomy777888-source/smart-queue.git
cd smart-queue
composer run setup
php artisan start
```

`composer run setup` installs the packages, creates the database and adds four demo clinics with their employees and sixty made-up days of visits. `php artisan start` runs the site and the live updates together.

| Page | What it is |
|---|---|
| <http://localhost:8000/demo> | The phone, the employee's page and the TV side by side |
| <http://localhost:8000/poster> | Scan the code with a phone on the same Wi-Fi |
| <http://localhost:8000/login> | Employees. On your computer, every demo account has a one-click button |
| <http://localhost:8000/screen> | The waiting room TV. Open it in Microsoft Edge on Windows, because it has natural Saudi voices |

`php artisan db:seed` starts the made-up morning again, with patients in the rooms and in the queues.

## Live updates

```mermaid
sequenceDiagram
    participant E as Employee
    participant L as Laravel
    participant R as Reverb (WebSocket)
    participant P as Phones and TV
    E->>L: Next
    L->>L: finish one patient and call another
    L-->>E: the desk with the new patient
    L->>R: clinic 1 changed
    R->>P: clinic 1 changed
    P->>L: send me my page
    L-->>P: HTML from Blade
```

- **The message has no patient data.** It says which clinic changed. Each page then asks for itself, so it only gets what it may see.
- **There is one place for the HTML.** [`live.js`](public/js/live.js) swaps in parts of the same Blade pages, so nothing is written twice in JavaScript.
- **It works without the live server too.** If Reverb stops, employees keep working, and open pages ask every few seconds until it comes back.
- **Two calls at the same moment** wait for each other on the TV, so every number is shown and said.

The voice uses the browser's own speech, so there are no audio files. Browsers stay silent until someone presses a button, so the TV has one.

## The expected wait

`people ahead × minutes for one visit ÷ working rooms`, with three details that matter:

- The length of a visit is the **median** of the last 20, not the average. One employee who forgets to press "next" for an hour would spoil an average.
- Only rooms that called someone in the last hour count as working.
- An empty room takes the first person at once.

I played the sixty made-up days again and compared the promise with what happened. For 90% of the patients the difference was 10 minutes or less, and 2% waited over 10 minutes longer than the page said. Real visits are less regular, so a real clinic should measure it again.

The code is `expectedWait()` in [`app/Models/Clinic.php`](app/Models/Clinic.php).

## Two patients, one moment

If two people press at the same moment, both could read "the last number is 7" and both could take 8. So the app locks the clinic's row while it gives a number, and the second request waits its turn. The table also has a unique index, so the database refuses a repeated number even if the code is wrong.

I tested this with eight programs that took 480 numbers at the same time. With the lock, all 480 were given once. Without it, the database refused 345 of them.

The same lock protects the "next" button. In another test, six rooms called 320 patients as fast as they could, while 80 others cancelled. Nobody was called twice, and nobody was skipped. Without the lock, 80 patients were called to more than one room.

A double click is a different problem: it would finish a patient who has just come in. So the button sends the number that was on the page, and the app ignores the click if that number has already changed.

The code is in [`app/Models/Clinic.php`](app/Models/Clinic.php).

## The online demo

The demo page shows three real pages in three frames. They share one session, so two requests at the same moment could overwrite each other: the phone would forget its number, or the employee would be signed out. That is why requests from one phone run one after the other (`block` in [`config/session.php`](config/session.php)).

Everything runs in one container, from the [`Dockerfile`](Dockerfile):

- **nginx** is the only door. It sends pages to PHP and `/app/` to Reverb. The address that Reverb uses for sending messages stays closed to visitors.
- **The database is made with the image**, with its made-up visits inside. A start only adds the days since then, and a new morning.
- **It fits in a tenth of a processor and 512 MB of memory.** In a test with these limits, it answered 10 seconds after the start and used 180 MB.

[`render.yaml`](render.yaml) tells Render how to run it. After a push, it goes online only if the tests pass.

## Before a real hospital uses it

- The phone's alert works while its page is open. Patients who close it would need an SMS.
- The database needs its own server, with backups.
- The expected wait should be measured again with real visits.

## Adding a language

1. Write it in [`config/hospital.php`](config/hospital.php).
2. Copy `lang/ar/ui.php` and `lang/ar.json`, and translate them.
3. Add the clinic names. They are saved in one column, such as `{"ar": "العيون", "en": "Eyes"}`, so the tables do not change.

A test fails if a language is missing any text.

## Tests

```bash
php artisan test
```

The tests use their own database, `smart_queue_test`. GitHub Actions runs them after every push.

---

Made by [Sattam Alharbi](https://github.com/stomy777888-source), step by step with an AI assistant (Claude). The font is [Readex Pro](https://github.com/ThomasJockin/readexpro) (SIL Open Font License).
