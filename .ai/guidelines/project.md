# noteloom-voice Project Environment

## Local Development

- **URL:** `https://noteloom-voice.test`. Always use this URL, both in the browser and in browser tools. Herd serves it over TLS.
- **PHP:** the site is isolated to PHP 8.6 in Herd. Use `herd php` and `herd composer` in the terminal, not plain `php` and `composer`.
- **Database:** MariaDB 11.8 in the Docker container `maria_noteloom_voice_local` (`127.0.0.1:3308`, database `noteloom_voice_local`). Treat it as holding real data: never run `migrate:fresh`, `db:wipe` or a seeder against it without asking. A new table gets its own `create` migration and `herd php artisan migrate`; an edited `create` migration only applies with `migrate:fresh --seed`, so ask first. Migrations must run on both MariaDB and SQLite: MariaDB commits at every schema change, so wrap schema changes in a transaction on SQLite only.
- **Tests:** Pest on SQLite in memory (`phpunit.xml`). The tests never touch the development database, never run ffmpeg or whisper.cpp, and never call the Claude API.
- **Demo accounts:** one per role, all with the password `password`, created by the seeder (`UserSeeder`, which refuses to run in production): `demo@noteloom.test` (superadmin), `manager@noteloom.test` (manager) and `team@noteloom.test` (business user), each with their own tasks. `DatabaseSeeder` keeps model events on: without them no title or text is stored.

## Voice Pipeline

- A recording is transcribed on this machine: `ffmpeg` converts it, `whisper-cli` (whisper.cpp) turns it into text. Both paths and the model file are set in `.env` and `config/voice.php`.
- Claude then writes the title and text and works out a spoken due date (`ClaudeNoteInterpreter`). It is the only class that talks to the Claude API. Every user saves their own Claude API key in the profile (`users.claude_api_key`, encrypted, hidden). `NoteInterpreterFactory` builds the interpreter per user; without a key the `PlainNoteInterpreter` saves the raw transcript. There is no API key in `.env`.
- Notes and tasks are two models and two tables (`Note` / `notes`, `Task` / `tasks`). What they share is the trait `App\Models\Concerns\IsEntry` and the contract `EntryInterface`; code for "a note or a task" (solutions, recordings) depends on the interface, never on a type check. `EntryKindEnum` (`note`, `task`) names the kind and is the morph alias. A note and a task can share an ID: name an entry by kind and ID. Actions, requests and controllers are split into `Notes/` and `Tasks/`; `ConvertNoteToTaskAction` and `ConvertTaskToNoteAction` move a row to the other table (`POST notes/{note}/task`, `POST tasks/{task}/note`). In the browser: `NoteCard` / `TaskCard` on the shared `EntryCard`, `NoteEditor` / `TaskEditor` on the shared `EntryEditor`.
- The spoken commands ("important", "wichtig", "важно", "high priority" mark a note; the whole word "task", "Aufgabe", "задача" or "задачу" makes it a task) are matched by `VoiceCommandDetector` from the phrases in `config/voice.php`. Claude never decides them.
- External services stay behind the interfaces in `app/Contracts/` and are bound in `VoiceServiceProvider`. Tests bind the fakes in `tests/Fakes/`.

## Queue

- Slow work never runs in a request: transcription and the write-up (`ProcessRecordingJob`) and web searches for solutions (`FindSolutionJob`) run on the queue. The endpoints answer with JSON (202) and the browser polls (`resources/js/lib/http.ts`, `useVoiceRecorder`, `useSolutions`). A worker must run: `herd php artisan queue:work --timeout=320`.
- Calendar sync (`app/Services/Calendar/`, `app/Actions/Calendar/`, `routes/calendar.php`) also runs on the queue: `TaskObserver` queues `SyncTaskToCalendarJob` / `RemoveCalendarEventJob` for tasks with a due date. Providers sit behind `CalendarClientInterface`; tests use `Http::fake()` only.
- A solution belongs to a note or a task (`solutions.solvable_type` / `solvable_id`, morph map `note` / `task`), and each has at most one. The routes are `notes/{note}/solutions` and `tasks/{task}/solutions`, both served by `SolutionController` through `EntryRequest::entry()`. The morph columns have no foreign key: `IsEntry` deletes the solutions with their entry and `UserObserver` with their user. After the first search the user chats on: each question and answer is a `solution_messages` row (`AskFollowUpAction`, `AnswerFollowUpJob`). `ClaudeSolutionFinder` is the only class that uses the web search tool; every call is billed to the user's own key, so never trigger one in a check without asking. The daily run is `solutions:queue-missing`, limited per user by `users.daily_solution_limit`.

