# Banu Ladan

The family record and platform of the Banu Ladan family, built with Laravel 13, Livewire 4 and Tailwind 4.

This repository is public and holds code only. The family's own record is private and lives only in the live database. **Never commit relatives' names, lists, photos or spellings.** CSV and Excel files are ignored on purpose, except the invented family in `database/demo`.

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
| `php artisan family:front-page file.json` | Loads the family's own words for the front page |
| `php artisan family:import-spellings file.csv --checked` | Loads Ajami spellings (`word`, `ajami`) that a reader has checked |
| `php artisan family:user` | Creates a login that is let in at once, for the first administrator. Everyone else asks to join on the site |
| `php artisan family:backup` | Copies the whole record into `storage/app/private/backups` |
| `php artisan family:restore file.zip` | Puts a backup back, after copying what is there now |
| `php artisan test` | Runs the tests |

To load the real list later, run `php artisan migrate:fresh` first so the invented family is gone. That empties the database. Keep the list outside this folder.

### Columns of a family list

Only `record_id` and `name` are required. The others are `sex` (m, f or empty), `parent_id`, `other_parent_id`, `linked_spouse_ids`, `confirmed_spouse_ids`, `marked_late` (yes), `unnamed_children_count`, `as_written`, `other_spelling`, `husband_as_written`, `children_as_written`, `possible_duplicate_of` and `source`. Several ids in one cell are separated by spaces. If anything in the file is wrong, nothing is imported.

To mark many people as men or women later, use Administration, Men and women, with a file that has `record_no`, `name` and `sex`. It fills in only people who are not marked yet. With the old value in an extra column `sex_was` it also corrects a mark that nobody changed by hand. Each list can be taken back on the same page.

The front page shows one tower for each child of the founder, worked out from the record. Visitors see no names on the towers unless the family chooses otherwise. The family's own title and story go in a JSON file, which stays out of the code. Every text has `en`, and may have `ha` and `ha-Arab`:

```json
{
    "founder": 1,
    "show_branch_names": false,
    "title": {"en": "One family, three branches"},
    "story": [{"title": {"en": "The first house"}, "text": {"en": "How it began."}}]
}
```

`founder` is a `record_id`. The other texts are `intro`, `caption`, `story_title`, `story_intro`, `choose_intro` and `count_note`. All of it is optional. A branch whose head is recorded as living never shows a name to visitors.

## How the record works

- A **person** is not a login. A user belongs to at most one person, through `users.person_id`.
- `record_no` is the family's own number for a person. Relatives' answers refer to it, so it never changes.
- Parents and marriages are links of their own, so one child can belong to two houses.
- Nobody is assumed to be living or late: `living_status` starts as `unknown`.
- `citations` say where each record came from. `change_log` keeps every old value and cannot be edited through the models.
- Relationships are calculated from parents and marriages (`app/Support/Kinship.php`) and never typed in.

## Accounts and who may do what

- Someone asks to join at `/join`, or opens an invitation made on a relative's page. They see no names until a custodian has matched them with a person and they have confirmed their email.
- A **custodian** decides for one or more houses, an **elder** for every house, and an **administrator** also chooses who does what (`/access`).
- Members suggest corrections. Nothing changes until someone who may decide accepts it, and nobody accepts their own.
- Phone, email, town, address, birth date and "about me" are seen only by their owner until the owner chooses close family or all members. A person can also hide their name.
- Accounts are for people aged 18 or over.

## Languages

English, Hausa (`ha`) and Ajami (`ha-Arab`, right to left). Texts are in `lang/ha.json`, `lang/ha-Arab.json` and the folders beside them. A test fails when a text on a page has no translation. The Hausa and Ajami still need checking by a family speaker.

## Logo

The family's logo is in `public/brand` and `public/favicon.ico`. Another family replaces those files, keeping their names and sizes. `logo-mail.png` is the one in emails, and `logo-medium.webp` is `logo.webp` at 480 pixels, for phones.

## Database

