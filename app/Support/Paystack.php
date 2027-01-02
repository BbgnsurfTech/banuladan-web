<?php

namespace App\Support;

use App\Models\BookOrder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Payments through the family's own Paystack account. The payer types card and bank details on Paystack's page, never here.
 * Whether something was paid is always asked from Paystack itself, so a message that only claims it changes nothing.
 */
class Paystack
{
    private const URL = 'https://api.paystack.co';

    public static function ready(): bool
    {
        return filled(config('family.paystack.key'));
    }

    /** With a test key no money moves, so only administrators may use it. */
    public static function testing(): bool
    {
        return str_contains((string) config('family.paystack.key'), '_test_');
    }

    /** @throws RuntimeException when Paystack does not accept the key */
    public static function check(string $key): void
    {
        // Asks for a payment that does not exist. Only a wrong key is refused for it.
        $answer = self::ask(fn (PendingRequest $http) => $http->get('/transaction/verify/key-check'), $key);
        if (in_array($answer->status(), [401, 403], true)) {
            throw new RuntimeException(__('Paystack did not accept this key. Copy it again.'));
        }
        if ($answer->serverError()) {
            throw new RuntimeException(__('Paystack does not answer now. Please try again later.'));
        }
    }

    /** @return string the page of Paystack where this is paid */
    public static function start(BookOrder $order, string $email): string
    {
        $answer = self::ask(fn (PendingRequest $http) => $http->post('/transaction/initialize', [
            'amount' => (string) ($order->amount * 100), // in kobo
            'currency' => $order->currency, 'email' => $email, 'reference' => $order->reference,
            'callback_url' => route('books.paid'),
            'metadata' => json_encode(['cancel_action' => route('branches.show', $order->person)]),
        ]));
        $url = (string) $answer->json('data.authorization_url');
        if (! $answer->successful() || $answer->json('status') !== true || ! preg_match('~^https://([a-z0-9-]+\.)*paystack\.com/~', $url)) {
            report(new RuntimeException('Paystack did not start a payment: '.$answer->status().' '.$answer->json('message')));
            throw new RuntimeException(__('The payment could not be started. Nothing was charged. Please tell an administrator.'));
        }

        return $url;
    }

    /** @return array<string, mixed>|null what Paystack knows about this payment */
    public static function find(string $reference): ?array
    {
        $answer = self::ask(fn (PendingRequest $http) => $http->get('/transaction/verify/'.rawurlencode($reference)));
        if ($answer->serverError() || in_array($answer->status(), [401, 403, 429], true)) {
            throw new RuntimeException(__('Paystack does not answer now. Please try again later.'));
        }

        return $answer->successful() && $answer->json('status') === true ? $answer->json('data') : null;
    }

    private static function ask(callable $call, ?string $key = null): Response
    {
        try {
            return $call(Http::baseUrl(self::URL)->withToken($key ?? (string) config('family.paystack.key'))->acceptJson()->timeout(25)->connectTimeout(10)->withoutRedirecting());
        } catch (ConnectionException) {
            throw new RuntimeException(__('Paystack does not answer now. Please try again later.'));
        }
    }
}
