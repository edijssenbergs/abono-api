<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    // Lietotāja datu eksports (VDAR: tiesības saņemt savus datus)
    public function export(Request $request): JsonResponse
    {
        $user = $request->user();

        $subscriptions = $user->subscriptions()
            ->orderBy('next_payment')
            ->get()
            ->map(fn ($s) => [
                'name' => $s->name,
                'amount' => $s->amount,
                'next_payment' => $s->next_payment->format('Y-m-d'),
                'rarely_used' => (bool) $s->rarely_used,
                'category' => $s->category,
                'remind_days_before' => $s->remind_days_before,
            ]);

        return response()->json([
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'registered_at' => $user->created_at?->toIso8601String(),
            ],
            'subscriptions' => $subscriptions,
        ]);
    }

    // Konta dzēšana (VDAR: tiesības uz dzēšanu)
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->tokens()->delete();   // atslēdz visas ierīces
        $user->delete();             // abonementi dzēšas līdzi (cascade)

        return response()->json(['message' => 'Konts un visi dati ir dzēsti.']);
    }
}