SQLite is enough on your own computer. The live site uses MariaDB, and GitHub runs the tests on both.

## Going live

Every push to `master` is tested on GitHub. If the tests pass, the new version is sent to the hosting account and switched on. The database is copied first, and the site returns to the version before by itself if the new one does not answer.

Once, on your own computer, after switching on SSH, choosing PHP 8.3 or newer, and making a database and a mailbox in cPanel:

```sh
bash deploy/setup.sh
```

It connects with an SSH key only. It makes the key, shows you where to add the public half in cPanel, writes the settings file on the hosting account and gives GitHub the five secrets it needs. Then open **Actions**, **Test and deploy**, **Run workflow**:

| Choice | What it does |
| --- | --- |
| Update the site | Sends the newest version |
| Put the site on the domain | Shows the site at the domain. The old web folder is kept beside it |
| Go back to the version before | Returns to the previous version. The database stays as it is |

To make the first administrator, sign in with the `ssh` command that the script prints at the end, and run `cd "$(cat ~/family-site/current)" && php artisan family:user`. Choose the role `admin`.

## Stages

1. Foundation (built): database, sign-in, three languages, import, searchable names.
2. **Tree and accounts** (this version): claiming, profiles, privacy, relationships, corrections, custodians.
3. Pilot with one house.
4. Public website, then the skills directory.
5. Family life: announcements, events, photos, messages.
6. Flutter app.

## Administration on the site

An administrator finds everything under **Administration** (`/admin`): access and custodians, joining and privacy, the name and language, the parts of the site, the words for relatives, the front page, email, notifications, the AI key, importing a list, backups and updates. What is saved there takes the place of `.env` and the config files (`app/Support/Settings.php` lists the settings, `app/Support/AdminPages.php` the pages and their groups). The mail password and the AI key are stored encrypted with `APP_KEY`, so they have to be typed again on a server with another key.

Members can advertise what they sell or do in the family market (`/market`): `Shop`, `Ware` and `ShopQuestion`. Only members see it, nothing is ordered or paid there, and an administrator can switch it off under Parts of the site. Local phone numbers get the country code from Name and language.

Besides adverts the market has three parts that use what only a family knows. Members ask the whole family for something at `/market/wanted` (`Want`), and relatives make offers (`WantOffer`) that only the two of them read, not even a custodian. `Matches` finds the sellers and skills that fit by the words alone, without an AI, and sellers that fit get a notification on their phones. Relatives buy together at `/market/together` (`JointBuy`, `JointShare`): the site counts who takes how much and holds no money, and once somebody has joined, the price and the amount stay. A member recommends a seller with their name (`Praise`), and `User::kinTo()` and `closeTo()` tell each reader what they call that person. There are no stars and no bad marks on purpose. Both follow the rules for hidden names, so use them wherever a relationship is shown. An administrator can switch the first two off under Parts of the site.

The site can be installed on a phone like an app (`PhoneController`, `<x-install>`). The phone stores only the page that says there is no internet, never a page with names. Its pictures are `public/brand/app-*.png`.

On a screen narrower than 64rem the site looks like an app, the same in the browser and when it was installed. The class `app` stands on `<html>`, and views use the variant `app:`. The rest is under "On a phone" in `app.css`. `<x-app-bar>` is the bar at the top with the arrow back, `<x-app-tabs>` the one at the bottom, which goes up to 78rem so that a tablet held sideways has it too, and `Pages` says which pages stand where. `/home` and `/more` (`StartController`) are linked only from these bars. The front page is for visitors: the installed app, and a member in the browser of a phone, are sent on to `/home`. The menu, the bars and the offer to install stay in place when the next page opens: `app.js` keeps what is marked `data-stays` and changes only what differs in the next page, so a new part that looks the same on every page can be marked the same way.