## Languages

- The app speaks English, German and Russian (`en`, `de`, `ru`). Pages live in `routes/pages.php` under the `{locale}` prefix (`/en/notes`, `/de/notes`, `/ru/notes`). Actions (POST, PUT, PATCH, DELETE) have no prefix and go in `routes/web.php` or `routes/settings.php`.
- Every user-visible text is written in English and wrapped: `__('…')` in PHP, `t('…')` from `useTranslation()` in Vue, always with a literal string. Add its German and Russian wording to `lang/de.json` and `lang/ru.json`. `LocaleTest` fails when one is missing. The app has no plural forms: write Russian counts so they fit every number ("Заметок: :count").
- Build page links with the Wayfinder helpers or `route()`; both fill in the current locale.
- The title and text of a note or task are kept once per language (`astrotomic/laravel-translatable`, tables `note_translations` / `task_translations`, locales in `config/translatable.php`, equal to the keys of `translation.supported_locales`). `$entry->title` reads the current locale, or the first language the entry has. Never query `title` or `content` on `notes` / `tasks`: those columns are gone; search goes through `whereHas('translations')`.
- Claude writes a recording in every language in the same write-up call (`NoteDraft::$texts`), so the language picker only reads; it never translates. Typed or edited text is saved in the current locale; a changed text drops the other languages and `TranslateEntryJob` (`QueueEntryTranslationAction`, `NoteInterpreterInterface::translateText()`) lets Claude write them anew. Without an API key an entry keeps the one language it was written in. `entries:translate-missing` translates old entries and is billed to each owner's key: never run it without asking.
- A title-only change does not touch the entry's own row: `IsEntry` bumps `updated_at` and `isSavingChanges()` tells observers. `TaskObserver` listens on `saved`, which runs after the translations are stored. Creating with `withoutEvents()` or `saveQuietly()` stores no title or text.

## Lists

