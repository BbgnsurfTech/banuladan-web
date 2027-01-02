<?php

namespace App\Models;

use App\Enums\Note;
use App\Notifications\FamilyMail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;

/** A relative, with or without an account, asks to be hidden, taken out or put right, or what is kept about them. */
class PrivacyRequest extends Model implements HasLocalePreference
{
    use Notifiable;

    /** Months that an answered request is kept. */
    public const MONTHS = 12;

    protected $guarded = [];

    protected $attributes = ['status' => 'waiting', 'answer' => null, 'decided_by_id' => null];

    /** @return array<string, string> */
    public static function wishes(): array
    {
        return [
            'hide' => __('Hide the name from members'),
            'remove' => __('Take the name or something else out'),
            'correct' => __('Put something right'),
            'copy' => __('Tell me what is kept about me'),
            'other' => __('Something else'),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** Custodians answer for their houses. Elders and administrators answer for everyone, and for those whose name nobody has found yet. */
    public function scopeToDecide(Builder $query, User $user): void
    {
        $query->where('status', 'waiting');
        if (! $user->overseesAll()) {
            $query->whereIn('person_id', $user->house());
        }
    }

    /** The email says only that someone asks, because it is read outside the platform. */
    public function tell(): void
    {
        $who = User::whereNotNull('approved_at')->whereIn('role', ['custodian', 'elder', 'admin'])->get()
            ->filter(fn (User $user) => $user->overseesAll() || ($this->person && $user->caresFor($this->person)));
        FamilyMail::deliver($who, fn () => [
            'subject' => __('Someone asks about their privacy'),
            'lines' => [__('A relative asks to hide, remove or correct something, or what is kept about them. Please answer within :days days.', ['days' => config('family.privacy_days')])],
            'button' => __('Open the requests'),
            'url' => route('requests').'#privacy',
        ], [Note::Work, fn () => __('Someone asks about their privacy')]);
    }

    public function settle(User $by, string $answer): bool
    {
        $this->update(['status' => 'done', 'answer' => $answer, 'decided_by_id' => $by->id]);

        return FamilyMail::deliver($this, fn () => [
            'subject' => __('About what you asked'),
            'lines' => [__('You asked about your privacy on the site of the :family family. This is the answer:', ['family' => config('family.name')])],
            'quote' => $answer,
            'button' => __('Read about your privacy'),
            'url' => route('privacy'),
        ]);
    }

    public function preferredLocale(): string
    {
        return $this->locale ?? config('family.locale');
    }
}
