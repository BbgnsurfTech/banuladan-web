<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** A form that someone started and has not sent. It is private: not even an administrator sees it on the site. */
class Draft extends Model
{
    public const DAYS = 90;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    /** What My page lists: drafts of forms on other pages, each with a title, a few of its words and the way back. */
    public static function listFor(User $user): Collection
    {
        $drafts = self::where('user_id', $user->id)->latest('updated_at')->get();
        $of = fn (string $kind) => $drafts->map(fn (self $draft) => str_starts_with($draft->form, "$kind-") ? (int) substr($draft->form, strlen($kind) + 1) : 0)->filter()->all();
        $people = Person::whereIn('id', [...$of('suggest'), ...$of('list')])->get()->keyBy('id');
        $questions = RecordQuestion::whereIn('id', $of('answer'))->whereNull('settled_at')->get()->keyBy('id');
        $shops = Shop::where('user_id', $user->id)->whereIn('id', $of('shop'))->get()->keyBy('id');

        return $drafts->map(function (self $draft) use ($people, $shops, $questions) {
            [$kind, $id] = explode('-', $draft->form, 2) + [1 => ''];
            $data = $draft->data;
            [$title, $url, $words] = match (true) {
                $kind === 'suggest' && isset($people[$id]) && ! $people[$id]->concealed() => [__('Correction for :name', ['name' => $people[$id]->displayName()]), route('people.suggest', $people[$id]), [$data['name'] ?? '', ...array_column($data['people'] ?? [], 'name'), $data['note'] ?? '']],
                $kind === 'list' && isset($people[$id]) && ! $people[$id]->concealed() => [__('Family list for :name', ['name' => $people[$id]->displayName()]), route('people.list', $people[$id]), [$data['text'] ?? '', ...array_column($data['rows'] ?? [], 'name')]],
                $kind === 'shop' && $id === 'new' && config('family.market') => [__('New advert'), route('market.new'), [$data['about']['name'] ?? '']],
                $kind === 'shop' && isset($shops[$id]) && config('family.market') => [__('Changes to my advert :name', ['name' => $shops[$id]->name]), route('market.edit', $shops[$id]), [$data['ware']['name'] ?? '']],
                $kind === 'opening' && $id === 'new' && config('family.opportunities') => [__('New opportunity'), route('opportunities.new'), [$data['about']['title'] ?? '', $data['about']['about'] ?? '']],
                $kind === 'idea' && config('family.ideas') => [__('New suggestion'), route('ideas'), [$data['title'] ?? '', $data['text'] ?? '']],
                $kind === 'post' && $id === 'new' && config('family.news') => [__('New announcement'), route('news.new'), [...array_column($data['texts'] ?? [], 'title'), $data['facts'] ?? '']],
                $kind === 'voice' && $id === 'new' && config('family.voices') => [__('New recording'), route('voices.new'), [$data['title'] ?? '', $data['about'] ?? '']],
                $kind === 'answer' && isset($questions[$id]) && config('family.office') => [__('My answer to a question about the record'), route('records', ['open' => $id]), [$data['note'] ?? '']],
                default => [null, null, []],
            };

            return $title ? ['id' => $draft->id, 'title' => $title, 'url' => $url, 'words' => mb_strimwidth(implode(', ', array_filter($words, filled(...))), 0, 120, '…'), 'at' => $draft->updated_at] : null;
        })->filter()->values();
    }
}
