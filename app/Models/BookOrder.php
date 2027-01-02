<?php

namespace App\Models;

use App\Enums\Note;
use App\Notifications\FamilyMail;
use App\Support\FrontPage;
use App\Support\Kinship;
use App\Support\Paystack;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A family book that someone wants to download. It opens once it is paid, for the days that the administrator chose. */
class BookOrder extends Model
{
    public const PAYSTACK = 'paystack';

    public const HAND = 'hand';

    /** How much of the family a book holds. Each has its own price. */
    public const LEVELS = ['whole', 'branch', 'house'];

    protected $guarded = [];

    protected $attributes = ['paid_at' => null, 'until' => null, 'by' => null, 'test' => false, 'given_by_id' => null, 'note' => null, 'cancelled_at' => null, 'cancelled_by_id' => null];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'datetime', 'until' => 'datetime', 'test' => 'boolean', 'cancelled_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function givenBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePaid(Builder $query): void
    {
        $query->whereNotNull('paid_at');
    }

    /** What is income: paid with real money, and not given back. The method counts() says the same about one payment. */
    public function scopeCounted(Builder $query): void
    {
        $query->whereNotNull('paid_at')->where('test', false)->whereNull('cancelled_at');
    }

    /** @return array<string, string> */
    public static function levels(): array
    {
        return ['whole' => __('The whole family'), 'branch' => __('One branch of the family'), 'house' => __('One house inside a branch')];
    }

    /** Someone whose descendants reach into several branches, such as the wife of the founder, has a book of the whole family. */
    public static function level(Person $person): string
    {
        $kinship = app(Kinship::class);
        $branches = FrontPage::load()->branches()->modelKeys();
        $inside = count(array_intersect($branches, $kinship->descendants($person->id)));
        if ($inside > 1 || in_array($person->id, [$kinship->root(), $kinship->founder()], true)) {
            return 'whole';
        }

        return $inside || array_intersect($branches, [$person->id, ...$kinship->couples()[$person->id] ?? []]) ? 'branch' : 'house';
    }

    public static function price(Person $person): int
    {
        return (int) config('family.book.'.self::level($person));
    }

    public static function begin(User $user, Person $person, ?int $amount = null): self
    {
        return self::create([
            'reference' => 'book-'.Str::lower(Str::random(20)), 'user_id' => $user->id, 'person_id' => $person->id,
            'level' => self::level($person), 'amount' => $amount ?? self::price($person), 'currency' => config('family.paystack.currency'),
        ]);
    }

    /** What lets this reader download this book now. */
    public static function open(User $user, Person $person): ?self
    {
        return self::paid()->where('user_id', $user->id)->where('person_id', $person->id)->where('until', '>', now())->latest('until')->first();
    }

    /** Asks Paystack about what this reader started and did not come back from, for example because the phone lost its connection. */
    public static function settleFor(User $user): void
    {
        if (Paystack::ready()) {
            self::whereNull('paid_at')->where('user_id', $user->id)->where('created_at', '>', now()->subDays(3))->latest('id')->limit(3)->get()
                ->each(fn (self $order) => rescue(fn () => $order->settle(), report: false));
        }
    }

    /** Opens the book when Paystack says that the whole price was paid. */
    public function settle(): bool
    {
        if ($this->paid_at) {
            return true;
        }
        $paid = Paystack::find($this->reference);
        if (($paid['status'] ?? null) !== 'success' || ($paid['reference'] ?? null) !== $this->reference
            || ($paid['currency'] ?? null) !== $this->currency || (int) ($paid['amount'] ?? 0) < $this->amount * 100) {
            return false;
        }

        return $this->pay(['by' => self::PAYSTACK, 'test' => ($paid['domain'] ?? null) !== 'live']);
    }

    /** @param array<string, mixed> $how */
    public function pay(array $how): bool
    {
        // Paystack and the payer can both report it at the same moment. Only the first one counts, and sends the receipt.
        $first = self::whereKey($this->id)->whereNull('paid_at')->update([...$how, 'paid_at' => now(), 'until' => now()->addDays((int) config('family.book.days'))]);
        $this->refresh();
        if ($first && $this->user) {
            FamilyMail::deliver($this->user, fn () => [
                'subject' => __('Your family book is open'),
                'lines' => [
                    __('Your payment of :amount has arrived. Thank you.', ['amount' => FundEntry::money($this->amount)]),
                    __('You can download the book until :day, as often as you need.', ['day' => $this->lastDay()]),
                    __('Receipt number: :number', ['number' => $this->reference]),
                ],
                'quote' => $this->title(), 'button' => __('Open my family books'), 'url' => route('books'),
            ], [Note::Mine, fn () => __('Your family book is open')]);
        }

        return true;
    }

    public function cancel(User $by): void
    {
        $this->update(['cancelled_at' => now(), 'cancelled_by_id' => $by->id, 'until' => now()]);
    }

    /** Takes a cancelling back. The book is open again for the rest of its days. */
    public function restore(): void
    {
        $this->update(['cancelled_at' => null, 'cancelled_by_id' => null, 'until' => $this->paid_at->addDays((int) config('family.book.days'))]);
    }

    public function counts(): bool
    {
        return $this->paid_at && ! $this->test && ! $this->cancelled_at;
    }

    /** How the money came in. */
    public function way(): string
    {
        return $this->by === self::HAND ? __('Written by :name', ['name' => $this->givenBy?->name ?? __('Someone who left')]) : 'Paystack';
    }

    public function isOpen(): bool
    {
        return $this->paid_at && $this->until?->isFuture() && $this->person;
    }

    public function lastDay(): string
    {
        return $this->until->timezone(config('family.timezone'))->format('d/m/Y');
    }

    public function title(): string
    {
        return $this->person && ! $this->person->concealed() ? __('The house of :name', ['name' => $this->person->displayName()]) : __('Family book');
    }
}
