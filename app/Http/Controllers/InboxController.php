<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InboxController extends Controller
{
    // Atgriež lietotāja personīgo adresi (izveido kodu pirmajā reizē)
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->inbox_token) {
            $user->forceFill([
                'inbox_token' => Str::lower(Str::random(8)),
            ])->save();
        }

        $base = config('inbox.address');
        $local = Str::before($base, '@');
        $domain = Str::after($base, '@');

        return response()->json([
            'address' => "{$local}+{$user->inbox_token}@{$domain}",
        ]);
    }
}