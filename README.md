# Banu Ladan

The private family record and platform of the Banu Ladan family, built with Laravel 13, Livewire 4 and Tailwind 4.

This repository holds code only. **Never commit relatives' names, lists, photos or spellings.** CSV and Excel files are ignored on purpose, except the invented family in `database/demo`.

## Run it on a Mac

You need PHP 8.3 or newer with Composer ([Laravel Herd](https://herd.laravel.com) has both) and Node 22 or newer.

```sh
git clone https://github.com/BbgnsurfTech/banuladan-web.git
cd banuladan-web
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open http://localhost:8000 and sign in with `admin@example.com` and the password `password`. The 68 people you see are invented. The seeder refuses to run on a live system.

## Commands

| Command | What it does |
| --- | --- |
| `php artisan family:import file.csv --check` | Checks a family list and writes nothing |
| `php artisan family:import file.csv` | Adds people who are not recorded yet, and lists those who differ |
| `php artisan family:import file.csv --update` | Also changes people already recorded. Old values stay in the history |
| `php artisan family:import-spellings file.csv --checked` | Loads Ajami spellings (`word`, `ajami`) that a reader has checked |
| `php artisan family:user` | Creates a login. Public registration is off |
| `php artisan test` | Runs the tests |

To load the real list later, run `php artisan migrate:fresh` first so the invented family is gone. That empties the database. Keep the list outside this folder.

### Columns of a family list

Only `record_id` and `name` are required. The others are `sex` (m, f or empty), `parent_id`, `other_parent_id`, `linked_spouse_ids`, `confirmed_spouse_ids`, `marked_late` (yes), `unnamed_children_count`, `as_written`, `other_spelling`, `husband_as_written`, `children_as_written`, `possible_duplicate_of` and `source`. Several ids in one cell are separated by spaces. If anything in the file is wrong, nothing is imported.

## How the record works

- A **person** is not a login. A user belongs to at most one person, through `users.person_id`.
- `record_no` is the family's own number for a person. Relatives' answers refer to it, so it never changes.
- Parents and marriages are links of their own, so one child can belong to two houses.
- Nobody is assumed to be living or late: `living_status` starts as `unknown`.
- `citations` say where each record came from. `change_log` keeps every old value and cannot be edited through the models.
- Relationships are calculated and never typed in (stage 2).

## Languages

English, Hausa (`ha`) and Ajami (`ha-Arab`, right to left). Texts are in `lang/ha.json`, `lang/ha-Arab.json` and the folders beside them. A test fails when a text on a page has no translation. The Hausa and Ajami still need checking by a family speaker.

## Database

SQLite is enough on your own computer. Use PostgreSQL for the pilot and the live system: set `DB_CONNECTION=pgsql` and the other `DB_` values in `.env`.

## Stages

1. **Foundation** (this version): database, sign-in, three languages, import, searchable names.
2. Tree and accounts: claiming, profiles, privacy, relationships, corrections, custodians.
3. Pilot with one house.
4. Public website, then the skills directory.
5. Family life: announcements, events, photos, messages.
6. Flutter app.
