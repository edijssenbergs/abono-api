<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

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

    // E-pasta maiņa (Mans profils)
    public function updateEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->email = $data['email'];
        $user->save();

        return response()->json(['email' => $user->email]);
    }

    // Paroles maiņa (Mans profils), prasa esošo paroli
    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Esošā parole nav pareiza.',
                'errors' => ['current_password' => ['Esošā parole nav pareiza.']],
            ], 422);
        }

        $user->password = $data['password'];
        $user->save();

        // Izraksta no citām ierīcēm, šī paliek pieteikta
        $current = $user->currentAccessToken();
        if ($current instanceof PersonalAccessToken) {
            $user->tokens()->where('id', '!=', $current->id)->delete();
        }

        return response()->json(['message' => 'Parole nomainīta.']);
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