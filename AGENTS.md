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
