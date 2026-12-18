# KeySprint

A typing speed test I built because I wanted one that does more than throw a number at you. KeySprint times you, roasts you a little when you finish, and then tells you exactly which keys and habits are slowing you down.

It runs on plain PHP and MySQL, no framework and no build step. Drop the folder into XAMPP and it works.

## What it does

**Six ways to practise**

| Mode | What you type |
|---|---|
| time | Random common words for 15, 30, 60 or 120 seconds |
| words | A fixed 10, 25, 50 or 100 words, as fast as you can |
| quote | A short, medium or long quote |
| code | Real snippets in JavaScript, Python, PHP, C++ or SQL, with indentation and all the brackets |
| custom | Any text you paste in. Logged-in users can save favourites |
| challenge | One deliberately nasty text per day, the same for everyone, with its own leaderboard |

The daily challenge is where it gets mean: punctuation gauntlets, number rows, words everybody misspells, shell commands, regex. A new one comes up every day.

**The roast**

When a test ends you get your WPM, your accuracy, and one honest line about how it went. Type 20 WPM and it will ask if you were looking for each key personally. Type 95 WPM clean and it will grudgingly admit there is nothing to roast. Press `Enter` for the full report, or `Esc` to go again.

**The report**

This is the part I care about most. After every test you get:

- a WPM and error graph, second by second
- raw speed, consistency, focus score, and a correct / wrong / extra / skipped character count
- your fastest and slowest words
- a keyboard heatmap of the keys you missed
- a **coach section** that reads all of the above and tells you what to fix and how

The coach is not generic advice. It looks at your own run and says things like "you started at 62 WPM and finished at 48", "5 of your 7 presses on P were wrong, that is your right pinky", or "you stopped completely 3 times". Each finding comes with a specific fix, the biggest one is marked, and there is a button that builds a practice drill out of the exact letters and words you got wrong.

To be clear about how it works: the coach is analysis code running in your browser on the keystroke data from that test. It is not calling ChatGPT or any other AI service, so it needs no API key and works offline.

**Everything else**

- accounts, with history, streaks, badges and a personal dashboard
- global and daily-challenge leaderboards
- CSV export and a printable summary
- eight colour themes (`Ctrl` + `Shift` + `P` opens the theme picker)
- an on-screen keyboard that shows the next key, plus optional key sounds
- focus mode: the navbar and settings fade out the moment you start typing
- guests can play without an account, their result just is not saved

## Running it locally

You need PHP 7.4 or newer and MySQL or MariaDB. XAMPP, WAMP and Laragon all work.

1. Clone the repo into your web root. The folder must be called `keysprint`:

   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/mohitvaish1931/keysprint.git keysprint
   ```

2. Start Apache and MySQL from the XAMPP control panel.

3. Open `http://localhost/keysprint/`.

That is the whole setup. On the first visit the app creates the `keysprint` database, builds the tables, and loads the starter quotes, code snippets and challenges on its own.

If your MySQL user is not `root` with an empty password, change the four lines at the top of `includes/db.php`:

```php
$host = 'localhost';
$db   = 'keysprint';
$user = 'root';
$pass = '';
```

To make yourself an admin (adds an admin page for managing content), set `is_admin = 1` on your row in the `users` table.

## Project layout

```text
keysprint/
├── index.php               landing page
├── typing.php              the test itself
├── results.php             the report after a test
├── dashboard.php           personal stats
├── history.php             past tests
├── leaderboard.php         global and daily-challenge boards
├── profile.php             username, password, profile picture
├── admin.php               content management for admins
├── export.php              CSV / printable export
│
├── get_typing_text.php     serves quotes, code snippets and the daily challenge
├── save_result.php         saves a finished test, updates streaks and badges
├── save_custom_text.php    saves a favourite custom text
├── get_custom_texts.php    lists them
├── save_theme.php          remembers the chosen theme
│
├── auth/                   login, register, logout
├── includes/
│   ├── db.php              connection, auto-setup and migrations
│   ├── header.php          navbar and theme loader
│   ├── footer.php
│   ├── challenges.php      the daily challenge texts
│   └── code_snippets.php   the code-mode snippets
├── assets/
│   ├── css/style.css
│   └── js/
│       ├── typing.js       the typing engine
│       ├── roasts.js       the end-of-test one-liners
│       ├── coach.js        the report's analysis
│       ├── palette.js      theme picker
│       └── smart_alerts.js toast messages
└── database/schema.sql     base tables
```

## Making it yours

- **Add a daily challenge:** append a `['title' => ..., 'text' => ...]` entry to `includes/challenges.php`.
- **Add code snippets:** add them to `includes/code_snippets.php` and bump `$snippet_pack_version` in `includes/db.php` so they get loaded. Admins can also add snippets from the admin page.
- **Add roasts:** `assets/js/roasts.js` is a plain list grouped by how the test went. Add lines to any group. `{wpm}`, `{acc}` and `{errors}` get replaced with the real numbers.
- **Link to a specific test:** `typing.php?mode=time&value=60`, `typing.php?mode=code&value=python`, `typing.php?mode=challenge`.

## Good to know

- Bootstrap, the icons, Chart.js, the font and the key sounds load from CDNs, so the first load needs an internet connection.
- A few links still assume the app lives at `/keysprint/`, which is why the folder name matters for now.
- Speed is counted the standard way: five characters make one word, and only correct characters count towards WPM.

## Built with

PHP, MySQL, vanilla JavaScript, Bootstrap 5 and Chart.js.

Made by Mohit Lalwani. If you find a bug or have an idea, open an issue.
