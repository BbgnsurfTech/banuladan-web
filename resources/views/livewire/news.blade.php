<div>
<section class="hero">
    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-8 md:flex-row md:items-end md:justify-between md:py-12">
        <div>
            <h1>{{ __('Family life') }}</h1>
            <p class="mt-3 max-w-2xl text-lg">{{ __('Weddings, naming ceremonies, prayers for those who left us, gatherings to come, and old photographs that need a name.') }}</p>
        </div>
        <a class="button flex-none self-start md:self-auto" href="{{ route('news.new') }}">{{ __('Share news') }}</a>
    </div>
</section>
<div class="mx-auto max-w-page px-4 py-10">
    <div class="chips flex flex-wrap gap-2" role="group" aria-label="{{ __('What to show') }}">
        @foreach ($lists as $key => $text)
            <button type="button" wire:key="list-{{ $key }}" wire:click="show('{{ $key }}')" aria-pressed="{{ $list === $key ? 'true' : 'false' }}"
                class="option">{{ $text }}</button>
        @endforeach
    </div>
    @if ($posts->isEmpty())
        <x-empty icon="news" class="mt-6">{{ match ($list) {
            'coming' => __('No gathering is planned. When a date is set, it appears here.'),
            'mine' => __('You have not shared anything yet.'),
            'photographs' => __('No photograph yet. Is there an old one at home with faces nobody can name? Share it here.'),
            'stopped' => __('Nothing was taken down.'),
            default => __('No news yet. Be the first to share something with the family.'),
        } }}</x-empty>
    @endif
    <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($posts as $post) <li wire:key="post-{{ $post->id }}"><x-post-card :$post /></li> @endforeach
    </ul>
    <div class="mt-8"><x-pages :items="$posts" /></div>
</div>
</div>
