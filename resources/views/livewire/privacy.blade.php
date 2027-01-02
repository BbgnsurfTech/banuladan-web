<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Your privacy') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('What the site of the :family family keeps about people, who sees it, and how you can have something hidden, corrected or taken out.', ['family' => config('family.name')]) }}</p>
        <p class="mt-5"><a class="button-light" href="#ask">{{ __('Ask for something') }}</a></p>
    </div>
</section>
<div class="mx-auto max-w-page px-4 py-10">
    <div class="grid gap-5 md:grid-cols-2 [&_li]:mt-2 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:ps-5">
        <section class="card">
            <h2>{{ __('What is kept') }}</h2>
            <ul>
                <li>{{ __('The family record: names and other spellings, who is whose child or spouse, man or woman, and whether someone is late. It comes from the books of the family and from relatives.') }}</li>
                <li>{{ __('Your account: your name, email and language. Your password is stored so that nobody can read it.') }}</li>
                <li>{{ __('If you add a passkey: its name, when it was used, and a key that is worth nothing without your phone. Your fingerprint and your face never reach this site.') }}</li>
                <li>{{ __('What you add yourself: phone, birthday, picture, work, news, adverts, recordings, answers and suggestions.') }}</li>
                @if ($ai && App\Models\Talk::kept()) <li>{{ __('Your conversations with :helper, for :days days after the last question. Only you can read them, and you can delete them on the page Ask.', ['helper' => App\Support\Assistant::name(), 'days' => (int) config('family.ask_keep')]) }}</li> @endif
                <li>{{ __('While you are signed in: the internet address and the kind of browser you use. This keeps your account safe.') }}</li>
                @if (App\Support\Push::on()) <li>{{ __('If you switch on notifications: the address at which your phone can be reached. It is stored encrypted, and goes when you switch them off or sign out there.') }}</li> @endif
                <li>{{ __('Who changed the family record, and when.') }}</li>
            </ul>
        </section>
        <section class="card">
            <h2>{{ __('Who sees it') }}</h2>
            <ul>
                <li>{{ config('family.credits_open') ? __('Only relatives who were let in can read the record. Visitors see only the names of forefathers that stand on the front page, and the names on the page Credits.') : __('Only relatives who were let in can read the record. Visitors see only the names of forefathers that stand on the front page.') }}</li>
                @if (config('family.joining') && config('family.choosing')) <li>{{ __('Someone who asks to join can look for their own name first. They see names only, no details.') }}</li> @endif
                <li>{{ __('You choose who sees each part of your own page. Your contact details start as "Only me".') }}</li>
                @if (config('family.employment')) <li>{{ __('Whether you have work is seen by the custodians of your house, the elders and the administrators. Nobody else sees it unless you share it on My page.') }}</li> @endif
                <li>{{ config('family.credits_open') ? __('The page Credits thanks those who helped, by name. Everybody can read it, also without an account. You can ask to be left out.') : __('The page Credits thanks those who helped, by name. Every member can read it. You can ask to be left out.') }}</li>
                @if (config('family.ideas')) <li>{{ __('Members read your suggestions for the site, with your name unless you leave it out. What you speak there becomes text, and the sound is not kept on this site.') }}</li> @endif
                @if (config('family.opportunities') && config('family.directory')) <li>{{ __('When a relative guides another, only the two of them read what they write to each other there.') }}</li> @endif
                @if (config('family.fund')) <li>{{ __('The support fund shows members totals only. Who was helped is read by that person, the elders and the administrators.') }}</li> @endif
                <li>{{ __('A hidden name is seen only by that person, the custodians of the house, the elders and the administrators.') }}</li>
                <li>{{ __('Administrators can make a copy of the whole site, in case something breaks. They keep it private.') }}</li>
            </ul>
        </section>
        <section class="card">
            <h2>{{ __('What leaves the site') }}</h2>
            <ul>
                <li>{{ __('Nothing is sold. There are no advertisements from outside, and nobody follows what you read.') }}</li>
                <li>{{ __('Emails go through a mail service, and a WhatsApp button opens WhatsApp. Both see only what is sent through them.') }}</li>
                @if (config('family.weekly')) <li>{{ __('The weekly email holds names that were added and the titles of news. Hidden names are never in it. You can stop it on My page.') }}</li> @endif
                @if (App\Support\Push::on()) <li>{{ __('A notification on your phone goes through the company that made your browser, such as Google or Apple. It is encrypted, so that company sees only that something came and when. It never says a name, because others may see your phone.') }}</li> @endif
                @if ($ai) <li>{{ __(':helper is an AI, not a person. What you write, say or photograph for :helper is sent to the company that runs the AI. So are the names it needs to answer you. Hidden names and contact details are not looked up for it.', ['helper' => App\Support\Assistant::name()]) }}</li> @endif
                @if ($ai && App\Support\Assistant::hears()) <li>{{ __('What you speak on the page Ask becomes text, and the sound is not kept on this site.') }}</li> @endif
                <li>{{ __('The family book prints names that are not hidden. It also prints your picture, whoever may see it on the site, and the few words you wrote for the book. You can say no to that on My page.') }}</li>
                @if ($pays) <li>{{ __('When you pay for a family book, your email address and the amount go to Paystack, which takes the payment. Your card and bank details are typed there and never reach this site.') }}</li>
                <li>{{ __('The site keeps which family book you paid for, when and how much. You and the administrators can read it.') }}</li> @endif
                <li>{{ __('The site keeps a small note (cookie) on your phone or computer, to know that you are signed in and which language you read.') }}</li>
            </ul>
        </section>
        <section class="card">
            <h2>{{ __('What you can do yourself') }}</h2>
            <ul>
                <li>{{ __('On My page you can change or delete what you wrote, and choose who sees it.') }}</li>
                <li>{{ __('You can delete your account there. What you wrote about yourself goes with it. Your name stays in the family record, unless you ask for that too.') }}</li>
                <li>{{ __('Drafts that nobody touches are deleted after :days days. Your question here and its answer are deleted after :months months.', ['days' => App\Models\Draft::DAYS, 'months' => App\Models\PrivacyRequest::MONTHS]) }}</li>
                <li>{{ __('What is taken out of the site can still be in older safety copies, until newer ones replace them.') }}</li>
            </ul>
        </section>
    </div>

    <section id="ask" class="panel mt-10 max-w-2xl scroll-mt-24">
        <h2>{{ __('Ask for something') }}</h2>
        <p class="mt-2">{{ __('You need no account, and you do not have to give a reason. You can also ask for your child, or for a relative who cannot do it themselves.') }}</p>
        @if (filled(config('family.privacy_contact'))) <p class="mt-2">{{ __('You can also speak to:') }} <bdi class="font-semibold">{{ config('family.privacy_contact') }}</bdi></p> @endif
        <form wire:submit="send" class="mt-5 space-y-5">
            <x-select name="wish" :label="__('What would you like?')" :options="['' => __('Choose')] + $wishes" wire:model="wish" />
            @if ($member)
                <livewire:person-picker wire:model="record" :label="__('Who is it about?')" key="who" />
            @else
                <x-input name="about" :label="__('Who is it about? Write the name, and the father\'s and mother\'s names.')" wire:model="about" dir="auto" required />
            @endif
            <x-textarea name="note" :label="__('Tell us more, if it helps')" wire:model="note" />
            @guest
                <x-input name="name" :label="__('Your name')" wire:model="name" dir="auto" autocomplete="name" required />
                <x-input name="email" type="email" :label="__('Email, for the answer')" wire:model="email" autocomplete="email" required />
            @endguest
            <p class="text-soft">{{ __('Only the elders, the administrators and the custodians of that house read this. You get an answer within :days days.', ['days' => config('family.privacy_days')]) }}</p>
            <button class="button">{{ __('Send') }}</button>
        </form>
    </section>

    @if ($mine->isNotEmpty())
        <section class="mt-10 max-w-2xl">
            <h2>{{ __('What you asked') }}</h2>
            <ul class="mt-4 space-y-4">
                @foreach ($mine as $one)
                    <li class="card" wire:key="mine-{{ $one->id }}">
                        <p class="font-semibold">{{ $wishes[$one->wish] }}@if ($one->person): <bdi>{{ $one->person->displayName() }}</bdi>@endif</p>
                        <p class="text-soft">{{ $one->created_at->timezone(config('family.timezone'))->format('d/m/Y') }}. {{ $one->status === 'done' ? __('Answered') : __('Not answered yet') }}</p>
                        @if ($one->answer) <p class="mt-2 whitespace-pre-line"><bdi>{{ $one->answer }}</bdi></p> @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
</div>
