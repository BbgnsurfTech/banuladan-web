<x-admin :title="__('Administration')" :intro="__('Everything here can be changed without touching the code.')">
    @if ($todo)
        <section class="mb-8" data-todo>
            <h2>{{ __('Needs your attention') }}</h2>
            <ul class="rows mt-3">
                @foreach ($todo as $page => $text) <x-app-row :href="route($page)" :icon="['two-step' => 'privacy', 'admin.email' => 'mail', 'admin.access' => 'people', 'admin.backups' => 'privacy', 'admin.updates' => 'privacy', 'admin.history' => 'records', 'admin.books' => 'records', 'records' => 'records'][$page] ?? 'admin.overview'">{{ $text }}</x-app-row> @endforeach
            </ul>
        </section>
    @endif
    <ul class="grid grid-cols-2 gap-4 xl:grid-cols-3">
        @foreach ($numbers as [$text, $count, $url])
            <li><a href="{{ $url }}" class="surface block h-full p-5"><span class="display block text-4xl wrap-anywhere"><bdi>{{ is_int($count) ? number_format($count) : $count }}</bdi></span>{{ $text }}</a></li>
        @endforeach
    </ul>
    <h2 class="mt-12">{{ __('What you can do') }}</h2>
    @php($about = [
            'admin.analytics' => [__('Analytics'), __('Charts of the family and of the use of the site, to save as PDF or Excel.')],
            'admin.access' => [__('Access and custodians'), __('Invite custodians, choose their house, and switch access on or off.')],
            'admin.site' => [__('Name and language'), __('The name of the site, its first language, the time zone and the country code.')],
            'admin.joining' => [__('Joining and privacy'), __('Who may join, who must use two-step sign-in, and who answers questions about privacy.')],
            'admin.parts' => [__('Parts of the site'), __('Switch the market, family life, voices and other parts on or off.')],
            'admin.words' => [__('Words for relatives'), __('What the family calls an uncle, an aunt and other relatives.')],
            'admin.front-page' => [__('Front page'), __('The title and the story that visitors read, in each language.')],
            'admin.sales' => [__('Book sales'), __('How many books were paid, how much money came in, and who paid.')],
            'admin.books' => [__('Paid family books'), __('What a book costs, and the Paystack account.')],
            'admin.history' => [__('History in the book'), __('The history that opens every family book, in each language.')],
            'admin.credits' => [__('Credits'), __('Thank those who helped, in the order you choose.')],
            'admin.email' => [__('Email'), __('The mailbox that invitations and other emails are sent from.')],
            'admin.notifications' => [__('Notifications'), __('Which emails and phone notifications go out, and to whom.')],
            'admin.ai' => [__('AI help'), __('Your own key for the AI service.')],
            'admin.list' => [__('Import a family list'), __('Check a list and add the new names to the record.')],
            'admin.questions' => [__('Questions about the record'), __('Bring in a list of questions for those who know the history.')],
            'admin.men-and-women' => [__('Men and women'), __('Mark many people as men or women from a list, or take a list back.')],
            'admin.removed' => [__('Removed people'), __('See who was taken out of the record, and put someone back.')],
            'admin.backups' => [__('Backups'), __('Copy the whole record, download it, or put an older copy back.')],
            'admin.updates' => [__('Updates'), __('Look for a new version and install it with one button.')],
            'how-to' => [__('How to'), __('Short steps for the work you do on this site.')],
    ])
    @foreach ([['analytics', ['admin.analytics' => '']], ...App\Support\AdminPages::groups(), ['how-to', ['how-to' => '']]] as $group => [$icon, $inside])
        @if (is_string($group)) <h3 class="mt-8 flex items-center gap-2 text-lg font-semibold"><x-icon :name="$icon" class="size-5! text-link" />{{ $group }}</h3> @endif
        <ul @class(['grid gap-4 sm:grid-cols-2', 'mt-3' => is_string($group), 'mt-8' => ! is_string($group)])>
            @foreach ($inside as $page => $text)
                <li><a href="{{ route($page) }}" class="surface block h-full p-5">
                    <span class="flex items-center justify-between gap-3 text-lg leading-snug font-semibold">{{ $about[$page][0] }}<x-icon name="next" class="size-4! text-soft rtl:-scale-x-100" /></span><span class="block text-soft">{{ $about[$page][1] }}</span>
                    @isset($state[$page]) <span class="mt-2 block text-sm font-semibold text-link"><bdi>{{ $state[$page] }}</bdi></span> @endisset
                </a></li>
            @endforeach
        </ul>
    @endforeach
    @if ($changes->isNotEmpty())
        <h2 class="mt-12">{{ __('Latest changes in the record') }}</h2>
        <ul class="rows mt-3">
            @foreach ($changes as $change)
                @php($name = $change->subject instanceof App\Models\Person ? $change->subject->displayName() : null)
                <li class="flex flex-wrap items-baseline justify-between gap-x-4 px-4 py-3">
                    <span>{{ ['created' => __('Added'), 'updated' => __('Changed'), 'deleted' => __('Removed'), 'erased' => __('Erased for good')][$change->action] ?? $change->action }}: @if ($name) <a class="link" href="{{ route('people.show', $change->subject) }}">{{ $name }}</a> @else {{ $change->subject instanceof App\Models\Marriage ? __('a marriage') : __('a link or detail') }} @endif</span>
                    <span class="text-sm text-soft"><bdi>{{ $who[$change->user_id] ?? __('The system') }}</bdi>, <bdi>{{ $change->created_at->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi></span>
                </li>
            @endforeach
        </ul>
    @endif
</x-admin>