The pages before someone is let in (sign in, join, invitation, forgotten password, second step, waiting) share `<x-gate>`. On a phone the form stands on a wall with pinnacles, and the styles are under `.gate` in `app.css`. `/join` is one form that a phone shows in three steps (`joinSteps` in `app.js`), and a wider screen on one page. Signing out leads to the sign-in page, which says so.

Pictures of members, posts and the market go through `App\Support\Pictures`. `of($person)` gives the address of a small face, or nothing when this reader may not see it, with one query for a whole page. Small copies (`Pictures::SIZES`) are drawn when someone first asks for them and stand in `storage/framework/pictures`, outside the backups. `PictureController` checks the reader before it sends any size. The browser keeps a small copy for a week, which is safe because a new picture has a new name, and signing out empties it. An `<img>` with the class `shimmer` shows a moving light until it is there; give it a size of its own, for example with `Pictures::shape()`.

A form that takes a file uses `<x-file>` and `<x-send>` inside `x-data="upload('file')"`. It shows how much of the file has been sent, and a press on the button before the file has arrived is kept and carried out afterwards. A plain `wire:loading` without `wire:target` would switch the button off during the whole upload.

A family book is fetched by the page and then offered to keep (`<x-book-links>`, `book` in `app.js`), because an installed iPhone app would open the file with no way back. An iPhone gets its share window with “Save to Files”. Other devices ask for a place when the browser can (`showSaveFilePicker`), and otherwise use the downloads. The book is only in the memory of the open page and is never stored by the site on the phone. Without JavaScript the links still download it. A paid book belongs to the account, so `/books` stands in the menu of the reader and under More, and `<x-my-book>` leads there from the home of the app, My page and Branches.

My page (`/me`, `MyPage`) is a list of rows, and each opens a page of its own (`/me/about`, `/me/work` and so on, in `livewire/my-page`). `MyPage::groups()` says which rows there are and what stands below each, such as whether something is on. Add a new choice of a member there as a row, not as another card.

Long forms save themselves as a draft while someone types (`KeepsDraft`, `<x-draft>`, table `drafts`). Only the writer sees it, on My page. A draft that is not touched for 90 days is deleted. A visitor who asks to join keeps it in their session, without the password.

Members write their own work, education and skills on My page (`MyWork`, `Talent`), and find each other by them at `/skills`. Each entry has its own audience, and `Talent::seenBy()` is the one place that decides who reads it. An administrator can switch it off under Parts of the site.

Every page is built from the same few parts in `app.css`, so use them before you write new classes. `<x-hero>` (or `.hero`) is the coloured top with the name of the page. `.card` and `.panel` hold something, `.surface` is a card that opens when pressed, `.rows` with `<x-app-row>` a list of links, `.option` and `.segments` choose one of several, `.back` is the way back, and `<x-empty>` stands where a list has nothing in it. The page itself has the colour `canvas`, and what lies on it the colour `page`.

The tree (`/tree`, `FamilyTree`) opens one path of names, a generation at a time. On a wide screen each generation is a column (`<x-node>`), and on a phone a row of faces that slides sideways (`<x-tree-face>`). Both show `<x-avatar>`: the picture when this reader may see it (`Pictures::of`), and otherwise a drawn man, woman or plain figure. A hidden name always gets the plain figure.

The family at a glance (`/tree/whole`, `ShowWholeTree`, `resources/js/whole-tree.js`) draws someone and all their descendants on one canvas, to zoom in and out. The same drawing becomes a picture (PNG) or a PDF in the browser of the reader, so the server does no work for it and keeps nothing. `WholeTree` gives the names. Because such a file gets passed on, a hidden name is hidden in it for every reader, as in the book, and photographs of members are never in it. From the tree it shows only the line that is open there (`line`), from the first ancestor down to the chosen person, with that person's brothers, sisters and descendants. `from` shows one person's family. Everyone is drawn once, and a number beside someone counts children who stand elsewhere or were left out. A picture holds 16 million pixels, which is all an iPhone can draw: names stay easy to read for some hundreds of people, and for more the page advises fewer generations, one person's family or the PDF, which has more pixels and takes the smallest paper from A4 to A0 on which names can be read. An administrator can switch saving and sharing off under Parts of the site (`family.tree_export`). `keep-file.js` hands the file over, for the book too.

