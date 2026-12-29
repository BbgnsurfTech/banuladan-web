# Rules for this repository

- Read `README.md` first.
- No real relatives' names, lists, photos or spellings in code, tests, commits or issues. Use the invented family in `database/demo`.
- Call the family "Banu Ladan" only, through `config('family.name')`. Another family may adopt this code later, so nothing in it may depend on this one.
- Never favour one house of the family on a shared page.
- Every text on a page goes through `__()` and needs an entry in `lang/ha.json` and `lang/ha-Arab.json`.
- Use logical spacing classes (`ms-`, `me-`, `text-start`) so pages also work from right to left.
- Change people, links and marriages through their models, so that the history is written.
- Run `php artisan test` and `./vendor/bin/pint` before committing.
