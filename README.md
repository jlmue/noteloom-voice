<p align="center">
  <picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/hero-dark.svg"><source media="(prefers-color-scheme: light)" srcset=".github/readme/hero-light.svg"><img src=".github/readme/hero-light.svg" alt="NoteLoom Voice: speak a thought. It is transcribed on your own machine, written up by Claude and filed as a note or a task." width="100%"></picture>
</p>

<p align="center">
  A mobile-first note app you talk to: tap the microphone, say what is on your mind, tap again.<br>
  Built with Laravel 13, Inertia 3, Vue 3 and a local whisper.cpp speech model.
</p>

<p align="center">
  <a href="#quick-start"><b>Quick start</b></a>&nbsp;·
  <a href="#requirements">Requirements</a>&nbsp;·
  <a href="#running-the-app">Run&nbsp;it</a>&nbsp;·
  <a href="#clean-setup-no-users">Clean&nbsp;setup</a>&nbsp;·
  <a href="#demo-setup">Demo&nbsp;setup</a>&nbsp;·
  <a href="#troubleshooting">Troubleshooting</a>&nbsp;·
  <a href="#how-a-recording-becomes-a-note">How&nbsp;it&nbsp;works</a>&nbsp;·
  <a href="#tests-and-code-quality">Development</a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.4.1%2B-120e10?style=flat-square&labelColor=49494a" alt="PHP 8.4.1 or newer">
  <img src="https://img.shields.io/badge/Laravel-13-120e10?style=flat-square&labelColor=49494a" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Node-22.18%2B%20%7C%2024.11%2B%20%7C%2026%2B-120e10?style=flat-square&labelColor=49494a" alt="Node 22.18+, 24.11+ or 26+">
  <img src="https://img.shields.io/badge/tests-628%20passing-120e10?style=flat-square&labelColor=49494a" alt="628 tests passing">
</p>

<br>

<p align="center">
  <picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/board-dark.png"><source media="(prefers-color-scheme: light)" srcset=".github/readme/board-light.png"><img src=".github/readme/board-light.png" alt="The task board on a desktop screen: two tasks each in To do, In progress and Done; an overdue task is tinted red, tasks due soon yellow" width="100%"></picture>
</p>

- **Speak, don't type.** One tap records, a second tap saves. The app answers at once and writes the note in the background.
- **Your audio stays home.** ffmpeg and whisper.cpp turn speech into text on this machine. Only the transcript goes to Claude, with each user's own API key.
- **Spoken commands.** Say "important", "task" or "the due date is Friday" and the entry is marked, filed and dated. Plain text rules, not AI, so the same sentence always gives the same result.
- **A board for the work.** To do, In progress, Done on the desktop; a list by priority on the phone; a month calendar; sync to Google, Outlook, Synology and GitLab. Managers get a four-week timeline of everyone's tasks.
- **Claude finds solutions.** One tap searches the web for a solution to a note or task, and you can chat on below it.
- **Three languages, no waiting.** English, German and Russian. Claude writes every entry in all three at once, so switching the language only reads. Light and dark, installable as an app, 628 tests.

> [!IMPORTANT]
> Recordings are turned into notes by a **queue worker**. Keep `composer dev` running while you use the app: it starts one. Without it, every recording waits on "Transcribing your recording".

<br>
<picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/part-get-started-dark.svg"><source media="(prefers-color-scheme: light)" srcset=".github/readme/part-get-started-light.svg"><img src=".github/readme/part-get-started-light.svg" alt="Part 1 of 3: Get started" width="100%"></picture>
<br>

## Quick start

