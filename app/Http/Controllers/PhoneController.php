<?php

namespace App\Http\Controllers;

use App\Support\Pages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** What a phone needs to install the site like an app. Nothing here names a relative, and no page with names is ever stored on the phone. */
class PhoneController extends Controller
{
    public function manifest(): JsonResponse
    {
        $icon = fn (string $file, int $size, string $purpose) => ['src' => asset("brand/$file"), 'sizes' => "{$size}x$size", 'type' => 'image/png', 'purpose' => $purpose];

        return response()->json([
            'id' => '/',
            'name' => config('family.name'),
            'short_name' => config('family.name'),
            'start_url' => '/?app=1',
            'scope' => '/',
            'display' => 'standalone',
            'shortcuts' => collect(Pages::tabs())->except(['start', 'more'])->map(fn (array $tab, string $page) => ['name' => $tab[0], 'url' => route($page, absolute: false), 'icons' => [$icon('app-192.png', 192, 'any')]])->values(),
            'background_color' => '#084f4f',
            'theme_color' => '#084f4f',
            'icons' => [$icon('app-192.png', 192, 'any'), $icon('app-512.png', 512, 'any'), $icon('app-mask-512.png', 512, 'maskable')],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'max-age=3600'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function offline(): Response
    {
        return response($this->page())->header('Cache-Control', 'no-cache');
    }

    public function worker(): Response
    {
        return response(view('phone.worker', ['version' => substr(md5($this->page()), 0, 10)])->render())
            ->header('Content-Type', 'text/javascript; charset=utf-8')->header('Cache-Control', 'no-cache');
    }

    private function page(): string
    {
        return view('phone.offline')->render();
    }
}