`Kinship::through()` says whether someone belongs to the family through the father or through the mother, for the mark in the tree, the line on a person's page and the filter on Names. It works this out from the recorded parents and never guesses: without a recorded father it says so. A daughter's descendants keep the label. Custodians fill in a missing father for all children of one mother at `/fathers`. An administrator can switch the label off under Parts of the site. It describes the line only, so never use it to decide what someone may do.

The records office (`/records`) holds the questions that the record cannot answer itself: `RecordQuestion` and `RecordAnswer`. Members answer, and those who decide on the record read the answers and settle the question. A list of questions comes in as a private CSV under Administration (`QuestionList`), with record numbers in braces in place of names, so no names are in the code and hidden names stay hidden.

Members ask about the family in their own words at `/ask`, once an administrator has connected an AI service. Towards members the helper has a name (`FAMILY_HELPER`, or Administration, AI help). A text that uses it takes `['helper' => Assistant::name()]`, and the page where someone first meets the helper also says that it is an AI. The AI only says what it wants to look up (`Answerer`). The site looks it up (`Lookup`) and works out every relationship itself, so any service will do and a hidden name never leaves the site. Keep contact details, dates and who is living out of `Lookup`. Each message to the AI is a request of its own (`Ask::step`), so the page can say what was found, no request runs long, and nothing depends on a host that lets a page stream. Members can also speak a question: the browser records it like a suggestion (`dictation` in `app.js`), `SpokenQuestion` lets the AI write it down, the sound is deleted before the AI is asked, and the member reads the words before sending them. Conversations are kept for the member alone (`Talk`, `TalkTurn`), for the days that an administrator chose. When a member asks the same question again, the earlier answer opens and the AI is not called, unless the record of someone in it changed since (`TalkTurn::outdated`). An answer with a name that was hidden later is not shown or sent to the AI any more, so give every new kind of look-up its people through `Lookup::name`.

The same chat opens over any other page from the round button with the helper's face (`<x-helper>`, `helper` in `app.js`). `Answerer::beside()` says who sees the button, and an administrator can switch it off under AI help. The button and its window are kept with `@persist` when the next page opens, so the conversation goes on while the reader looks at someone in the answer. The chat is the component `Ask` with `panel`, fetched when the window is first opened. `<x-helper-face>` is a drawn machine on purpose: nobody should take it for a relative.

A member can add a whole family list from a paper or a message (`/list`, `ReadList`). The AI only copies the names into rows (`NameList::read`). The site compares them with the record and points out names and numbers that are there twice (`NameList::check`), the member decides about each of those, and the rest goes to a custodian as one suggestion of the kind `list`. The photograph is sent to the AI and not kept.

Family life (`/news`) holds announcements, gatherings and old photographs: `Post`, `PostComment` and `PostReply`. A member writes for the whole family or for one house of their own line, and only that house reads the second kind. The AI can write a first version from the facts (`Announcer`), which the member corrects before sharing. Custodians can take something down, and an administrator can switch the whole part off under Parts of the site.

Every branch and every house inside it has the same page (`/branches`, `Branches` and `ShowBranch`): its children, its custodians, its news and its recordings. The branches are listed by name, and nothing marks the one of the reader.

The voices of the elders (`/voices`) are `Recording` rows with a sound file in private storage. A recording says who agreed and who may listen, and `Recording::heardBy()` is the one place that decides who hears it. The sound arrives in parts of 512 KB through `VoiceController::part()`, already while someone records, because shared hosting refuses large uploads. The largest size and the space for all recordings are under Parts of the site. Automatic backups leave the sound files out.

