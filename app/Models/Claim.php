<?php

namespace App\Models;

use App\Notifications\FamilyMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Someone without an invitation says who they are. A custodian then finds their record and confirms it. */
class Claim extends Model
{
    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Joins the account to a name in the record and lets its owner in. A problem is reported on the given field of a form. */
    public static function admit(int $id, Person $person, User $by, string $field): void
    {
        $user = DB::transaction(function () use ($id, $person, $by, $field) {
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

        FamilyMail::deliver($user, fn () => [
            'subject' => __('You can come in'),
            'lines' => [__('A custodian confirmed who you are. You can now see the family record.')],
            'button' => __('Open the family record'),
            'url' => route('people'),
        ]);
    }
}
