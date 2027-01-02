<?php

namespace App\Http\Controllers;

use App\Models\Recording;
use App\Support\IdeaHelp;
use App\Support\Voices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VoiceController extends Controller
{
    /** Every answer with a file also needs setPrivate(), because Laravel marks files as public, whatever the header here says. */
    private const HEADERS = ['Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff'];

    /** One piece of a recording. The answer says how much is here, and the browser sends the next piece from there. */
    public function part(Request $request, string $token): JsonResponse
    {
        abort_unless(config('family.voices') || (config('family.ideas') && IdeaHelp::hears()), 404);
        $request->validate(['at' => 'required|integer|min:0', 'piece' => 'required|file|max:2048']);

        try {
            return response()->json(['at' => Voices::add($request->user()->id, $token, (int) $request->input('at'), $request->file('piece')->getContent())]);
        } catch (RuntimeException $e) {
            return response()->json(['problem' => $e->getMessage()], 422);
        }
    }

    /** Whoever uploads it can hear it before it is saved. */
    public function unfinished(Request $request, string $token): BinaryFileResponse
    {
        $file = Voices::part($request->user()->id, $token);
        abort_unless(config('family.voices') && is_file($file), 404);

        return response()->file($file, ['Content-Type' => Voices::typeOf((string) file_get_contents($file, length: 64)) ?? 'application/octet-stream', 'Cache-Control' => 'private, no-store'] + self::HEADERS)->setPrivate();
    }

    /** Someone who may not hear it gets the same answer as for a recording that does not exist. */
    public function play(Request $request, Recording $recording): BinaryFileResponse
    {
        abort_unless(config('family.voices') && $recording->heardByViewer($request->user()) && is_file(Voices::path($recording->file)), 404);
        $headers = ['Content-Type' => $recording->type] + self::HEADERS;
        if (! $request->boolean('download')) {
            return response()->file(Voices::path($recording->file), $headers)->setPrivate();
        }
        abort_unless($recording->keptBy($request->user()), 404);

        return response()->download(Voices::path($recording->file), (Str::slug($recording->title) ?: 'recording').'.'.pathinfo($recording->file, PATHINFO_EXTENSION), $headers)->setPrivate();
    }
}
