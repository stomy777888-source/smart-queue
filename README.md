# Smart Queue

[![Tests](https://github.com/stomy777888-source/smart-queue/actions/workflows/tests.yml/badge.svg)](https://github.com/stomy777888-source/smart-queue/actions/workflows/tests.yml)

A hospital queue without paper. Patients scan a QR code at the entrance, take a number on their phone, and see how many people are ahead of them. There is no app to install, and the system never asks for a name or an ID.

Built with PHP, Laravel 13 and MySQL. The pages work in Arabic, English and Urdu.

![The clinics page in Arabic, a patient's number in English, the clinics page in Urdu, and the poster for the entrance](docs/patient-pages.png)

The design follows the coloured lines painted on hospital floors: every clinic has one colour, from the first page to the patient's number.

> **Work in progress.** The patient's side works now. The rest is on the [roadmap](#roadmap).

## What works now

- **Clinics page:** every clinic with its place and how many people are waiting.
- **Take a number:** one press, and one number per phone in each clinic. Numbers start again from 1 every day.
- **Ticket page:** the number and the queue in front of it. The patient can also cancel, and everyone behind moves forward.
- **Three languages:** the pages open in the phone's language, and the patient can change it. Arabic and Urdu read from right to left, English from left to right.
- **Poster:** an A4 page with the QR code in all three languages, ready to print.

## Run it on your computer

You need PHP 8.3 or newer, Composer and MySQL (XAMPP works).

```bash
git clone https://github.com/stomy777888-source/smart-queue.git
cd smart-queue
composer run setup
php artisan serve --host=0.0.0.0
```

`composer run setup` installs the packages, creates the database and adds four demo clinics.

Open <http://localhost:8000/poster> and scan the code with a phone on the same Wi-Fi.

## Two patients, one moment

If two people press at the same moment, both could read "the last number is 7" and both could take 8. So the app locks the clinic's row while it gives a number, and the second request waits its turn. The table also has a unique index, so the database refuses a repeated number even if the code is wrong.

I tested this with eight programs that took 480 numbers at the same time. With the lock, all 480 were given once. Without it, the database refused 345 of them.

The code is in [`Clinic::issueTicket()`](app/Models/Clinic.php).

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

## Roadmap

- [x] Patients take a number and see the queue
- [ ] Staff page (call the next patient) and the waiting room screen
- [ ] Live updates and voice calls in Arabic
- [ ] Expected waiting time and statistics
- [ ] An online demo

---

Made by [Sattam Alharbi](https://github.com/stomy777888-source), step by step with an AI assistant (Claude). The font is [Readex Pro](https://github.com/ThomasJockin/readexpro) (SIL Open Font License).
