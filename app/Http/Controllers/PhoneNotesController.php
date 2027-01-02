<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Support\Push;
use Base64Url\Base64Url;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/** The browser brings here the address at which it can be reached. Also later by itself, because a phone sometimes gets a new one. */
class PhoneNotesController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(Push::on(), 404);
        $length = fn (int $bytes) => function (string $name, mixed $value, callable $fail) use ($bytes) {
            try {
                $right = is_string($value) && strlen(Base64Url::decode($value)) === $bytes;
            } catch (Throwable) {
                $right = false;
            }
            $right || $fail('wrong');
        };
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000', fn ($name, $value, $fail) => is_string($value) && Push::allows($value) || $fail('wrong')],
            'keys.p256dh' => ['required', 'string', 'max:200', $length(65)],
            'keys.auth' => ['required', 'string', 'max:100', $length(16)],
        ]);
        $old = Device::here($request->user());
        $device = Push::keep($request->user(), $data['endpoint'], ['p256dh' => $data['keys']['p256dh'], 'auth' => $data['keys']['auth']]);
        $old && ! $old->is($device) && $old->delete();

        return response()->json(['on' => true])->withCookie(cookie()->forever(Device::COOKIE, (string) $device->id));
    }
}
