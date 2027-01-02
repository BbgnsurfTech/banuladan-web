<x-admin :title="__('Administration')" :intro="__('Everything here can be changed without touching the code.')">
    @if ($todo)
        <section class="mb-8 rounded-xl border-[1.5px] border-clay p-5">
            <h2>{{ __('Needs your attention') }}</h2>
            <ul class="mt-2">
                @foreach ($todo as $page => $text) <li><a class="link flex min-h-11 items-center" href="{{ route($page) }}">{{ $text }}</a></li> @endforeach
            </ul>
        </section>
    @endif
    <ul class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ($numbers as [$text, $count, $url])
            <li><a href="{{ $url }}" class="card block h-full hover:border-frame hover:bg-tint"><span class="display block text-4xl">{{ number_format($count) }}</span>{{ $text }}</a></li>
        @endforeach
    </ul>
    <h2 class="mt-12">{{ __('What you can do') }}</h2>
    <ul class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach ([
            'admin.analytics' => [__('Analytics'), __('Charts of the family and of the use of the site, to save as PDF or Excel.')],
            'admin.access' => [__('Access and custodians'), __('Invite custodians, choose their house, and switch access on or off.')],
            'admin.site' => [__('Site settings'), __('The name of the site, its first language, who may join, and the family market.')],
            'admin.front-page' => [__('Front page'), __('The title and the story that visitors read, in each language.')],
            'admin.books' => [__('Paid family books'), __('What a book costs, the Paystack account, and who has paid.')],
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
        ] as $page => [$name, $text])
            <li><a href="{{ route($page) }}" class="card block h-full hover:border-frame hover:bg-tint">
                <span class="block text-lg font-semibold">{{ $name }}</span><span class="block text-soft">{{ $text }}</span>
                @isset($state[$page]) <span class="mt-2 block text-sm font-semibold text-teal"><bdi>{{ $state[$page] }}</bdi></span> @endisset
            </a></li>
        @endforeach
    </ul>
    @if ($changes->isNotEmpty())
        <h2 class="mt-12">{{ __('Latest changes in the record') }}</h2>
        <ul class="mt-3 divide-y divide-line">
            @foreach ($changes as $change)
                @php($name = $change->subject instanceof App\Models\Person ? $change->subject->displayName() : null)
                <li class="flex flex-wrap items-baseline justify-between gap-x-4 py-3">
                    <span>{{ ['created' => __('Added'), 'updated' => __('Changed'), 'deleted' => __('Removed'), 'erased' => __('Erased for good')][$change->action] ?? $change->action }}: @if ($name) <a class="link" href="{{ route('people.show', $change->subject) }}">{{ $name }}</a> @else {{ $change->subject instanceof App\Models\Marriage ? __('a marriage') : __('a link or detail') }} @endif</span>
                    <span class="text-sm text-soft"><bdi>{{ $who[$change->user_id] ?? __('The system') }}</bdi>, <bdi>{{ $change->created_at->timezone(config('family.timezone'))->format('d/m/Y H:i') }}</bdi></span>
                </li>
            @endforeach
        </ul>
    @endif
</x-admin>