- Notes and Tasks load page by page with `Inertia::scroll` and `<InfiniteScroll>`; both call their list `entries`.
- Both lists share their filters: `IndexEntriesRequest` → `EntryFilters` → the `filteredBy` scope of the trait `IsEntry` (search, important, created day in the browser's time zone, has a found solution). In the browser they are `useEntryFilters` and `ListHeader.vue` / `EntryFilters.vue`; the filters live in the address.
- From 1024px the Tasks tab is `TaskBoard.vue` (To do, In progress, Done; `TaskStageEnum`, `MoveTaskAction`, `tasks.started_at`). Its column names are teleported into the fixed head of the page. Smaller screens keep the list by priority.
- A new entry pulses once in green: the server flashes `createdEntry` (`{kind, id}`), `useHighlightedEntry` passes it to the card of that kind. A change to one entry uses `changingEntries()` from `resources/js/lib/entries.ts` (called by `lib/notes.ts` and `lib/tasks.ts`), so the loaded list is patched in place and not reloaded.

## Roles

- Roles and permissions use `spatie/laravel-permission`. `RoleEnum` (`superadmin`, `manager`, `business_user`) and `PermissionEnum` are the only source: `RoleEnum::permissions()` says what each role grants, `SyncRolesAction` writes both to the database (called by the migration `create_roles_and_permissions`; call it from a new migration after changing the enums). Each user holds one role (`$user->assigned_role`, not `role`: that name is spatie's scope; `AssignRoleAction`); a new account starts as `RoleEnum::default()`; the seeder creates one demo account per role.
- A superadmin passes every check: `Gate::before` in `AppServiceProvider` (`$user->is_superadmin`). Everyone else goes through the policies and permissions, checked on routes with `can:` and a `PermissionEnum` value. `HandleInertiaRequests` shares `auth.can` for the navigation only.
- Managers and superadmins see the Timeline tab (`TimelineController`, `ListTimelineAction`): every user's tasks due in four weeks, one lane per user. Its filters (people, important, still due) live in the address like the lists': `IndexTimelineRequest` → `TimelineFilters` → `ListTimelineAction`, in the browser `TimelineFilterBar.vue`; changing the weeks keeps them. The superadmin assigns roles under Settings → Users and reads Settings → Roles. Nobody changes their own role, so a superadmin always remains. A freshly migrated database has the roles but no superadmin: seed the demo accounts, or register and run `herd php artisan users:assign-role {email} superadmin`.

## Design

- The palette, the three typefaces and the square corners come from the portfolio and live as tokens in `resources/css/app.css`. Red (`signal`) is punctuation only: the ✦ on what is active. What is important carries an orange dot (`ImportantDot.vue`), pulsing on note and task cards. The active tab and the current language are marked by the ✦ alone, in a slot that is always reserved so labels never move.
- The busy indicator is `ThinkingOrb.vue`. Do not add another spinner.
- The app is a PWA: `public/manifest.json`, `public/sw.js` (registered by `lib/serviceWorker.ts` in a build only) and `public/offline.html`. The service worker caches only `/build/assets/` and the offline page, never a page or Inertia data: they hold private notes. Bump its `VERSION` when you change what it caches. The logo is Caslon's opening quotation mark, a spoken thought, with the red ✦ where the words begin; it is drawn from the outlines of Libre Caslon, the app's display face. `public/icons/logo.svg` is the master; `favicon.ico` holds a 16 px version hinted pixel by pixel plus 32 and 48 px, so there is no SVG favicon.
- Below 1024px the app is a phone layout with the dock fixed at the bottom. Below `sm` (640px) its tabs show icons and keep their labels for screen readers (`DockTab.vue`). From `lg` the dark top bar (65px, sticky) holds tabs, record button, language picker, light/dark switch and account menu, and the head of a list page (`ListHeader.vue`) sticks below it.
- Colour with a meaning on task cards: a pale red tint for an open task due today or overdue, pale yellow for one due within three days, one green pulse for a new entry.

## Commands

| Task                                                  | Command                                   |
| ----------------------------------------------------- | ----------------------------------------- |
| Dev servers (queue, logs, Vite)                       | `composer run dev`                        |
| Tests                                                 | `herd php artisan test --compact`         |
| Format PHP                                            | `herd php vendor/bin/pint --dirty`        |
| Static analysis                                       | `herd php vendor/bin/phpstan analyse`     |
| Lint, format and type-check the frontend              | `npm run check` and `npm run types:check` |
| Apply new migrations (keeps the data)                 | `herd php artisan migrate`                |
| Refresh AI guidelines after editing `.ai/guidelines/` | `herd php artisan boost:update`           |

The project-specific guidelines live in `.ai/guidelines/`. Edit those files, never the generated `AGENTS.md`, and then run `herd php artisan boost:update`.

- Deleting a note or task is a soft delete (`SoftDeletes` on both models): it moves to the archive page in the settings. From there it can be restored (`RestoreNoteAction`, `RestoreTaskAction`, `POST notes/{note}/restoration` and `tasks/{task}/restoration` with `withTrashed()`); a finished task comes back reopened, or the nightly clean-up would archive it again. `forceDelete()` is only for conversions and for the monthly clean-up of archived notes. Solutions are deleted only with a force delete (see `IsEntry`).
- GitLab sync (`app/Actions/Gitlab/`, `app/Services/Gitlab/`): the scheduled command `gitlab:sync-next-task` runs every minute and writes one task per user as an issue into the project of the user's `GitlabConnection` (profile settings, token encrypted and hidden, `is_enabled` is the switch), with the found solution and the chat as comments. `GitlabClient` is the only class that talks to GitLab, behind `GitlabClientInterface`. It must stay idempotent: remote IDs are stored (`tasks.gitlab_issue_iid`, `solutions.gitlab_note_id`, `solution_messages.gitlab_note_id`) and every issue and comment carries a hidden marker (`<!-- noteloom-task:ID -->`) that is looked up before anything is created. Store those IDs without model events (`TaskObserver` would queue a calendar sync). Tests use `Tests\Fakes\FakeGitlabServer` on `Http::fake()`; never call a real GitLab.