For a developer on macOS who already has PHP, Composer, Node and Homebrew. Every step is explained in [Installation, step by step](#installation-step-by-step).

```bash
brew install ffmpeg whisper-cpp

git clone https://github.com/jlmue/noteloom-voice.git noteloom-voice
cd noteloom-voice

docker run -d --name maria_noteloom_voice_local --restart unless-stopped \
  -e MARIADB_ALLOW_EMPTY_ROOT_PASSWORD=1 -e MARIADB_DATABASE=noteloom_voice_local \
  -p 127.0.0.1:3308:3306 -v noteloom-voice-mariadb:/var/lib/mysql \
  mariadb:11.8 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci

composer setup              # PHP + JS packages, .env, app key, migrations, build
php artisan storage:link    # serves uploaded profile pictures

mkdir -p storage/app/whisper
curl -L --fail -o storage/app/whisper/ggml-large-v3-turbo-q5_0.bin \
  https://huggingface.co/ggerganov/whisper.cpp/resolve/main/ggml-large-v3-turbo-q5_0.bin
```

In `.env`, set `MAIL_MAILER=log`. Then serve it one of two ways.

**With [Laravel Herd](https://herd.laravel.com)** (recommended on macOS), then open **https://noteloom-voice.test**:

```bash
herd link --secure --update-env
composer dev
```

**Without Herd**, set `APP_URL=http://localhost:8000` in `.env`, then open **http://localhost:8000**:

```bash
composer dev
```

The database is now migrated and **empty: no user exists**. Choose how to start:

| Setup                                    | What you get                                                 | What to do                                                                         |
| ---------------------------------------- | ------------------------------------------------------------ | ---------------------------------------------------------------------------------- |
| **[Clean setup](#clean-setup-no-users)** | no users and no example data: your own account, an empty app | register in the browser, then `php artisan users:assign-role <email> superadmin`   |
| **[Demo setup](#demo-setup)**            | three demo accounts, one per role, with notes and tasks      | `php artisan db:seed`, then sign in with **`demo@noteloom.test`** / **`password`** |

Signed in, tap the microphone and say: _"Important: buy coffee beans on the way home, add this as a task."_ A few seconds later (up to about fifteen with a Claude key) the task is on the Tasks tab, marked important.

## Requirements

| Tool                        | Version                                  |
| --------------------------- | ---------------------------------------- |
| PHP                         | **8.4.1 or newer** (developed on 8.6)    |
| Composer                    | 2.x                                      |
| Node.js                     | **22.18+, 24.11+ or 26+** (not 23 or 25) |
| ffmpeg                      | any recent                               |
| whisper.cpp (`whisper-cli`) | any recent                               |
| MariaDB                     | **11.8**, in Docker (port 3308)          |

[Laravel Herd](https://herd.laravel.com) brings PHP, Composer and Node. Without Herd, Homebrew installs everything:

```bash
brew install php composer node@24 ffmpeg whisper-cpp
```

Check them all in one go:

```bash
php -v | head -1; composer -V; node -v; ffmpeg -version | head -1; which whisper-cli
```

- **Disk space:** about 600 MB for the speech model.
- **Browser:** a current Chrome, Edge, Firefox or Safari.
- **PHP extensions:** `pdo_mysql`, `pdo_sqlite` (tests), `mbstring`, `openssl`, `fileinfo`, `curl`, `dom`, `xml` and `tokenizer`. Herd and Homebrew PHP include all of them. `pcntl` is optional: without it `composer dev` simply starts without the log viewer.
- **Why these versions:** the locked Symfony 8 packages need PHP 8.4.1, and Vite+ only runs on Node `^22.18 || ^24.11 || >=26`. `composer install` stops with a clear message if PHP is too old; `npm install` only warns (`EBADENGINE`) about Node, and `npm run build` then refuses to start.
- **A Claude API key** is optional ([console.anthropic.com](https://console.anthropic.com)). It gives tidy titles and texts, spoken due dates and web-searched solutions. Every user enters their own key in the app; without one, a recording is saved word for word from the transcript. Nothing in the setup needs a key.
- **Linux:** install ffmpeg from your package manager and build whisper.cpp from [its repository](https://github.com/ggml-org/whisper.cpp), then point `FFMPEG_BINARY` and `WHISPER_BINARY` at the two binaries and use the path without Herd. This setup has only been tested on macOS.

## Installation, step by step

### 1. Get the code

```bash
git clone https://github.com/jlmue/noteloom-voice.git noteloom-voice
cd noteloom-voice
```

Name the folder **`noteloom-voice`**. Herd turns the folder name into the address (`noteloom-voice.test`), and Vite uses it to find the matching HTTPS certificate.

### 2. Install and build: `composer setup`

```bash
composer setup
```

One command, well under a minute with warm caches (11 seconds measured), a few minutes on a first install. In order, it:

1. installs the PHP packages (`composer install`),
2. copies `.env.example` to `.env` if there is no `.env` yet,
3. generates `APP_KEY`,
4. runs every migration against the MariaDB database `noteloom_voice_local` (start the container from the [Quick start](#quick-start) first),
5. installs the JavaScript packages (`npm install`),
6. builds the frontend once (`npm run build`).

It never overwrites an existing `.env`, so you can run it again safely.

### 3. File storage

```bash
php artisan storage:link    # makes storage/app/public reachable as /storage
```

Profile pictures are served through this link.

### 4. The speech model

whisper.cpp needs a model file. The app expects `large-v3-turbo` (quantised, 574 MB) in `storage/app/whisper/`:

```bash
mkdir -p storage/app/whisper
curl -L --fail -o storage/app/whisper/ggml-large-v3-turbo-q5_0.bin \
  https://huggingface.co/ggerganov/whisper.cpp/resolve/main/ggml-large-v3-turbo-q5_0.bin
```

Check the download: `shasum storage/app/whisper/ggml-large-v3-turbo-q5_0.bin` prints `e050f7970618a659205450ad97eb95a18d69c9ee`. The folder is git-ignored. To keep the model somewhere else, set `WHISPER_MODEL` in `.env` to its absolute path.

### 5. `.env`

`composer setup` created `.env` from `.env.example`. Three things to check.

`FFMPEG_BINARY` and `WHISPER_BINARY` need the full paths of the two tools, because PHP-FPM (Herd) does not know your shell's `PATH`. This command writes them into `.env` (macOS `sed`):

```bash
sed -i '' -e "s|^FFMPEG_BINARY=.*|FFMPEG_BINARY=$(which ffmpeg)|" \
          -e "s|^WHISPER_BINARY=.*|WHISPER_BINARY=$(which whisper-cli)|" .env
```

The other two:

```dotenv
# Mail goes to storage/logs/laravel.log. .env.example sends through a local
# Mailpit (127.0.0.1:1025), which a fresh setup may not have.
MAIL_MAILER=log

# Only without Herd: the address `composer dev` serves.
# APP_URL=http://localhost:8000
```

There is no API key in `.env`. Each user saves their own in the app.

### 6. Choose a setup

The installation ends here with a migrated, empty database: the three roles exist, but **no user**. `composer setup` never seeds. Start the app ([Running the app](#running-the-app)), then follow one of the two guides:

- **[Clean setup: no users](#clean-setup-no-users)** for an installation you want to use yourself.
- **[Demo setup](#demo-setup)** to look around with example accounts and data.

## Running the app

Browsers only allow microphone access on **HTTPS** or on **`localhost`**, so use one of these two ways. Both have been run end to end, from a recording to a saved task.

### A. With Laravel Herd (recommended on macOS)

```bash
herd link --secure --update-env   # serves the folder as https://<folder>.test and writes that address to APP_URL
composer dev                      # queue worker, Vite and logs: keep it running
```

Open **https://noteloom-voice.test**. Herd serves the PHP; `composer dev` provides the queue worker that turns recordings into notes and the Vite dev server for instant frontend updates. The `php artisan serve` it also starts on port 8000 is not needed with Herd and does no harm.

### B. Without Herd

Set `APP_URL=http://localhost:8000` in `.env`, then:

```bash
composer dev
```

Open **http://localhost:8000**. If port 8000 is taken, `serve` moves to the next free port and prints it (`Server running on [http://127.0.0.1:8001]`). Use that port in the browser and in `APP_URL`.

### What `composer dev` starts

`composer dev` runs `php artisan dev`, which starts four processes in one terminal. `Ctrl+C` stops them all. The warning `[laravel:fonts] Optimized font fallbacks require the optional "fontaine" package` is harmless.

| Process  | Command                                          | Purpose                                                  |
| -------- | ------------------------------------------------ | -------------------------------------------------------- |
| `server` | `php artisan serve`                              | the app on http://127.0.0.1:8000 (or the next free port) |
| `queue`  | `php artisan queue:listen --tries=1 --timeout=0` | transcription, write-up, translations and web searches   |
| `logs`   | `php artisan pail --timeout=0`                   | the application log, live (needs the `pcntl` extension)  |
| `vite`   | `npm run dev`                                    | the frontend with hot reload                             |

### The scheduler

`composer dev` does **not** start the scheduler. Recording, the board and the calendar work without it. For the [GitLab sync](#gitlab-sync) and the [daily jobs](#queue-and-scheduler), run it in a second terminal:

```bash
php artisan schedule:work
```

### Production-like run

```bash
npm run build                          # once, after frontend changes
php artisan queue:work --timeout=320   # a long-running worker
php artisan schedule:work              # on a server, use the cron entry for schedule:run
```

### Production

`.env.example` holds local values. On an installation other people can reach, change these in `.env`:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
```

- **`APP_DEBUG=false`** keeps stack traces, queries and configuration values out of error pages.
- **`APP_ENV=production`** switches on what is relaxed for local work: the Content Security Policy is enforced (elsewhere it only reports), HSTS is sent over HTTPS, new passwords need twelve characters with upper and lower case, a number and a symbol and are checked against known leaks, and `migrate:fresh` and `db:wipe` are refused.
- **Serve it over HTTPS.** The microphone, passkeys and the service worker need a secure origin.
- **Never seed it.** The demo accounts have a publicly known password; the seeder refuses to run in production. Create the first account as in [Clean setup](#clean-setup-no-users).
- Keep a queue worker running under a process manager and add the cron entry for `php artisan schedule:run`.

## Clean setup: no users

For an installation you use yourself. Nothing is seeded: the app starts without any account, note or task, and you create the first user.

1. **Leave out `php artisan db:seed`.** After `composer setup` the database holds the tables and the three roles, nothing else. Check it:

    ```bash
    php artisan tinker --execute 'echo App\Models\User::query()->count();'   # prints 0
    ```

2. **Register.** With the app running, open it and choose **Sign up**. Enter your name, email address and a password.
3. **Confirm the email address.** With `MAIL_MAILER=log` no mail is sent: the confirmation link is in `storage/logs/laravel.log`. Print it and open it in the browser you registered in:

    ```bash
    grep -o ': http[^ ]*/email/verify/[^ ]*' storage/logs/laravel.log | tail -1 | cut -c3-
    ```

4. **Make the account the superadmin.** A registered account starts as a business user, so at first nobody can assign roles. Give the first account its role from the terminal:

    ```bash
    php artisan users:assign-role <email> superadmin
    ```

    Reload the page: the **Timeline** tab and, in the settings, **Users** and **Roles** appear. From now on you assign roles to further accounts under **Settings → Users**; everyone else registers the same way and starts as a business user.

> [!NOTE]
> A clean setup stays clean as long as nobody runs `php artisan db:seed` or `php artisan migrate:fresh --seed`. Apply later schema changes with `php artisan migrate`, which keeps your data.

## Demo setup

To look around without registering. The seeder creates three accounts, one per role, with three notes and thirteen tasks.

```bash
php artisan db:seed
```

| Account                 | Password   | Role          | Sees                                                     |
| ----------------------- | ---------- | ------------- | -------------------------------------------------------- |
| `demo@noteloom.test`    | `password` | superadmin    | everything: Timeline, **Settings → Users** and **Roles** |
| `manager@noteloom.test` | `password` | manager       | the Timeline with every user's tasks                     |
| `team@noteloom.test`    | `password` | business user | their own notes and tasks                                |

Their email addresses are already confirmed, so you sign in directly. Each account has its own tasks, so the timeline shows a lane per person.

- **Run it once.** A second `php artisan db:seed` stops with a duplicate-entry error, because the demo accounts already exist.
- **Start the demo again** with `php artisan migrate:fresh --seed`: it drops every table and seeds anew.
- **Go back to a clean setup** with `php artisan migrate:fresh` (without `--seed`): every table is dropped and recreated empty.

> [!CAUTION]
> `migrate:fresh` deletes everything in the database, with or without `--seed`. Never run it against a database that holds real notes. And never seed an installation other people can reach: the demo accounts, a superadmin among them, have a publicly known password. With `APP_ENV=production` the seeder refuses to run.

## First steps in the app

1. **Sign in** with your own account ([clean setup](#clean-setup-no-users)) or with `demo@noteloom.test` / `password` ([demo setup](#demo-setup)).
2. **Record.** Tap the microphone in the dock (phone) or **Record** in the top bar (desktop, shortcut <kbd>R</kbd>). Allow the microphone, speak, tap **Save**.
3. **Add a Claude API key** (optional) under **Settings → Profile → Claude API key**. From then on Claude writes the title and text and works out spoken due dates. Without a key, the app says _"Task added. Add your Claude API key in the settings for tidy notes and due dates."_ and keeps your exact words.
4. **Switch language** (English / Deutsch / Русский) with the language picker in the top bar, and light or dark with the moon/sun button next to it.
5. **Try the roles.** A superadmin sees the **Timeline** tab and, in the settings, **Users** and **Roles**; a manager sees the timeline only, a business user neither. The [demo setup](#demo-setup) has one account for each.

## Check your installation

Run these from the project folder. Each line says what you should see.

```bash
php artisan about --only=environment   # Laravel 13, PHP 8.4.1 or newer
php artisan migrate:status             # every migration "Ran"
php artisan test --compact             # all tests pass (628, about ten seconds)
which ffmpeg whisper-cli               # the two paths you set in .env
```

**Speech model self-test** (macOS, a few seconds):

```bash
say -o storage/app/hello.wav --data-format=LEI16@16000 "The quick brown fox jumps over the lazy dog"
whisper-cli -m storage/app/whisper/ggml-large-v3-turbo-q5_0.bin -f storage/app/hello.wav -nt 2>/dev/null
# prints: The quick brown fox jumps over the lazy dog.
rm storage/app/hello.wav
```

**In the browser:** sign in, record a sentence that contains the word "task", and it appears on the Tasks tab within seconds (up to about fifteen with a Claude key). While it is processing, the `queue` process of `composer dev` shows `App\Jobs\ProcessRecordingJob … DONE`.

## Troubleshooting

<details>
<summary><b>The recording stays on "Transcribing your recording"</b></summary>

No queue worker is running. Start `composer dev` (or `php artisan queue:work --timeout=320`). Waiting recordings are processed as soon as it runs.

</details>

<details>
<summary><b>"I could not hear anything …"</b></summary>

The recording was silent: its loudest moment stayed below −50 dB. Check the browser's microphone and the input level in the system settings. The threshold is `VOICE_SILENCE_THRESHOLD_DB`.

</details>

<details>
<summary><b>"The recording could not be transcribed …"</b></summary>

ffmpeg, whisper-cli or the model file was not found. Use absolute paths in `FFMPEG_BINARY` / `WHISPER_BINARY` (`which ffmpeg whisper-cli`), check the model with the [self-test](#check-your-installation), then read `storage/logs/laravel.log`.

</details>

<details>
<summary><b>The record button asks for nothing, or the microphone is blocked</b></summary>

The page is neither HTTPS nor `localhost`. Use https://noteloom-voice.test (Herd) or http://localhost:8000, not `http://127.0.0.1` through a proxy or a LAN address.

</details>

<details>
<summary><b><code>composer install</code> fails with "requires php >=8.4.1"</b></summary>

PHP is too old. Install PHP 8.4.1 or newer. With Herd: `herd link --secure --update-env --isolate=8.6`.

</details>

<details>
<summary><b><code>npm</code> or Vite fails with "Unsupported engine"</b></summary>

Node is outside 22.18+ / 24.11+ / 26+ (23 and 25 are refused). Install Node 24 (`brew install node@24`, or Herd's Node manager).

</details>

<details>
<summary><b>"Unable to locate file in Vite manifest"</b></summary>

There is no frontend build and no Vite dev server. Run `npm run build`, or keep `composer dev` running.

</details>

<details>
<summary><b><code>Failed to listen on 127.0.0.1:8000</code></b></summary>

Another app uses port 8000. Nothing to do: `serve` takes the next free port and prints it. Use that port in the browser and in `APP_URL`.

</details>

<details>
<summary><b>No confirmation email arrives after registering</b></summary>

`.env.example` sends through a local Mailpit (`127.0.0.1:1025`). Without one, set `MAIL_MAILER=log` and open the link from `storage/logs/laravel.log`, or use the [demo setup](#demo-setup), whose accounts are already confirmed.

</details>

<details>
<summary><b>The profile picture does not show</b></summary>

The `public/storage` link is missing, or `APP_URL` does not match the address in the browser. Run `php artisan storage:link`, and set `APP_URL` to the address you open.

</details>

<details>
<summary><b>Upload rejected: recording too large</b></summary>

PHP's `upload_max_filesize` / `post_max_size` (2 MB by default) are smaller than the upload. Keep `VOICE_MAX_UPLOAD_KILOBYTES` below them (default 1900). Two minutes of speech are about 500 KB.

</details>

<details>
<summary><b>GitLab issues are not created</b></summary>

The scheduler is not running. Start `php artisan schedule:work`. If it runs, the profile shows GitLab's last error under **Settings → Profile → GitLab sync**.

</details>

<details>
<summary><b>Vite prints <code>https://vite.noteloom-voice.test:5173</code></b></summary>

Expected with Herd: it has a certificate for a site named after this folder. Without Herd, Vite uses http://localhost:5173.

</details>

<details>
<summary><b>Anything else</b></summary>

Run `php artisan optimize:clear`, then read `storage/logs/laravel.log` or the `logs` process of `composer dev`.

</details>

<br>
<picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/part-the-app-dark.svg"><source media="(prefers-color-scheme: light)" srcset=".github/readme/part-the-app-light.svg"><img src=".github/readme/part-the-app-light.svg" alt="Part 2 of 3: The app" width="100%"></picture>
<br>

## What you can say

<p align="center">
  <picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/phones-dark.png"><source media="(prefers-color-scheme: light)" srcset=".github/readme/phones-light.png"><img src=".github/readme/phones-light.png" alt="Two phone screens: the recording panel with a timer, a live waveform and hints for the spoken commands, and the month calendar with the tasks of the selected day" width="100%"></picture>
</p>

| You say                                                                          | What happens                                |
| -------------------------------------------------------------------------------- | ------------------------------------------- |
| "important", "high priority", "wichtig", "важно" or "высокий приоритет"          | The note is marked as important.            |
| "task", "Aufgabe", "задача" or "задачу", also inside a sentence                  | The note becomes a task.                    |
| a due date, for example "the due date is next Friday" or "Fälligkeit ist morgen" | The note becomes a task with that due date. |

The command words count as whole words only: "tasks" or "Aufgaben" change nothing. The due date is worked out by Claude, so it needs a Claude API key.

Everything can also be done by hand: write a note, mark it as important (an orange dot), turn it into a task with a due date, tick it off. The app has four tabs, the last one for managers and superadmins:

- **Notes**: plain notes, newest first.
- **Tasks**: open tasks by priority (important first, then the earliest due date), then the completed ones. An open task due today or overdue has a red tint, one due within three days a yellow tint.
- **Calendar**: a month view of the tasks, open and done. A task sits on its due date; a done task without one sits on the day it was completed. A day with tasks shows a square, dark grey once the day has passed or everything on it is done, and an orange dot while an important task is open. Tap a day to see its tasks.
- **Timeline**: every user's tasks of four weeks, see [Roles and the timeline](#roles-and-the-timeline).

**Filters.** Both lists have a search (it finds a title or text in any of the three languages), a filter for the day an entry was written (the day of the browser's time zone) and one for entries that have a solution by Claude. Notes can also be narrowed to the important ones; tasks are grouped by priority anyway. The filters live in the address, so a filtered list survives a reload.

**The archive.** Nothing is deleted on the spot. A deleted task or note is soft-deleted: it leaves every list and shows up in the archive (Settings → Archive), with its solutions. A finished task follows a week after it was completed (daily job `tasks:archive-finished`). Archived tasks stay; an archived note is removed for good a month after it was deleted (daily job `notes:delete-archived`). Only turning a note into a task, or a task into a note, removes the old row right away. Every archived entry has a **Restore** button; a finished task comes back reopened, or the nightly job would archive it again. Archiving a task removes its calendar events.

Notes and tasks load page by page while you scroll. The red ✦ in the dock marks the tab you are on. On a phone the dock shows an icon per tab; from 640px it shows the names.

**Keyboard.** <kbd>R</kbd> starts and stops a recording (from 1024px, not while you type in a field). In the editor <kbd>⌘</kbd>/<kbd>Ctrl</kbd>+<kbd>Enter</kbd> saves. The arrow keys move the selected day in the calendar.

## How a recording becomes a note

<p align="center">
  <picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/pipeline-dark.svg"><source media="(prefers-color-scheme: light)" srcset=".github/readme/pipeline-light.svg"><img src=".github/readme/pipeline-light.svg" alt="The pipeline in five steps: speak in the browser, ffmpeg converts to 16 kHz WAV and checks the loudness, whisper.cpp turns speech into text on your machine, Claude writes title, text and due date, the entry is filed as a note or a task" width="100%"></picture>
</p>

1. The browser records with `MediaRecorder` and posts the audio to `POST /recordings`. The server stores it and answers at once (202).
2. `ProcessRecordingJob` runs on the queue: **ffmpeg** converts the recording to 16 kHz mono WAV and measures its volume, **whisper.cpp** turns speech into text, **Claude** writes the title and text in all three languages and works out the due date, and plain **rules** find "important" and "task" in the transcript.
3. The browser asks `GET /recordings/{id}` every second until the entry is there, then shows it with a green pulse. Meanwhile the panel says what happens: "Transcribing your recording", then "Writing your note" or "Writing your task".

- **The Claude API has no audio input**, so speech is transcribed locally with [whisper.cpp](https://github.com/ggml-org/whisper.cpp). The audio never leaves the machine; only the transcript goes to Claude.
- **The spoken commands are plain text rules**, not AI (`VoiceCommandDetector`, phrases in `config/voice.php`).
- **Every user brings their own Claude API key.** It is saved under **Settings → Profile → Claude API key**, encrypted in the database, and never sent back to the browser.
- **A recording is never lost.** Without a key, or when Claude fails or declines, the note is saved from the raw transcript and the app says so. In that case no due date is worked out, and the entry exists only in the language the app was set to while recording.

## Solutions

Claude can search the web for a solution to a note or task. Open the entry and tap **Find a solution**, once. The search runs on the queue (`FindSolutionJob`) with the web search tool of the Claude API; the editor shows an orb until it is done. The solution is saved with the web pages it cites and is shown inside the entry as an answer by Claude.

**Chat.** Below the solution you can go on asking Claude. Each question and reply is saved in `solution_messages` and answered on the queue (`AnswerFollowUpJob`). Claude keeps the context: every question sends the entry, the solution and the chat so far. To keep that cheap:

- only the written texts are sent again, never the web pages Claude read (those are many times longer; Claude searches again when it needs to),
- a follow-up runs with less thinking effort, at most two searches and a smaller answer limit than the first search,
- requests use prompt caching, so a paused search and a chat that goes on within a few minutes read the earlier part at a tenth of the price,
- a question has 1,000 characters at most and a chat 20 questions; delete the solution to start a new one,
- one user can start 6 searches or questions a minute and `SOLUTIONS_REQUESTS_PER_DAY` (50) a day by hand.

The solution and every chat message are then translated into the other two languages on the queue (`TranslateSolutionContentJob`), so they follow the language picker like the entry itself.

**Daily run.** Once a day (`SOLUTIONS_DAILY_TIME`, default 06:00) the scheduler runs `php artisan solutions:queue-missing`. It queues a search for every note and open task that has no solution yet. Each search is a paid request with the owner's API key, so:

- an entry is searched once, not every day,
- important notes and tasks are searched first, then those due soonest, then the newest,
- each user sets under **Settings → Profile → Automatic searches per day** how many searches a day the run may start for them (default 5, at most 50, 0 turns it off),
- `SOLUTIONS_DAILY_ENABLED=false` turns the run off for everyone.

## Task board

From 1024px the Tasks tab is a board with the columns To do, In progress and Done. Cards move by drag and drop, by the button in their footer or by their checkbox. "In progress" is stored as `tasks.started_at`. Smaller screens keep the list by priority with infinite scrolling.

## Roles and the timeline

<p align="center">
  <picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/timeline-dark.png"><source media="(prefers-color-scheme: light)" srcset=".github/readme/timeline-light.png"><img src=".github/readme/timeline-light.png" alt="The timeline on a desktop screen: four calendar weeks as columns, one lane per user with their tasks on the week they are due; a task due today is tinted red, an important one carries an orange dot" width="100%"></picture>
</p>

Every account has exactly one of three roles. Everyone works with their own notes and tasks; the role decides what else they see.

| Role          | Sees in addition                                                |
| ------------- | --------------------------------------------------------------- |
| Business user | nothing; the role of every new account                          |
| Manager       | the Timeline tab                                                |
| Superadmin    | the Timeline tab, **Settings → Users** and **Settings → Roles** |

- **Timeline:** the tasks of all users that are due within four weeks, one lane per user, starting with the current week. Step a week back or forward, and narrow it to certain people, to important tasks or to tasks that are still due. The filters live in the address, like those of the lists.
- **Settings → Users:** the superadmin gives each user a role. Nobody can change their own role, so a superadmin always remains.
- **Settings → Roles:** a read-only list of the roles, what each one grants and how many users hold it.
- From the terminal: `php artisan users:assign-role <email> <role>` with `superadmin`, `manager` or `business_user`.

The roles and permissions are defined in `RoleEnum` and `PermissionEnum` and stored with [spatie/laravel-permission](https://github.com/spatie/laravel-permission). The timeline shows other users by name and picture only.

## Calendar export and sync

- **Export:** the Calendar page has an "Export calendar" button. It downloads every task with a due date as an `.ics` file of all-day events.
- **Sync:** under **Settings → Profile → Calendar sync** each user can connect Google Calendar, Outlook (Microsoft 365) and Synology Calendar. The app then keeps one all-day event per task with a due date in step, on the queue, one way (app → calendar).
    - Google and Outlook only allow this through OAuth. The user registers their own OAuth app with the provider, enters its client ID and secret, adds the redirect address shown in the profile to that app and clicks Connect.
    - Synology works over CalDAV with the calendar's CalDAV address, user name and password.
    - All secrets are stored encrypted and are never sent to the browser.
    - Google does not accept a `.test` address as redirect, so the Google connection needs a public domain (or localhost).

## GitLab sync

Each user can have their tasks written into a GitLab project as issues. It is set up and switched on and off under **Settings → Profile → GitLab sync**, and it needs the [scheduler](#the-scheduler).

- Every task that is not archived becomes one **issue**: the title, the text and a line with the due date (also set as the issue's due date).
- The solution Claude found becomes a **comment** on that issue, with its sources as a list. Every chat message after it becomes its own comment, in the order of the chat: your questions under **You**, Claude's replies under **Claude**.
- Solutions and replies that are still being written or that failed are skipped. Notes are never synced; a note that is turned into a task syncs as that task.

**Set-up**

1. In GitLab, create a personal or project access token with the scope `api`. It needs at least the Reporter role in the project.
2. In the profile, enter the address of your GitLab (`https://…`, HTTPS only; local addresses such as `localhost`, `127.*` and `169.254.*` are refused, because the server calls it), the project (its numeric ID or its full path such as `group/project`) and the token (at least 20 characters).
3. Switch **Sync tasks to GitLab** on and save. The same switch turns the sync off again; nothing is sent while it is off.

The token is stored encrypted, is never sent to the browser and is only ever sent to `{address}/api/v4/…`; redirects are not followed. To change the address, the token has to be entered again. Saving does not test the connection: if GitLab rejects a request, the profile shows why after the next run (wrong token, missing rights, project not found, no answer). The sync stays switched on and the next run tries again.

<details>
<summary><b>How it runs, and why running it twice creates nothing twice</b></summary>

The scheduler runs `php artisan gitlab:sync-next-task` every minute. Each run takes **one task per user**, the one with the lowest ID that still has something to sync, and brings GitLab fully in step with it: the issue and every missing comment. No queue worker is needed for it. A request waits at most `GITLAB_TIMEOUT_SECONDS` (15).

- The app stores what it created: `tasks.gitlab_issue_iid`, `solutions.gitlab_note_id` and `solution_messages.gitlab_note_id`. A task with nothing new is not looked at again.
- Every issue and comment ends with a hidden marker (`<!-- noteloom-task:12 -->`, `<!-- noteloom-solution:3 -->`, `<!-- noteloom-message:7 -->`). Before the sync creates an issue it searches the project for the task's marker, and before it posts comments it reads all comments of the issue. What is already there is only noted, never posted again. So a run that stopped halfway, or a database that lost the IDs, creates no duplicates. Do not remove the markers when you edit an issue or a comment in GitLab.
- An issue that was deleted in GitLab is created again with its comments.
- Removing the connection keeps the stored IDs; adding the same project again goes on where the sync stopped. Changing the address or the project forgets them, because they belong to the old project.

**Limits**

- The sync goes one way and only adds. A later change to a task's title, text or due date is not written to the issue.
- Archiving or deleting a task does nothing in GitLab, and completing a task does not close the issue.
- A comment deleted in GitLab comes back the next time the task has something new to sync.
- A task GitLab keeps rejecting holds up the tasks after it; the profile shows the error.
- Comments are posted as written. A `@name` in a text mentions that GitLab user.

</details>

## Queue and scheduler

Transcription, the write-up by Claude, translations, web searches and calendar sync never run inside a request. They need a queue worker (`composer dev` starts one), and the scheduled jobs need `php artisan schedule:work` (in production: the cron entry for `schedule:run`).

| Scheduled job                                | When            | What it does                                             |
| -------------------------------------------- | --------------- | -------------------------------------------------------- |
| `solutions:queue-missing`                    | daily, 06:00    | queues web searches for entries without a solution       |
| `tasks:archive-finished`                     | daily, midnight | archives tasks finished more than a week ago             |
| `notes:delete-archived`                      | daily, midnight | removes notes for good a month after they were deleted   |
| `gitlab:sync-next-task`                      | every minute    | syncs one task per user to GitLab, if switched on        |
| `model:prune --model='App\Models\Recording'` | daily, midnight | deletes recordings older than a day, with any audio left |

Three commands are not scheduled; run them by hand when you need them:

| Command                       | What it does                                                                        |
| ----------------------------- | ----------------------------------------------------------------------------------- |
| `users:assign-role`           | gives a user a role, see [Roles and the timeline](#roles-and-the-timeline)          |
| `entries:translate-missing`   | queues a translation for every note and task that lacks a language                  |
| `solutions:translate-missing` | queues a translation for every solution and chat message that has only one language |

The two translation commands start paid requests with each owner's Claude API key.

Without a worker a recording stays on "Transcribing your recording" and a search stays on "Claude is searching the web". `DB_QUEUE_RETRY_AFTER` (360 in `.env.example`) must stay longer than the longest job.

## Configuration

The voice settings are in `config/voice.php`, Claude in `config/services.php`, the daily search in `config/solutions.php`, calendars in `config/calendar.php` and GitLab in `config/gitlab.php`:

| Setting                               | Default                                            | Meaning                                                    |
| ------------------------------------- | -------------------------------------------------- | ---------------------------------------------------------- |
| `FFMPEG_BINARY`                       | `ffmpeg`                                           | Absolute path to ffmpeg (required under Herd)              |
| `WHISPER_BINARY`                      | `whisper-cli`                                      | Absolute path to whisper-cli (required under Herd)         |
| `WHISPER_MODEL`                       | `storage/app/whisper/ggml-large-v3-turbo-q5_0.bin` | Path to the model file                                     |
| `WHISPER_LANGUAGE`                    | `auto`                                             | `auto`, `en`, `de`, …                                      |
| `WHISPER_TIMEOUT_SECONDS`             | `60`                                               | How long one transcription may take                        |
| `VOICE_MAX_RECORDING_SECONDS`         | `120`                                              | The browser stops a recording after this time              |
| `VOICE_MAX_UPLOAD_KILOBYTES`          | `1900`                                             | Keep below PHP's `upload_max_filesize` and `post_max_size` |
| `VOICE_SILENCE_THRESHOLD_DB`          | `-50`                                              | Quieter recordings count as silence                        |
| `keywords.important`, `keywords.task` | see `config/voice.php`                             | The spoken command phrases                                 |
| `ANTHROPIC_MODEL`                     | `claude-opus-5-5`                                  | The Claude model that writes the notes                     |
| `ANTHROPIC_TIMEOUT_SECONDS`           | `30`                                               | How long the write-up of one note may take                 |
| `ANTHROPIC_SEARCH_TIMEOUT_SECONDS`    | `240`                                              | How long one web search for a solution may take            |
| `SOLUTIONS_DAILY_ENABLED`             | `true`                                             | The daily search run, for everyone                         |
| `SOLUTIONS_DAILY_TIME`                | `06:00`                                            | When the daily search run starts                           |
| `SOLUTIONS_REQUESTS_PER_DAY`          | `50`                                               | Searches and questions one user may start by hand per day  |
| `CALENDAR_TIMEOUT_SECONDS`            | `15`                                               | How long one request to a calendar may take                |
| `GITLAB_TIMEOUT_SECONDS`              | `15`                                               | How long one request to GitLab may take                    |

**Time zone.** The app runs in `Europe/Berlin` (`config/app.php`): the schedule times, due dates and "today" are Berlin time.

The write-up of a recording uses low effort and a JSON schema for its answer; translations use medium effort and a schema; the solution search uses medium effort (low for a follow-up) and the web search tool. Every request also turns on the API's server-side fallback (beta `server-side-fallback-2026-07-01`): if a safety classifier declines a transcript on the configured model, the API answers with a recommended fallback model instead.

## Languages

The app speaks English, German and Russian, and so does every note and task.

**The interface**

- Every page carries its language as the first part of its address: `/en/notes`, `/de/notes`, `/ru/notes`. The default language has a prefix too.
- An address without a language (`/notes`, or the bare domain) is forwarded to the user's language: that of the page they came from, else the one they picked (cookie `locale`), else English, the default. The browser's language is not looked at.
- Form posts and other actions have no prefix. They answer in the language of the page they came from.
- `lang/de.json` and `lang/ru.json` hold every interface text keyed by its English wording, used by `__()` in PHP and by `t()` from `useTranslation()` in Vue. `lang/en`, `lang/de` and `lang/ru` hold the validation, auth and password messages.
- The language is switched with the picker in the top bar and below the sign-in forms.

**Notes and tasks**

- The title and text of an entry are stored once per language (`note_translations`, `task_translations`, with [astrotomic/laravel-translatable](https://github.com/Astrotomic/laravel-translatable)). The language picker only reads; it never translates.
- A recording is written in all three languages in the one request that writes it up.
- A typed or edited text is saved in the current language. The other languages are dropped and written again by Claude on the queue (`TranslateEntryJob`).
- Without a Claude API key an entry keeps the one language it was written in, and is shown in that language whatever the picker says.
- Solutions and chat messages are translated the same way.

**Adding a language:** list it in `config/translation.php` and in `config/translatable.php`, and add its `lang/` files. A test fails when a text used in the code is missing in one of the languages.

## Install as an app

NoteLoom Voice is a progressive web app: a production build (`npm run build`, without the Vite dev server) registers a service worker, and the browser offers to install the app on the home screen or the desktop. The service worker keeps only the built assets and an offline page. It never stores a page or its data, because they hold private notes, so the app shows "You are offline" without a connection.

## Profile picture

Upload a JPG, PNG or WebP picture (at most 1.9 MB) under **Settings → Profile**. It is stored on the `public` disk and shown as a round picture in the top right corner; without one the initials are shown. It needs `php artisan storage:link` and an `APP_URL` that matches the address in the browser.

## Rate limits

| Limit                  | Allows                                | Applies to                                                                                                |
| ---------------------- | ------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `notes`                | 120 requests a minute per user        | every page with entries and every note, task and recording action                                         |
| `recordings`           | 6 recordings a minute per user        | `POST /recordings`: each one runs the speech model and a paid Claude request                              |
| `solutions`            | 6 a minute and 50 a day per user      | starting a search and asking a follow-up: each one is a paid request with web searches                    |
| `calendar-connections` | 12 requests a minute per user         | connecting, testing and removing calendars                                                                |
| per route              | 6 a minute; 10 and 30 a minute        | saving the Claude key, the GitLab connection and the password; avatar uploads (10); assigning a role (30) |
| `login`, `two-factor`  | 5 attempts a minute                   | signing in, per email and address, and the two-factor code                                                |
| `passkeys`             | 10 attempts a minute                  | signing in with a passkey                                                                                 |
| `accounts`             | 5 a minute and 20 an hour per address | registering and resetting a password (each one sends a mail)                                              |

<br>
<picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/part-development-dark.svg"><source media="(prefers-color-scheme: light)" srcset=".github/readme/part-development-light.svg"><img src=".github/readme/part-development-light.svg" alt="Part 3 of 3: Development" width="100%"></picture>
<br>

## Tests and code quality

```bash
php artisan test --compact     # Pest, SQLite in memory
vendor/bin/pint                # code style
vendor/bin/phpstan analyse     # static analysis, level 7
npm run check                  # lint and format the frontend (Vite+)
npm run types:check            # vue-tsc
```

The same checks as one command: `composer ci:check` runs the frontend checks and then `composer test` (Pint in test mode, PHPStan, Pest). GitHub Actions runs `composer setup` and `composer ci:check` on every push to `main` and on every pull request. A second workflow runs `composer audit` and `npm audit` every day, and a third checks the packages a pull request adds for known vulnerabilities.

The tests replace whisper.cpp and Claude with fakes (`tests/Fakes/`) and calendar providers and GitLab with `Http::fake()`, so they need no model file, no API key and no network. They never touch the MariaDB development database.

<details>
<summary><b>Structure</b></summary>

```
app/
  Actions/Notes/        one class per thing the app does with a note (CreateNoteAction, ConvertNoteToTaskAction,
                        RestoreNoteAction, DeleteArchivedNotesAction, …)
  Actions/Tasks/        the same for tasks (CreateTaskAction, CompleteTaskAction, MoveTaskAction, ListTimelineAction,
                        ArchiveFinishedTasksAction, …)
  Actions/Entries/      what updating a note and a task share
  Actions/Translations/ queue and write the missing languages of an entry
  Actions/Users/        list users, assign a role, write the roles and permissions to the database
  Actions/Profile/      profile picture, Claude API key, daily search limit
  Actions/Recordings/   store a recording, hand it to the queue, save what was said as a note or a task
  Actions/Solutions/    request, delete, move, translate and (daily) queue solution searches
  Actions/Calendar/     connect, sync and disconnect calendars
  Actions/Gitlab/       save and remove the GitLab connection, sync the next task
  Jobs/                 ProcessRecordingJob, TranslateEntryJob, FindSolutionJob, AnswerFollowUpJob,
                        TranslateSolutionContentJob, calendar sync jobs
  Console/Commands/     the scheduled commands (routes/console.php) and users:assign-role,
                        entries:translate-missing, solutions:translate-missing
  Contracts/            EntryInterface (what a note and a task share), SpeechTranscriberInterface,
                        NoteInterpreterInterface, NoteInterpreterFactoryInterface, CalendarClientInterface,
                        CalendarClientFactoryInterface, SolutionFinderInterface, GitlabClientInterface
  Data/                 small read-only objects passed between layers (NoteData, TaskData, EntryFilters,
                        TimelineFilters, NoteDraft, …)
  Enums/                EntryKindEnum (note or task), TaskStageEnum, RoleEnum, PermissionEnum, …
  Models/               Note, Task, their translations, Solution, Recording, GitlabConnection, …;
                        Concerns/IsEntry is the code Note and Task share
  Exceptions/           what can go wrong with a recording, each with its own user message
  Http/Controllers/     Notes/, Tasks/, Recordings/, Solutions/, Calendar/, Settings/: thin controllers that validate,
                        call an action, redirect
  Http/Middleware/      SetLocale (the language of a request), security headers, light or dark
  Http/Requests/        all validation; Entries/ is what both lists share
  Http/Resources/       the shape of a note, a task, a user and the rest in the frontend
  Policies/             Note, Task, Recording, Solution and CalendarConnection policies: only the owner may touch them
  Observers/            TaskObserver queues the calendar sync, UserObserver deletes a user's solutions
  Providers/            AppServiceProvider (rate limits, the superadmin rule), VoiceServiceProvider (voice pipeline),
                        CalendarServiceProvider, GitlabServiceProvider, FortifyServiceProvider
  Services/Voice/       WhisperCppTranscriber, ClaudeNoteInterpreter, PlainNoteInterpreter, VoiceCommandDetector,
                        NoteInterpreterFactory (Claude with the user's key, or the plain transcript), the prompts
  Services/Solutions/   ClaudeSolutionFinder (web search), SolutionPrompt
  Services/Calendar/    Google, Outlook and Synology (CalDAV) clients, the .ics export
  Services/Gitlab/      GitlabClient (the GitLab API), GitlabIssueFormatter (issue and comment texts)
  Support/LocaleUrl.php the languages and how they appear in an address
routes/
  pages.php             every page, loaded under the {locale} prefix
  web.php, settings.php actions (no prefix) and the redirect for addresses without a language
  calendar.php          calendar connections and OAuth callbacks
  console.php           the schedule
lang/                   the interface texts in German and Russian, keyed by the English wording
public/                 manifest.json, sw.js, offline.html and icons/: the installable app
resources/js/
  composables/useVoiceRecorder.ts   the recorder: idle → recording → uploading → writing
  components/voice/                 the dock with its tabs and the record button, the recording panel
  components/notes/                 note card and editor, and what both kinds share: EntryCard, EntryEditor,
                                    EntrySolutions, the list header with its filters
  components/tasks/                 task card, task editor, due date chip, the board
  components/calendar/              one day of the month grid, the calendar connections
  components/timeline/              the filter bar and one task of the timeline
  lib/notes.ts, lib/tasks.ts        what the browser can do with a note or a task; lib/entries.ts patches the loaded list
  lib/serviceWorker.ts, lib/themeReveal.ts   registers the service worker; the reveal when the theme changes
  composables/useTranslation.ts     t('…') for the interface texts
  pages/notes, pages/tasks, pages/calendar, pages/timeline, pages/settings   the four tabs and the settings
```

</details>

<details>
<summary><b>Data model</b></summary>

Notes and tasks are two models and two tables.

| Table                  | Holds                                                                                                                                                                                |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `notes`                | `user_id`, `is_important`, `deleted_at` (archived)                                                                                                                                   |
| `tasks`                | the same, plus `due_date`, `started_at` (the "In progress" column), `completed_at` and `gitlab_issue_iid`                                                                            |
| `note_translations`    | `note_id`, `locale`, `title`, `content`: the title and text of a note, one row per language                                                                                          |
| `task_translations`    | the same for a task                                                                                                                                                                  |
| `solutions`            | belongs to a note or a task: `solvable_type` (`note` or `task`), `solvable_id`, `content` with its `locale`, `translations` (JSON, one text per other language) and `gitlab_note_id` |
| `solution_messages`    | the chat below a solution, each with `content`, `locale`, `translations` and its `gitlab_note_id`                                                                                    |
| `calendar_connections` | one per user and provider: OAuth app or CalDAV credentials (encrypted), `connected_at`, `last_error`                                                                                 |
| `calendar_events`      | `task_id`: the event of a task in a connected calendar                                                                                                                               |
| `gitlab_connections`   | one per user: `base_url`, `project`, `token` (encrypted), `is_enabled`, `last_synced_at`, `last_error`                                                                               |
| `recordings`           | `entry_type` and `entry_id`: the note or task a recording became; `locale` (the language while recording), `expected_kind` (what the spoken command asked for)                       |
| `users`                | besides the account: `avatar_path`, `claude_api_key` (encrypted), `daily_solution_limit`                                                                                             |
| `roles`, `permissions` | the tables of spatie/laravel-permission, written from `RoleEnum` and `PermissionEnum`                                                                                                |

- `Note` and `Task` share their code in the trait `IsEntry` and both implement `EntryInterface`. Code that works for either one, such as the solution search, depends on the interface only.
- The short names `note` and `task` in the type columns come from the morph map in `AppServiceProvider`; they are the values of `EntryKindEnum`.
- `notes` and `tasks` have no `title` or `content` column: `$entry->title` reads the current language from the translations, or the first language the entry has. Search goes through the translations.
- A note and a task can have the same ID. Wherever one of the two is meant, it is named by kind and ID.
- A note becomes a task with `POST /notes/{note}/task` (optional `due_date`), a task becomes a note with `POST /tasks/{task}/note`. The row moves to the other table and gets a new ID; its text in every language, its important mark, the day it was written and its solutions go with it. A task loses its due date, its place on the board and its calendar events when it becomes a note.

</details>

## Design

The look follows the [jlmueller portfolio](https://www.jlmueller.de): ink on an off-white canvas, white fields, grey hairlines, square corners, and red only as the ✦ mark on what is active. What is important carries a pulsing orange dot. Type is Libre Caslon Text for display, Tenor Sans for titles and labels, Nunito Sans for text. The busy indicator is the portfolio's thinking orb, and it changes with the work: listening, sending, writing. On a desktop, switching between light and dark lets the new colours grow as a circle from the button (not with reduced motion). The logo is Caslon's opening quotation mark, a spoken thought, with the red ✦ where the words begin. The tokens live in `resources/css/app.css`.

## Tech stack

<p align="center">
  <picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/stack-dark.svg"><source media="(prefers-color-scheme: light)" srcset=".github/readme/stack-light.svg"><img src=".github/readme/stack-light.svg" alt="Laravel 13, Inertia 3, Vue 3, TypeScript, Tailwind CSS 4, Pest, PHPStan, ffmpeg, whisper.cpp, Claude" width="100%"></picture>
</p>

| Layer    | Tools                                                                                                                                                               |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Backend  | PHP 8.6, Laravel 13, Fortify (sign-in, 2FA, passkeys), Anthropic PHP SDK, spatie/laravel-permission (roles), astrotomic/laravel-translatable (entries per language) |
| Frontend | Inertia 3, Vue 3, TypeScript, Tailwind CSS 4, reka-ui, Wayfinder (typed routes)                                                                                     |
| Speech   | ffmpeg, whisper.cpp with `large-v3-turbo`                                                                                                                           |
| Data     | MariaDB 11.8, the database queue, database sessions and cache                                                                                                       |
| Tooling  | Vite+ (build, lint, format), Pest 5, PHPStan / Larastan, Pint, Laravel Boost, Pail                                                                                  |

## License

NoteLoom Voice is **source-available, not open source**: free to use, change and share for any **noncommercial** purpose under the [PolyForm Noncommercial License 1.0.0](LICENSE.md).

- **Free:** every purpose the license permits, such as personal study, hobby projects and development without any anticipated commercial application, and use by the noncommercial organizations it names.
- **Not included:** every other use, even if no money changes hands for the software itself. Examples: using it inside a business, for freelance or paid work, evaluating or developing it for a company, or offering it as a paid service. This needs a separate written license from Jan-Lukas Müller, who can be reached through the GitHub profile that publishes the original repository.

If you pass the software on, include the license or its URL, and the `Required Notice:` line. [NOTICE.md](NOTICE.md) has that line and lists the third-party parts, which keep their own licenses. This section is only a summary; the license text decides.

NoteLoom Voice is an independent project. It is not affiliated with, sponsored by or endorsed by Anthropic, GitLab, Google, Microsoft or Synology; their names and marks belong to their owners and only say what the app connects to.

<br>
<a href="https://www.jlmueller.de"><picture><source media="(prefers-color-scheme: dark)" srcset=".github/readme/signature-dark.svg"><source media="(prefers-color-scheme: light)" srcset=".github/readme/signature-light.svg"><img src=".github/readme/signature-light.svg" alt="Designed and built by jlmueller: www.jlmueller.de" width="100%"></picture></a>
