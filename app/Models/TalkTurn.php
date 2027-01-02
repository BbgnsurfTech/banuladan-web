<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One question to the AI helper and its answer. */
class TalkTurn extends Model
{
    public const UPDATED_AT = null;

    /** So many changes at once are an import, and then no earlier answer is trusted. */
    private const MANY = 2000;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['people' => 'array', 'pairs' => 'array', 'named' => 'array', 'alone' => 'boolean'];
    }

    public function talk(): BelongsTo
    {
        return $this->belongsTo(Talk::class);
    }

    /** Alike for the same words, whatever the capitals, signs and spaces. */
    public static function same(string $question): string
    {
        return sha1(Text::fold($question));
    }

    /**
     * The newest answer this member got to the same question, when it still holds. Another member never gets it, because not
     * everyone may see the same names. An answer that names nobody is asked again: the record may know more by now.
     */
    public static function earlier(User $user, string $question, ?int $talk = null): ?self
    {
        $turn = self::where('same', self::same($question))->where('locale', app()->getLocale())->where('alone', true)
            ->whereHas('talk', fn ($q) => $q->where('user_id', $user->id)->when($talk, fn ($q) => $q->whereKey($talk)))->latest('id')->first();

        return $turn && $turn->named && ! self::closed([$turn->named])[0] && ! $turn->outdated() ? $turn : null;
    }

    /** Whether the record of someone in this answer changed after it was given, or while it was worked out. */
    public function outdated(): bool
    {
        $since = Change::where('created_at', '>=', $this->created_at->copy()->subMinutes(2));
        $types = array_map(fn ($class) => (new $class)->getMorphClass(), [ParentLink::class, Marriage::class, PersonName::class]);
        if ((clone $since)->where('subject_type', (new Person)->getMorphClass())->whereIn('subject_id', $this->named)->exists()) {
            return true;
        }
        $links = $since->whereIn('subject_type', $types)->limit(self::MANY)->get(['before', 'after']);

        return $links->count() === self::MANY || $links->contains(fn (Change $one) => array_intersect($this->named, array_intersect_key(($one->before ?? []) + ($one->after ?? []), array_flip(['child_id', 'parent_id', 'first_person_id', 'second_person_id', 'person_id']))) !== []);
    }

    /**
     * Which answers may no longer be read or sent to the AI, because a name in them was hidden or taken out since.
     *
     * @param  list<int[]>  $named
     * @return list<bool>
     */
    public static function closed(array $named): array
    {
        $open = Person::where('name_hidden', false)->whereKey(array_unique(array_merge([], ...$named)))->pluck('id')->all();

        return array_map(fn (array $ids) => array_diff($ids, $open) !== [], $named);
    }
}
