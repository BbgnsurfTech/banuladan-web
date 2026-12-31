<?php

namespace App\Models;

use App\Notifications\FamilyMail;
use App\Support\Kinship;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Someone without an invitation says who they are. A custodian then finds their record and confirms it. */
class Claim extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['missing' => 'array', 'asked_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The name they chose in the family tree: their own, or the closest forefather or foremother who is in the record. */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** Changes when they choose again, so nobody says yes to something they have not read. */
    public function choice(): string
    {
        return md5($this->person_id.json_encode($this->missing));
    }

    /** Says yes to the name they chose. Names that are missing are first added to the record, as corrections of theirs. */
    public static function admitAsChosen(int $id, string $choice, User $by, string $field): Person
    {
        try {
            [$user, $person] = DB::transaction(function () use ($id, $choice, $by, $field) {
                $claim = self::where('status', 'waiting')->lockForUpdate()->findOrFail($id);
                $person = $claim->person;
                if (! $person || $claim->choice() !== $choice) {
                    throw ValidationException::withMessages([$field => __('They have chosen something else in the meantime. Please look again.')]);
                }
                if (! $by->caresFor($person)) {
                    throw ValidationException::withMessages([$field => __('Another custodian looks after this house. They or an elder can confirm it.')]);
                }
                foreach ($claim->missing ?? [] as $new) {
                    $change = ChangeRequest::create(['person_id' => $person->id, 'user_id' => $claim->user_id, 'kind' => 'child', 'details' => $new]);
                    $change->approve($by);
                    $person = $change->made;
                }

                return [self::join($id, $person, $by, $field), $person];
            });
        } catch (Throwable $problem) {
            app(Kinship::class)->forget();
            throw $problem;
        }
        self::welcome($user);

        return $person;
    }

    /** Joins the account to a name in the record and lets its owner in. A problem is reported on the given field of a form. */
    public static function admit(int $id, Person $person, User $by, string $field): void
    {
        self::welcome(self::join($id, $person, $by, $field));
    }

    private static function join(int $id, Person $person, User $by, string $field): User
    {
        return DB::transaction(function () use ($id, $person, $by, $field) {
            $claim = self::where('status', 'waiting')->lockForUpdate()->findOrFail($id);
            if (User::where('person_id', $person->id)->exists()) {
                throw ValidationException::withMessages([$field => __('This person already has an account.')]);
            }
            if (! $claim->user->hasVerifiedEmail()) {
                throw ValidationException::withMessages([$field => __('Their email address is not confirmed yet.')]);
            }
            $claim->update(['status' => 'approved', 'decided_by_id' => $by->id]);
            $claim->user->forceFill(['person_id' => $person->id, 'approved_at' => now()])->save();

            return $claim->user;
        });
    }

    private static function welcome(User $user): void
    {
        FamilyMail::deliver($user, fn () => [
            'subject' => __('You can come in'),
            'lines' => [__('A custodian confirmed who you are. You can now see the family record.')],
            'button' => __('Open the family record'),
            'url' => route('people'),
        ]);
    }
}