Members suggest what the site should do at `/suggestions` (`Ideas`), by typing or speaking. A browser turns speech into a small WAV and sends it in pieces like a recording, `IdeaHelp` lets the AI write it down, and the sound is deleted before the AI is asked. The member reads the words and sends them. Speaking needs a service that takes sound: Gemini, OpenRouter with a model that hears, or OpenAI, but not Anthropic (`Assistant::hears`). Others can want the same, and administrators answer and mark it as planned or done.

Everyone says whether they have work when they join (`Employment`, kept in `profiles.employment`), and older members are asked once at the top of a page (`Question`, which shows one short question at a time). Custodians see the answers of their houses at `/employment` (`WhoWorks`), elders and administrators see all of them, and other members only what someone shared on My page (`Profile::employmentFor`). A switch in the site settings turns it off.

The AI helps in the directory of skills in two ways (`SkillHelp`): it turns a need into words that the site looks up, and what a member tells into entries that the member checks. It is never told about any member.

A house can be downloaded as a book to print (`/branches/{record}/book`, `App\Support\Report\Book`). It numbers everyone from the head of the house down. It is made like a yearbook (`Report\Book`, `BookSummary` for the numbers and for what looks wrong, `BookArt` for the drawings): a cover, the history, the house in numbers, a tree with one leaf for each person, faces, a chapter for each child, and all names. A hidden name stays hidden in it for every reader, because paper gets passed on. A member's picture and a few words are printed unless the member says no (`profiles.in_book` is false), whoever may see the picture on the site. The site tells each member with a picture so once, with a button to leave it out. After the cover comes the history of the family in every language that has a text (`App\Support\History`). That text names real people, so an administrator brings it in at `/admin/history` and it stays in private storage.

A book opens once it is paid (`BookOrder`). The prices for the whole family, a branch and a house are set at `/admin/books`, and 0 makes a book free. `App\Support\Paystack` starts the payment and asks Paystack whether it was paid: when the payer comes back, when Paystack calls `/paystack`, and when the payer opens `/books`. What that call says is never believed by itself. The call is optional, so an account that another site uses keeps its own webhook address. With a test key only administrators can pay. An administrator can also write down a payment that came in another way.

What was sold stands at `/admin/sales` (`Sales`): the money received, the books paid by month and by kind, and every payment, also as Excel. A payment is never deleted. `BookOrder::counted()` is the one place that decides what is income: not a test payment, and not one that an administrator cancelled because the money was given back.

The page Credits (`/credits`, `Credit`) thanks those who helped with the family book, the record or this site. Visitors see it too, unless an administrator keeps it for members on `/admin/credits` (`family.credits_open`). A link to it appears once it holds a name. The names are real people, so an administrator types them at `/admin/credits` or brings them in there from a private JSON file, and they never belong in this repository. The file is a list, in which `part` is `book`, `record`, `site` or `other`, and `did` may leave out languages:

```json
[{"part": "book", "name": "Example Name", "did": {"en": "Wrote the first book", "ha": "Ya rubuta littafi na farko"}}]
```

Members share jobs, scholarships and training at `/opportunities` (`Opening`), which leave the list after their last day. At `/opportunities/guides` a member asks someone who offers advice in the skills directory to guide them (`Guidance`). Only the two of them can read it on the site.

The support fund (`/fund`, `FundEntry`) is a book of contributions and help. It moves no money, and it is off until an administrator switches it on under Parts of the site, which should wait for the elders. Members see totals by purpose and the givers who agreed to be named. Only elders and administrators see who was helped. A line is never changed or deleted, only cancelled with a reason.

Once a week every member gets an email with what is new (`App\Support\Weekly`, sent by `Upkeep` in small groups within the hourly limit). It holds only what that member may read, never a hidden name, and nothing goes out when nothing is new. Members stop it on My page or with the signed link in the email. The day and the limit are under Administration, Notifications. It needs the cron line to go out on time.

