<div>
<section class="hero">
    <div class="mx-auto max-w-page px-4 py-8 md:py-12">
        <h1>{{ __('Branches of the family') }}</h1>
        <p class="mt-3 max-w-2xl text-lg">{{ __('Every branch has a page of its own, with its houses, its custodians and its news. They are listed by name.') }}</p>
    </div>
</section>
<div class="mx-auto max-w-page px-4 py-10">
    <x-my-book class="mb-6 max-w-2xl" />
    @if ($branches->isEmpty()) <x-empty icon="branches">{{ __('The record does not show yet where the family divides into branches.') }}</x-empty> @endif
    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($branches as $branch)
            <li>
                <a href="{{ route($branch->children_count && ! $branch->concealed() ? 'branches.show' : 'people.show', $branch) }}" class="flex h-full flex-col surface p-5">
                    <span class="text-xl leading-snug font-semibold wrap-anywhere">{{ $branch->displayName() }}</span>
                    @if ($latin = $branch->latinName()) <span class="latin">{{ $latin }}</span> @endif
                    <span class="mt-3 text-soft">@if ($branch->children_count){{ __('Children: :count', ['count' => $branch->children_count]) }}, {{ mb_lcfirst(__('Names recorded: :count', ['count' => number_format($names[$branch->id])])) }}@else{{ __('no children recorded yet') }}@endif</span>
                </a>
            </li>
        @endforeach
    </ul>
    @if ($root) <x-book :person="$root" class="mt-8 max-w-2xl" :title="__('Family book')" :text="__('The history and all names of the whole family in one book, to print. For one branch or house, open its page.')" /> @endif
    <p class="mt-8 max-w-2xl text-soft">{{ __('The numbers only say how much is written down so far. A branch with few names has not sent its list yet.') }}</p>
</div>
</div>
