# Rules for this repository

- Read `README.md` first.
- No real relatives' names, lists, photos or spellings in code, tests, commits or issues. Use the invented family in `database/demo`.
- Call the family "Banu Ladan" only, through `config('family.name')`. Another family may adopt this code later, so nothing in it may depend on this one.
- Never favour one house of the family on a shared page.
- Every text on a page goes through `__()` and needs an entry in `lang/ha.json` and `lang/ha-Arab.json`.
- Use logical spacing classes (`ms-`, `me-`, `text-start`) so pages also work from right to left.
- Change people, links and marriages through their models, so that the history is written.
- Run `php artisan test` and `./vendor/bin/pint` before committing.
- Anything an administrator may want to change belongs on a page under `/admin`, through `App\Support\Settings`, not only in a config file.
- Migrations only add. The update page can go back to the version before, and that version must still work.
- `App\Support\Swap` runs while the code on the disk changes, so it may use nothing but PHP's own functions.
- Links open the next page without loading the whole site (`resources/js/app.js`), so they need nothing special. Clean up in `destroy()` what an Alpine part starts, write `x-on:livewire:...` in views, and put `data-whole` on a page that must not be left that way.

## Working together

More than one person works here, each with their own Claude.

- Run `git fetch` and start each piece of work on a new branch from the newest `master`. Open a pull request, and do not push to `master` unless the owner of the repository told you to.
- The owner merges, one pull request at a time. Bring the newest `master` into your branch first and wait for the tests.
- Every push to `master` that passes the tests becomes a release. It goes live only when an administrator presses the button on the update page.
- One change per pull request. Say in it which part of the site it touches.
- In `lang/*.json`, `README.md`, `routes/web.php`, `app/Support/HowTo.php` and `app/Support/Settings.php`, keep both sides when they clash, and check that the JSON is still valid.
- Never edit a migration that has been released. Add a new one with a later date.
- Pictures in `public/guide` cannot be merged. Take them again with `bash deploy/pictures/take.sh`.
- The live site is on shared hosting: no background workers, cron at most every five minutes, few emails an hour, no large uploads, no long requests.