Members can get notifications on their phones (`App\Support\Push`, web push), which they switch on for each phone on My page (`PhoneNotes`, `resources/js/phone-notes.js`). On an iPhone that works only in the installed site. `FamilyMail::deliver()` takes the kind (`App\Enums\Note`) and the words of a notification as its third part, and a new announcement in Family life sends one too. The words stand on a locked phone, so they never hold a name, a title or what someone wrote. What has to go out is first written to `phone_notes`, sent after the page is answered, and tried again by the cron job when a service did not answer. The site makes its pair of keys by itself and keeps it encrypted among the settings. Signing out forgets the phone, and a backup does not hold the phones. Only the addresses in `Push::SERVICES` are ever written to. An administrator can switch it off under Administration, Notifications.

Nothing goes out in the quiet hours (`family.push_quiet_from` and `_to`, set on the same page). A phone gets at most one notification about Family life in two hours, and what came in between becomes one (`Push::join()`), without what was read or taken down in the meantime. `Push::remind()` tells those who said yes to something the day before, from nine in the morning. Quiet hours and reminders need the cron line to be on time.

The privacy page (`/privacy`, `Privacy`) is open to everybody. It says what is kept, so change its text when the site starts to keep something new or sends it elsewhere. A question from it is a `PrivacyRequest`, which stands on Requests until someone answers. A name that was removed can be erased for good under Administration, Removed people: `Removal::erase()` is the only place that takes something out of the change log.

Two-step sign-in (`/two-step`, `TwoStep`) uses Fortify's codes from an app on the phone. The six boxes (`<x-code>`) are drawn over one ordinary field, so pasting, filling in by the phone and reading aloud keep working. Every password has an eye that shows it (`<x-password>`, used by `<x-input type="password">`). Everybody may switch it on, and Joining and privacy can ask it of administrators or of everybody who decides on the record (`MembersOnly` then sends them to that page). There are three ways back after a lost phone: recovery codes, another administrator under Access and custodians, and `php artisan family:two-step-off email` in the terminal. The keys are encrypted with `APP_KEY`, so after moving to a server with another key use that command.

Passkeys (`/passkeys`, `Passkeys`) are another way to sign in, with Fortify's own part for it (`laravel/passkeys`) and `resources/js/passkeys.js`. A member adds as many as they like after giving the password, and gets an email each time. A passkey needs both the phone and the fingerprint, face or code of its owner, so it opens the account without the code of two-step sign-in. The password stays, and is the way in after a lost phone. Who has to use two-step sign-in still has to switch it on, because the password alone would open the account. A passkey belongs to the domain in `APP_URL` (`config/fortify.php`), so that has to be the address which members open. Browsers allow passkeys only with https, or on `localhost`. To try one without a phone, use the virtual authenticator in the developer tools of Chrome.

Backups hold the names of living people. They stay in private storage, a download asks for the password again, and they never belong in this repository.

Automatic backups and the daily look for a new version run when an administrator opens a page. To run them without a visit, add this cron job in cPanel, every five minutes: `cd ~/the-site-folder && php artisan schedule:run >/dev/null 2>&1`

The guide for members, custodians and administrators is the page **How to** (`/how-to`). Its text is in `app/Support/HowTo.php`. Change it when a page or button it describes changes. Its pictures are in `public/guide`, one folder for each language, named after the topic and the step. After such a change run `npm run build` and `bash deploy/pictures/take.sh`, which takes them all again with the invented family in a temporary database (it needs Playwright with Chromium).

## Releases and the update page

When the tests of a push to `master` pass, GitHub packs the site (`deploy/pack.sh`), starts it once, and publishes it as a release with `site.zip` and `version.json`. The update page reads the newest release, makes a backup, checks the SHA-256 of the download, exchanges the code, runs the migrations in the new version, and goes back to the old code by itself if the new version does not answer. It leaves `.env`, `storage`, `public/index.php` and `public/.htaccess` alone. Changes to the database are not reversed, so a migration should always leave a database that the version before can still use.

A site that is deployed over SSH by the workflow does not need the page. To install a release by hand, extract `site.zip` over the site folder and run `php artisan migrate --force` and `php artisan optimize:clear`.
