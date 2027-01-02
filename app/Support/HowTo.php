<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\HtmlString;

/**
 * The guide on the site. Everyone reads the parts that fit their task.
 * A name in {braces} is a button or page exactly as the site writes it, so the guide follows when that name or its translation changes.
 */
class HowTo
{
    /** @return array<string, array{title: string, topics: array<string, array{title: string, steps: string[], note?: string, page?: string|string[]}>}> */
    public static function for(User $user): array
    {
        $parts = array_filter([
            'administrators' => $user->isAdmin() ? ['title' => __('For administrators'), 'topics' => self::administrators()] : null,
            'custodians' => $user->decides() ? ['title' => __('For custodians and elders'), 'topics' => self::custodians()] : null,
            'members' => ['title' => __('For every member'), 'topics' => self::members()],
        ]);
        if (! config('family.market')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['take-down', 'buy', 'sell', 'wanted', 'together']));
            }
        }
        foreach (['wants' => 'wanted', 'joint_buys' => 'together'] as $switch => $topic) {
            if (! config("family.$switch")) {
                unset($parts['members']['topics'][$topic]);
            }
        }

        if (! config('family.directory')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['work', 'helper', 'guidance']));
            }
        }

        if (! config('family.employment')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['employment', 'who-works']));
            }
        }

        if (! config('family.opportunities')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['opening', 'opening-down', 'guidance']));
            }
        }

        if (! config('family.ideas')) {
            unset($parts['members']['topics']['idea'], $parts['administrators']['topics']['ideas-answer']);
        }

        if (! config('family.fund')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['fund', 'fund-see']));
            }
        } elseif (! $user->overseesAll()) {
            unset($parts['custodians']['topics']['fund']);
        }

        if (! config('family.office')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['answer', 'settle', 'questions']));
            }
        }

        if (! config('family.news')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['news', 'photograph', 'news-down']));
            }
        }

        if (! config('family.voices')) {
            foreach ($parts as &$part) {
                $part['topics'] = array_diff_key($part['topics'], array_flip(['voices', 'voices-care']));
            }
        }

        if (! Answerer::open()) {
            unset($parts['members']['topics']['ask'], $parts['members']['topics']['paper'], $parts['members']['topics']['tell'], $parts['members']['topics']['need']);
        }

        return $parts;
    }

    /** Shows the names in braces in bold, in the language of the reader. */
    public static function text(string $text): HtmlString
    {
        return new HtmlString(preg_replace_callback('/\{([^}]+)\}/', fn ($name) => '<strong>'.e(__(html_entity_decode($name[1], ENT_QUOTES), ['helper' => Assistant::name()])).'</strong>', e($text)));
    }

    /**
     * The picture under a step, if there is one, in the language of the reader. deploy/pictures/take.sh makes them. The folder must not be called how-to, because it would hide the page.
     *
     * @return array{url: string, width: int, height: int}|null
     */
    public static function picture(string $topic, int $step): ?array
    {
        foreach (array_unique([app()->getLocale(), 'en']) as $locale) {
            $file = "guide/$locale/$topic-$step.webp";
            if (is_file(public_path($file)) && $size = getimagesize(public_path($file))) {
                return ['url' => asset($file).'?'.filemtime(public_path($file)), 'width' => intdiv($size[0], 2), 'height' => intdiv($size[1], 2)];
            }
        }

        return null;
    }

    private static function custodians(): array
    {
        return [
            'invite' => ['title' => __('Bring a relative in with a link'), 'page' => 'people', 'steps' => [
                __('Open {Names}, look for your relative and open their page. Write a parent\'s name too if many people have the same name.'),
                __('Under {For custodians}, write their email if you have it, and press {Make an invitation}.'),
                __('Press {Open WhatsApp}, choose that person and send the message. You can change the words first.'),
                __('They open the link, write their email and choose a password. They are in at once.'),
            ], 'note' => __('A link works once, for 14 days. If it is lost, make a new one. The old one then stops working.')],
            'let-in' => ['title' => __('Answer someone who asks to join'), 'page' => 'requests', 'steps' => [
                __('Open {Requests}. Choose {Email confirmed} to see only those you can let in now. Read the names of their parents and grandparents, and call them if you are not sure.'),
                __('If they chose their own name, it stands beside their request. Otherwise look for them under {Who is this in the family record?} and choose the right person.'),
                __('Press {Yes, let them in}. If their name was missing, the button also adds it to the record.'),
                __('If you cannot confirm who they are, press {Not this time} and write what you still need to know. They can answer and send it again.'),
            ], 'note' => __('They must first press the link in the email that the site sent them. If that email does not come, send them an invitation link instead.')],
            'missing' => ['title' => __('Add someone who is not in the record'), 'page' => 'people', 'steps' => [
                __('Open the page of their father or mother and press {Suggest a correction}.'),
                __('Choose {A child is missing}, write the name and choose male or female. Press {Add another child} for each further child, then press {Send the suggestion}.'),
                __('Open {Requests}. If you are sure, press {Change the record}.'),
                __('Now you can open the page of the new person and invite them.'),
            ], 'note' => __('For a husband or wife, choose {A husband or wife is missing} on the page of the person they married.')],
            'correct' => ['title' => __('Decide on a correction'), 'page' => 'requests', 'steps' => [
                __('Open {Requests} and read what should change, who says so and how they know.'),
                __('Press {Change the record} if it is right. When several children are suggested, first take the mark away from a name that should not be added.'),
                __('Press {Do not change it} if it is wrong, and write a short reason.'),
                __('If you are not sure, a custodian can press {Pass to an elder}.'),
            ]],
            'fathers' => ['title' => __('Fill in fathers who are missing'), 'page' => 'fathers', 'steps' => [
                __('Open {Requests} and press {Fill in the fathers}. You see each mother with her children and what the family list says of her husband.'),
                __('Press {Fill in the father} and leave a tick beside the children who are his.'),
                __('Look for him in the record first, because he may be of the family himself. Only if he is not there, write his name.'),
                __('Press {Record the father}. The tree and the pages of the children follow by themselves.'),
            ], 'note' => __('Ask the family when you are not sure. A husband whom the list names is not always the father of every child.')],
            'settle' => ['title' => __('Settle a question about the record'), 'page' => 'records', 'steps' => [
                __('Open {Records office} and press {To settle}. Read what the members wrote and who told them.'),
                __('If the record must change, open the person from the question, press {Suggest a correction}, and approve it in {Requests}.'),
                __('Press {Settle this question}, write what is right and press the button again. Every member can read what you wrote.'),
            ], 'note' => __('To ask the family something new, press {Add a question}. A custodian settles questions about the houses they look after. Elders and administrators settle all of them.')],
            'hide' => ['title' => __('Hide a name when a relative asks'), 'page' => 'people', 'steps' => [
                __('Open their page. Under {For custodians}, press {Hide this name from members}.'),
                __('Custodians of that house, elders and administrators still see the name. You can show it again in the same place.'),
            ]],
            'privacy-answer' => ['title' => __('Answer a question about privacy'), 'page' => 'requests', 'steps' => [
                __('Open {Requests} and look under {Privacy}. It shows until when the person must have an answer.'),
                __('Someone without an account wrote it? Find out who they are first. Then find the name they mean and press {It is about this person}.'),
                __('To hide the name, press {Hide this name from members}. Something else, such as a wrong name, you put right on their page.'),
                __('Write what you did under {Your answer. They get it by email.}, and press {Send the answer}.'),
            ]],
            'voices-care' => ['title' => __('Look after the recordings of the elders'), 'page' => 'voices', 'steps' => [
                __('Open a recording in {Voices}. You can change those of the houses you look after.'),
                __('When an elder no longer agrees, press {Delete}. The sound is then gone from the site.'),
                __('Press {Keep a copy} to save the sound outside the site too.'),
            ]],
            'news-down' => ['title' => __('Take an announcement down'), 'page' => 'news', 'steps' => [
                __('Open the announcement in {Family life}. You can do this for writers of the houses you look after.'),
                __('Write a short reason under {For custodians}, and press {Take this down}. The writer gets your reason by email.'),
                __('To put it back, press {Taken down} in {Family life}, open the announcement and press {Put it back}.'),
            ]],
            'take-down' => ['title' => __('Take an advert down'), 'page' => 'market', 'steps' => [
                __('Open the advert in the {Market}. You can do this for sellers of the houses you look after.'),
                __('Write a short reason under {For custodians}, and press {Take this advert down}. The seller gets your reason by email.'),
                __('When the seller has put it right, open the advert again from the bottom of the {Market} and press {Put it back in the market}.'),
            ]],
            'who-works' => ['title' => __('See who has work and who is looking for it'), 'page' => 'employment', 'steps' => [
                __('Open {Who has work}. The numbers at the top show how many have work, have none, are looking for it or have not answered.'),
                __('Press a number, or choose under {Show}, to see only those people. You can also search for a name.'),
                __('Open the page of the person to see how to reach them. Under {Opportunities} you can share a job or a course.'),
            ], 'note' => __('Treat the answers with care. They were given so that relatives can help each other, not to be passed on.')],
            'opening-down' => ['title' => __('Take an opportunity down'), 'page' => 'opportunities', 'steps' => [
                __('Open it in {Opportunities}. You can do this for writers of the houses you look after.'),
                __('Write a short reason under {For custodians}, and press {Take it down}. Do this at once when something asks for money first.'),
            ]],
            'fund' => ['title' => __('Keep the book of the support fund'), 'page' => 'fund', 'steps' => [
                __('Open {Support fund} and go down to {For those who keep the fund}. Custodians do not see this part.'),
                __('Choose what happened, write the amount and the day, and look for the name. Then press {Write it in the book}.'),
                __('Tick {Members may read that this person gave} only when they agreed.'),
                __('Is a line wrong? Press {Cancel this line}, say why, and write it again.'),
            ], 'note' => __('The site only keeps the book. The money itself stays where the elders keep it.')],
            'care' => ['title' => __('Keep the family safe'), 'steps' => [
                __('Only let someone in when you know who they are. Everyone inside can read the names of the family.'),
                __('Never share your password. Each person has their own account.'),
                __('Do not send pictures of the pages to people outside the family.'),
                __('Accounts are only for adults.'),
            ]],
        ];
    }

    private static function administrators(): array
    {
        return [
            'start' => ['title' => __('Start here'), 'page' => 'admin.overview', 'steps' => [
                __('Open {Administration}. {Needs your attention} shows what is still to be done.'),
                __('Set up {Email} first, and send yourself a test.'),
                __('Make a backup and keep it outside the site.'),
                __('Invite a custodian for each house. They bring in the rest of their house.'),
            ]],
            'custodian' => ['title' => __('Invite a custodian'), 'page' => 'admin.access', 'steps' => [
                __('Open {Access and custodians}. Under {Who do you invite?}, look for the person.'),
                __('At {Task}, choose {Custodian}. Then choose the head of the house they look after.'),
                __('Press {Make the invitation}, then {Open WhatsApp} to send them the message with the link.'),
                __('When they open the link and choose a password, they are custodian at once.'),
            ], 'note' => __('A custodian looks after the head you choose and everyone who descends from them. You can add more houses later.')],
            'task' => ['title' => __('Change the task of someone who has an account'), 'page' => 'admin.access', 'steps' => [
                __('Open {Access and custodians} and find them under {People with an account}.'),
                __('Choose their new task at {Task}. It is saved at once.'),
                __('For a custodian, also choose the head of the house and press {Add this house}.'),
            ], 'note' => __('A new administrator first needs an account as a member. Then choose {Administrator}. Give this task to few people, because they can change everything and download the whole record.')],
            'accounts' => ['title' => __('Look after many accounts at once'), 'page' => 'admin.access', 'steps' => [
                __('Open {Access and custodians}. Under {People with an account}, press {Table}. Press the top of a column to sort it.'),
                __('At {Show}, choose for example {Waiting to be let in}, or {With access, no name in the record}.'),
                __('Change the task, the name in the record, the houses or the access in the row itself. Page numbers are below the list.'),
            ], 'note' => __('For someone who asked to join, {Join to a name} shows what they wrote, and lets them in when you confirm the name.')],
            'join' => ['title' => __('Join an account to a name'), 'page' => 'admin.access', 'steps' => [
                __('Open {Access and custodians} and find the account under {People with an account}. It can be your own.'),
                __('Press {Join to a name}. If the name is wrong, press {Change the name}.'),
                __('Look for the person, choose the right one and press {Join to this name}.'),
            ], 'note' => __('The account then shows how its owner is related to everyone, and their page in the record belongs to them.')],
            'switch-off' => ['title' => __('Switch off someone\'s access'), 'page' => 'admin.access', 'steps' => [
                __('Find them under {People with an account} and press {Switch off their access}.'),
                __('They can no longer read the record. Their name stays in it, and you can switch their access on again.'),
            ]],
            'lost-phone' => ['title' => __('When someone lost the phone they sign in with'), 'page' => 'admin.access', 'steps' => [
                __('Remind them of their recovery codes first. With one of them they can sign in without the phone. They should not tell you the code.'),
                __('No codes either? Call them yourself, on a number you know, to be sure that it is them.'),
                __('Find them in {Access and custodians} and press {Switch off their two-step sign-in}. Their password is then enough, and they can switch it on with the new phone.'),
                __('If that phone had a passkey, ask them to remove it on {My page}, under {Passkeys}.'),
                __('Under {Joining and privacy} you can say who must use two-step sign-in. Switch it on for your own account first.'),
            ], 'note' => __('If you are the only administrator and lost your phone and your codes, open the terminal in cPanel, go to the folder of the site and type: php artisan family:two-step-off your@email')],
            'paid-books' => ['title' => __('Let members pay for a family book'), 'page' => 'admin.books', 'steps' => [
                __('Open {Paid family books}. Write what a book costs and for how many days it can be downloaded, and press {Save}.'),
                __('Copy the secret key from your account at Paystack, write it under {The Paystack account} and press {Test and save}.'),
                __('With a test key only administrators can pay, and no money moves. Pay for one book to try it, and then save the live key.'),
            ], 'note' => __('The money goes straight to the account at Paystack. The site only knows that it was paid.')],
            'book-sales' => ['title' => __('See how many family books were sold'), 'page' => 'admin.sales', 'steps' => [
                __('Open {Book sales}. At the top you see the money received and the books paid, for one year or for all years.'),
                __('Under {Payments} is every payment: who paid, for which book, and how. {Download all payments as Excel} saves the list for your own books.'),
                __('Did someone pay in cash? Press {Write down a payment by hand}, fill it in, and press {Open the book for them}.'),
                __('Was money given back? Give it back at Paystack first, and then press {Cancel this payment} here, so that it no longer counts.'),
            ], 'note' => __('The amounts are what members paid. Paystack keeps a fee from each payment, so a little less arrives in the bank.')],
            'history' => ['title' => __('Put the history in front of the family book'), 'page' => 'admin.history', 'steps' => [
                __('Open {History in the book}, choose the file and press {Bring it in}.'),
                __('Choose each language in turn and read the text. You can change it, and then press {Save}.'),
            ], 'note' => __('The text names real people, so it is kept on your site only and never in the public code.')],
            'credits' => ['title' => __('Thank those who helped'), 'page' => 'admin.credits', 'steps' => [
                __('Open {Credits} in {Administration}. Choose what the person helped with, write the name and what they did, and press {Save}.'),
                __('Press {Move up} or {Move down} to change the order, and {Delete} to take a name off.'),
                __('For many names at once, choose a file and press {Bring it in}.'),
            ], 'note' => __('Once there is a name, a link to the page stands at the bottom of the site, and on a phone under {More}. Visitors can read it too, unless you switch that off. Ask people first if you are not sure that they want to be named.')],
            'email' => ['title' => __('Set up the email of the site'), 'page' => 'admin.email', 'steps' => [
                __('In cPanel, open Email Accounts and create a mailbox for the site.'),
                __('Press Connect Devices beside it, and copy the outgoing server, the port and the user name.'),
                __('Write them on the page {Email} with the password of that mailbox, and press {Save}.'),
                __('Press {Send me a test} and look in your mailbox.'),
            ], 'note' => __('Without this, people who ask to join cannot confirm their email, and nobody can renew a lost password. Invitation links still work.')],
            'analytics' => ['title' => __('See the family in charts'), 'page' => 'admin.analytics', 'steps' => [
                __('Open {Analytics}. It starts with the whole family.'),
                __('Search a name, or press a house in the charts, to count only that part. The other filters choose sex, living or late, and generations.'),
                __('Press {Show the numbers} under a chart to read it as a table.'),
                __('Press {Save as PDF} or {Save as Excel}. The file holds the same charts, with the filters you chose.'),
            ], 'note' => __('The files hold names of relatives. Share them only within the family.')],
            'backup' => ['title' => __('Make a backup or put one back'), 'page' => 'admin.backups', 'steps' => [
                __('Open {Backups} and press {Make a backup now}.'),
                __('Press {Open} beside it, write your password and press {Download}. Keep the file in a safe place outside the site.'),
                __('To go back to an older copy, open it, write your password and press {Put it back}. Everyone then signs in again.'),
                __('Automatic backups leave the voice recordings out, because they are large. To copy them too, mark {With the voice recordings} before you make the backup.'),
            ]],
            'update' => ['title' => __('Install a new version'), 'page' => 'admin.updates', 'steps' => [
                __('Open {Updates} and press {Check for a new version}.'),
                __('If there is one, press the install button and keep the page open until it says that the version is installed.'),
                __('If something goes wrong, the site goes back to the old version by itself and tells you why.'),
            ]],
            'list' => ['title' => __('Add many names at once'), 'page' => 'admin.list', 'steps' => [
                __('Open {Import a family list}, choose the CSV file and press {Check the file}.'),
                __('Read what the site found. Correct the file if it asks you to.'),
                __('Press {Import it}. A backup is made first.'),
            ]],
            'remove' => ['title' => __('Remove someone who was added by mistake'), 'page' => 'admin.removed', 'steps' => [
                __('Open the page of the person. At the end, under {For administrators}, press {Remove this person}.'),
                __('If the button is not there, the page says what to do first. A person with children, a marriage or an account cannot be removed.'),
                __('If it was a mistake, open {Removed people} and press {Put back}.'),
                __('If a relative asked for it, press {Erase for good} there. Then nobody can put the name back.'),
            ]],
            'ideas-answer' => ['title' => __('Answer the suggestions of members'), 'page' => 'ideas', 'steps' => [
                __('Open {Suggestions}. What most members want stands first.'),
                __('Press {Answer} at a suggestion, choose under {Where does it stand?} and write a short answer. The writer gets an email.'),
                __('Press {Copy the open suggestions} to send the whole list to whoever builds the site. It has no names of writers.'),
            ]],
            'questions' => ['title' => __('Bring in a list of questions about the record'), 'page' => 'admin.questions', 'steps' => [
                __('Open {Questions about the record}, choose the CSV file and press {Check the file}. Nothing changes yet.'),
                __('Press {Put them in the records office}. Members can answer them at once.'),
                __('Tell those who know the history to open {Records office}. If they have no account yet, invite them first.'),
            ]],
            'sexes' => ['title' => __('Mark men and women from a list'), 'page' => 'admin.men-and-women', 'steps' => [
                __('Open {Men and women}, choose the CSV file and press {Check the file}. Nothing changes yet.'),
                __('Read how many people will be marked, and who stays as they are.'),
                __('Press {Mark them}. People who are already marked by hand are never overwritten.'),
                __('If something is wrong, press {Take it back} beside the list. For one person, open the name and suggest a correction.'),
            ]],
        ];
    }

    private static function members(): array
    {
        return [
            'android' => ['title' => __('Put the site on an Android phone'), 'steps' => [
                __('Open the site in Chrome and press {Install the app}. If you do not see it, open {More} and press it there.'),
                __('The phone asks if you are sure. Press "Install".'),
                __('If the phone does not ask, press the three dots at the top of Chrome. Choose "Add to Home screen" or "Install app", then press "Install".'),
                __('Look for the picture of the family on your screen and open it. Sign in, and choose {Remember me} if nobody else uses your phone.'),
            ], 'note' => __('It is the same site, so there is nothing to update. It needs internet, and it keeps no names of the family on your phone.')],
            'iphone' => ['title' => __('Put the site on an iPhone'), 'steps' => [
                __('Open the site in Safari.'),
                __('Press the share button, the square with an arrow that points up. On a newer iPhone, press the three dots first.'),
                __('Choose "Add to Home Screen", then press "Add".'),
                __('Look for the picture of the family on your screen and open it. Sign in, and choose {Remember me} if nobody else uses your phone.'),
            ], 'note' => __('It is the same site, so there is nothing to update. It needs internet, and it keeps no names of the family on your phone.')],
            'app' => ['title' => __('Find your way in the app on your phone'), 'steps' => [
                __('Open the picture of the family on your screen. The bar at the bottom leads to {Home}, {Family tree}, {Names}, {Family life} and {More}.'),
                __('Everything else is under {More}: relationships, voices, the market, your own page, the language and {Sign out}.'),
                __('Press the arrow at the top to go back to the page before.'),
                __('Custodians, elders and administrators also see a bell at the top. It counts the requests that wait for them.'),
            ], 'note' => __('On a phone the site looks the same in the browser and in the app. On a computer its menu is at the top.')],
            'find' => ['title' => __('Find someone, and see how you are related'), 'page' => 'related', 'steps' => [
                __('Open {Names} and write a name. Add a parent\'s name to find the right person.'),
                __('Press {Show in the tree} on their page to see the family around them.'),
                __('Press {How are we related?} to see the line between the two of you.'),
                __('The answer gives the family word first, and the exact term below it.'),
            ], 'note' => __('On a phone the tree has a row of faces for each generation. Press a face to see the children in the row below.')],
            ...config('family.tree_export') ? ['share-tree' => ['title' => __('See the whole family and share it'), 'page' => 'tree.whole', 'steps' => [
                __('Open {Family tree} and press {See the whole tree}. Zoom with two fingers or with the buttons {Zoom in} and {Zoom out}.'),
                __('If you chose someone in the tree, you see only the line down to them and their descendants. Press {The whole family} to see everyone.'),
                __('For a smaller part, press someone and then {Show only this family}, or choose fewer {Generations}.'),
                __('Press {Save or share}, then {Make a picture} or {Make a PDF}. When it is ready, save it or send it to your relatives.'),
            ], 'note' => __('It shows real names, so send it only to people of the family.')]] : [],
            ...config('family.through') ? ['through' => ['title' => __('See who belongs through the father or the mother'), 'page' => 'people', 'steps' => [
                __('Open {Names} and choose under {Belongs to the family}: {Through the father}, {Through the mother} or {Not known yet}.'),
                __('In {Family tree}, a half-filled mark and a softer colour show who belongs through the mother. Their own page says through whom, and who the father is.'),
                __('If the father is not recorded, open the page and press {Tell us who he is}.'),
            ], 'note' => __('It only describes the line. Everybody in the record is a relative and can use the whole site.')]] : [],
            'profile' => ['title' => __('Fill in your own page'), 'page' => ['me', 'about'], 'steps' => [
                __('Open {My page}, press {About me} and write what you want to share.'),
                __('Choose for each detail who may see it. Until you choose, only you see it.'),
                __('Press {Save}.'),
            ]],
            'employment' => ['title' => __('Say whether you have work'), 'page' => ['me', 'employment'], 'steps' => [
                __('When you join, choose an answer under {Do you have work at the moment?}. Older members see the question once at the top of the page.'),
                __('When something changes, open {My page}, press {Do you have work at the moment?}, choose a new answer and press {Save}.'),
                __('To let more relatives know, for example when you look for work, choose {Close family} or {All members} under {Who else may see it}.'),
            ], 'note' => __('Without that, only the custodians of your house, the elders and the administrators see it.')],
            'picture' => ['title' => __('Add your picture'), 'page' => ['me', 'picture'], 'steps' => [
                __('Open {My page} and press {My picture}. Then press {Choose a photo}.'),
                __('Drag the picture until your face is in the middle. You can make it larger or smaller.'),
                __('Choose who may see it, and press {Save my picture}.'),
            ], 'note' => __('Visitors without an account never see it. You can change or remove it at any time.')],
            'work' => ['title' => __('Add your work, education and skills'), 'page' => ['me', 'work'], 'steps' => [
                __('Open {My page} and go to {Work, education and skills}.'),
                __('Press {Add work}, {Add education} or {Add skills}, and fill in what you want to share. For more skills, press {Add another skill}.'),
                __('Choose who sees it, and press {Save}.'),
                __('To let relatives ask you for advice, tick {Relatives may ask me for advice}, write what about, and press {Save}.'),
            ], 'note' => __('Only signed-in members can search it. You can change or remove everything at any time.')],
            'helper' => ['title' => __('Find a relative by skill or workplace'), 'page' => 'skills', 'steps' => [
                __('Open {Skills} and write a profession, a skill, a workplace or a town. You can also choose a field.'),
                __('Press {Workplaces} or {Skills and professions} to see the whole list, and choose one to see the people.'),
                __('Open the page of the person. If they share a phone number or email with you, you see it there.'),
            ]],
            'tell' => ['title' => __('Let :helper fill in your work and skills', ['helper' => Assistant::name()]), 'page' => ['me', 'work'], 'steps' => [
                __('Open {My page}, press {Work, education and skills} and go to {Tell it in your own words}. Write what you do, studied and can do, in any language.'),
                __('Press {Put it in the right places}. Take the mark away from a line that is not right, or press {Change} to correct it.'),
                __('Choose who sees it, and press {Save what is marked}.'),
            ], 'note' => __('Only your words go to the AI service, without your name.')],
            'need' => ['title' => __('Describe the help you need'), 'page' => 'skills', 'steps' => [
                __('Open {Skills}. Under {Describe the help you need}, write it in your own words, and press {Find who can help}.'),
                __('The relatives who fit best come first. Open the page of one of them to see how to reach them.'),
            ]],
            'opening' => ['title' => __('Share a job, scholarship or course'), 'page' => 'opportunities', 'steps' => [
                __('Open {Opportunities} and press {Share an opportunity}.'),
                __('Write what it is, who can apply and how. Add the web address and the last day, and press {Share it}.'),
                __('On its page, press {Share on WhatsApp} to send the link to relatives.'),
            ], 'note' => __('It leaves the list by itself after the last day.')],
            'guidance' => ['title' => __('Ask a relative to guide you'), 'page' => 'guides', 'steps' => [
                __('Open {Opportunities} and press {Find a guide}. Search by what you need help with.'),
                __('Press {Ask for guidance}, write what you would like help with, and press {Send my request}.'),
                __('When they say yes, you both see how to reach each other. Under {What we will do} you write the steps together and tick what is done.'),
                __('To guide others yourself, open {My page}, press {Work, education and skills}, tick {Relatives may ask me for advice} and write what about.'),
            ], 'note' => __('Only the two of you read it, not even an administrator.')],
            'branches' => ['title' => __('Open the page of a branch or house'), 'page' => 'branches', 'steps' => [
                __('Open {Branches} and choose one. You see its children, its custodians and its news.'),
                __('Press a child to open the page of that house. The way back up is at the top.'),
                __('On the page of your own house, press {Share news with this house} to write to its people only.'),
            ]],
            'book' => ['title' => __('Print a family book'), 'page' => 'branches', 'steps' => [
                __('Open the branch or house. The whole family in one book is at the bottom of {Branches}.'),
                __('Under {Family book} you see the price. Press {Pay and download}, and pay by card, bank transfer or USSD on the page of Paystack.'),
                __('Then press {Download the PDF}, or {In large letters} for an elder. Under {My family books} you find it again, with your receipt.'),
                __('When the book is ready, press {Save}. On an iPhone press {Save or share} and choose “Save to Files”.'),
                __('On another phone or a computer, sign in with the same account. {My family books} is in the menu under your picture, and on a phone under {More}.'),
                __('Your own picture is in the book, whoever may see it on the site. To stay out, open {My page}, press {In the family book} and take the mark away from {Print my picture and these words in the family book}.'),
                __('Print it or send it to a printing shop. At a gathering, let people write on the last page what is missing or wrong.'),
            ], 'note' => __('The book names living people. Give it to the family only, and do not post it in a public group.')],
            'voices' => ['title' => __('Record an elder'), 'page' => 'voices.new', 'steps' => [
                __('Ask the elder first. Tell them who will hear it, and that it can be deleted whenever they want.'),
                __('Open {Voices} and press {Add a recording}. Press {Record now} and allow the microphone, or press {Choose a sound file}.'),
                __('Press {Finish} at the end, and listen to it.'),
                __('Choose who speaks, write a title, and say who agreed and who may listen. Then press {Save the recording}.'),
            ], 'note' => __('It is saved while the elder speaks. If the phone stops, open the page again and your draft has what was said until then.')],
            'buy' => ['title' => __('Buy from a relative'), 'page' => 'market', 'steps' => [
                __('Open {Market}. Write what you are looking for, or choose a kind of business.'),
                __('Open an advert, and press {Write on WhatsApp} or call the seller. You can also ask a question that every member can read.'),
                __('The advert shows who recommends the seller, and what you call them. Did you buy there? Write what was good and press {Recommend this seller}.'),
            ], 'note' => __('Agree on the price and the delivery with the seller. Nothing is paid on this site.')],
            'sell' => ['title' => __('Show what you sell or do'), 'page' => 'market.new', 'steps' => [
                __('Open {Market} and press {Place an advert}. Write about your business and how relatives can reach you.'),
                __('Press {Put it in the market}. Members see it at once.'),
                __('Add each product or service with its price and a picture, and press {Add it}.'),
                __('Answer the questions under your advert. To hide or delete it, press {Change my advert}.'),
            ], 'note' => __('Only members see your advert, with the numbers you write in it.')],
            'wanted' => ['title' => __('Ask the family for what you need'), 'page' => 'market.wanted.new', 'steps' => [
                __('Open {Market} and press {Ask the family}. Write what you need. Relatives who may have it already appear beside it.'),
                __('Choose the kind, write more if it helps, and press {Ask the family}. Everyone can read it, and sellers of that kind hear of it on their phones.'),
                __('Relatives make offers that only you read. Answer them, and press {Choose this offer} when one is right.'),
                __('To help someone else, press {Wanted} in the {Market}, open what they need, and press {Send the offer}.'),
            ], 'note' => __('The site passes on the words only. Agree with each other on the price and the day.')],
            'together' => ['title' => __('Buy together for less'), 'page' => 'market.together', 'steps' => [
                __('Open {Market} and press {Buy together}. Each round place is one part, and a face shows who takes it.'),
                __('Open one, choose how many you take, and press {Join}. Your phone tells you when enough relatives have joined.'),
                __('To start one yourself, ask the seller for the price of a large amount and press {Start buying together}.'),
            ], 'note' => __('The site holds no money. Pay only someone you know, and not before enough relatives have joined.')],
            'suggest' => ['title' => __('Correct a mistake in the record'), 'page' => 'people', 'steps' => [
                __('Open the page of the person and press {Suggest a correction}.'),
                __('Choose what should change, and write how you know it.'),
                __('Press {Send the suggestion}. A custodian reads it first. You see the answer on {My page}.'),
            ], 'note' => __('What you write is saved as a draft by itself. If you leave the page or press {Keep as a draft}, you can go on later from {My page}.')],
            'paper' => ['title' => __('Add a whole family from a list'), 'page' => 'list', 'steps' => [
                __('Open {Records office} and press {Add a list}. Choose the father or mother at the top of the list.'),
                __('Paste the list, or choose a photograph of it, and press {Read the names}.'),
                __('Compare every name with your list. At a marked name, choose what to do: it is someone in the record, or a new name, or it is left out.'),
                __('Write who told you and press {Send the names to a custodian}. Nothing enters the tree before they agree.'),
            ], 'note' => __('The list goes to an AI service outside this site, so leave out phone numbers and addresses. When a name or number is on the list twice, ask the family before you add it twice.')],
            'ask' => ['title' => __('Ask a question about the family'), 'page' => 'ask', 'steps' => [
                __('Open {Ask :helper} and type your question in Hausa, English or Ajami. If the page shows {Speak}, you can also say it. Add the name of the father, so that the right person is found.').(config('family.ask_button') ? ' '.__('The round button with the face of :helper in the corner of a page opens the same chat there.', ['helper' => Assistant::name()]) : ''),
                __('If you spoke, press {I have finished} and check the words, above all the names. Then press the arrow. The page shows what it is looking up, and then the answer appears.'),
                __('Press a name under the answer to open that person, or a relationship to see how the site worked it out.'),
                __('To read an old answer again, press {Earlier} and choose the conversation. It costs no question. Press {Ask again} beside an old answer when you want a new one.'),
            ], 'note' => __('You can go on asking about the same people. :helper is an AI and can be wrong, so ask an elder about anything important.', ['helper' => Assistant::name()])],
            'idea' => ['title' => __('Suggest something for the site'), 'page' => 'ideas', 'steps' => [
                __('Open {Suggestions}. Press {Speak} and say what you would like, then press {I have finished}. :helper writes it down. Or type it yourself.', ['helper' => Assistant::name()]),
                __('Read the words, correct what is wrong, and press {Send my suggestion}.'),
                __('Look at what others suggested. Where you would like the same, press {I want this too}.'),
            ], 'note' => __('You get an email when an administrator answers. To keep your name from other members, take the mark away from {Members may see that this is from me}.')],
            'news' => ['title' => __('Share news or invite to a gathering'), 'page' => 'news', 'steps' => [
                __('Open {Family life} and press {Share news}. Choose what kind of news it is, and whether it is for the whole family or for one house.'),
                __('Write a title and the words. Or write only the facts and press {Write it for me}, then read and correct what :helper wrote.', ['helper' => Assistant::name()]),
                __('For a gathering, choose the day and tick {Ask who is coming}. You then see who comes and how many they bring.'),
                __('Press {Share it}. On its page, press {Share on WhatsApp} to send the link to relatives.'),
            ], 'note' => __('Ask people before you share news or a picture of them. You can change or delete your announcement at any time.')],
            'photograph' => ['title' => __('Find out who is in an old photograph'), 'page' => 'news', 'steps' => [
                __('Open {Family life}, press {Share news} and choose {Who is in this photograph?}. Add the photograph and what you know about it.'),
                __('Relatives open it and choose the names of the people they recognise. They can also write what they remember.'),
            ]],
            'answer' => ['title' => __('Answer a question about the history'), 'page' => 'records', 'steps' => [
                __('Open {Records office}. Write a name to see only the questions about that person.'),
                __('Press the answer that is right. It is saved at once.'),
                __('To say more, write it under {What do you know about this?} and who told you, then press {Save my answer}.'),
            ], 'note' => __('If an elder knows the answer but does not use the site, ask them and write their name at the question who told you.')],
            'two-step' => ['title' => __('Protect your account with your phone'), 'page' => 'two-step', 'steps' => [
                __('On {My page}, press {Two-step sign-in}. Type your password and press {Go on}.'),
                __('On the phone itself, press {Open in the app}. From a computer, scan the picture with the app instead.'),
                __('Type the six numbers that the app shows, and press {Switch it on}.'),
                __('Write the recovery codes on paper. If you lose your phone, choose {I do not have my phone} when you sign in, and type one of them.'),
            ], 'note' => __('The app is Passwords on an iPhone, or Google Authenticator from the Play Store on Android. It also works without internet.')],
            'passkey' => ['title' => __('Sign in with your fingerprint or face'), 'page' => 'passkeys', 'steps' => [
                __('On your own phone, open {My page} and press {Passkeys}. Type your password and press {Go on}.'),
                __('Press {Add this phone or computer}. Your phone asks for your fingerprint, your face or its code.'),
                __('Next time, press {Sign in with a passkey} on the page where you sign in.'),
            ], 'note' => __('Your password keeps working. If you lose your phone, sign in with your password and remove its passkey here.')],
            'fund-see' => ['title' => __('See what the support fund did'), 'page' => 'fund', 'steps' => [
                __('Open {Support fund} in the menu. It shows what was given, what it helped with and what is left.'),
                __('What is written about you stands there too. Only you and those who keep the fund see it. Tell an elder if it is wrong.'),
            ]],
            ...Push::on() ? ['phone-notes' => ['title' => __('Get notifications on your phone'), 'page' => ['me', 'notifications'], 'steps' => [
                __('On an iPhone, first put the site on your Home Screen and open it from there. On Android it also works in Chrome.'),
                __('Open {My page}, look for {Notifications on this phone} and press {Switch on notifications}. The phone asks if you are sure. Press "Allow".'),
                __('Press {Send me one as a test} to see that it works. Below it, choose what the notifications are about.'),
                __('To stop them, press {Switch off on this phone}. They also stop when you sign out.'),
            ], 'note' => __('A notification says only that something is new, and never a name. Open it to read the rest on the site.')]] : [],
            ...config('family.weekly') ? ['weekly' => ['title' => __('Get or stop the weekly email'), 'page' => ['me', 'weekly'], 'steps' => [
                __('Once a week the site writes what is new: names, news and adverts. When nothing is new, no email comes.'),
                __('To stop it, open {My page}, look for {Weekly email} and press {Stop the weekly email}. The same link is at the end of the email.'),
            ]]] : [],
            'privacy' => ['title' => __('Ask for a name to be hidden or taken out'), 'page' => 'privacy', 'steps' => [
                __('Press {Your privacy} at the bottom of any page. It says what is kept and who sees it.'),
                __('Under {Ask for something}, choose what you would like and who it is about, and press {Send}.'),
                __('The answer comes by email, and also stands on the same page.'),
            ], 'note' => __('Relatives without an account can do this too. Send them the address of the page.')],
            'password' => ['title' => __('When you forget your password'), 'steps' => [
                __('Press {Forgot your password?} on the page where you sign in, and write your email.'),
                __('Open the email from the site and choose a new password. Look in the spam folder too.'),
            ]],
        ];
    }
}
