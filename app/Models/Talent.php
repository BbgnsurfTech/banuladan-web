<?php

namespace App\Models;

use App\Enums\Audience;
use App\Enums\Field;
use App\Enums\Level;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One job, education or skill that a member wrote about themselves. Nobody can write one for someone else. */
class Talent extends Model
{
    public const KINDS = ['work', 'education', 'skill'];

    public const PER_MEMBER = 60;

    // Laravel takes "talent" for a word without a plural.
    protected $table = 'talents';

    protected $guarded = [];

    protected $attributes = ['current' => false, 'level' => null, 'place' => null, 'town' => null, 'from_year' => null, 'to_year' => null];

    protected function casts(): array
    {
        return ['field' => Field::class, 'level' => Level::class, 'audience' => Audience::class, 'current' => 'boolean', 'from_year' => 'integer', 'to_year' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Talent $talent) {
            $talent->name_key = self::key($talent->name);
            $talent->place_key = $talent->place ? self::key($talent->place) : null;
            $words = [$talent->name, $talent->place, $talent->town];
            foreach (array_keys(config('family.locales')) as $locale) {
                array_push($words, $talent->field->label($locale), $talent->level?->label($locale));
            }
            $talent->search_text = ' '.Text::fold(implode(' ', array_filter($words)));
        });
    }

    /** The same for "Primary Health Care" and "primary health-care". */
    public static function key(string $text): string
    {
        return mb_substr(Text::fold($text) ?: mb_strtolower(trim($text)), 0, 80);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * What this member may read: their own, what is for all members, and what close family wrote for close family.
     * Nothing of someone whose access is switched off, who is not joined to a name, or whose name is hidden.
     */
    public function scopeSeenBy(Builder $query, User $viewer): void
    {
        $query->where(fn (Builder $q) => $q->where('talents.user_id', $viewer->id)
            ->orWhere('talents.audience', Audience::Members)
            ->orWhere(fn (Builder $q) => $q->where('talents.audience', Audience::Close)->whereIn('talents.user_id', $viewer->closeWriters())))
            ->whereHas('user', fn (Builder $q) => $q->whereNotNull('approved_at')->whereHas('person', fn (Builder $p) => $p->where('name_hidden', false)));
    }

    /** Work comes first, then education, then skills. What someone does now comes before what they did. */
    public function scopeInOrder(Builder $query): void
    {
        $query->orderByRaw("case kind when 'work' then 0 when 'education' then 1 else 2 end")->orderByDesc('current')
            ->orderByRaw('coalesce(to_year, from_year, 0) desc')->orderBy('name')->orderBy('id');
    }

    /** "2015 to 2020", "since 2020" or "2020". */
    public function years(): ?string
    {
        return match (true) {
            $this->current => $this->from_year ? __('since :year', ['year' => $this->from_year]) : ($this->kind === 'work' ? __('now') : __('still learning')),
            $this->from_year && $this->to_year && $this->from_year !== $this->to_year => __(':from to :to', ['from' => $this->from_year, 'to' => $this->to_year]),
            default => ($year = $this->to_year ?? $this->from_year) ? (string) $year : null,
        };
    }

    /** The employer or school, town and years. @return string[] */
    public function facts(): array
    {
        return array_values(array_filter([$this->level?->label(), $this->place, $this->town, $this->years()]));
    }
}
