<?php

namespace App\Http\Controllers;

use App\Models\EmailSuggestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SuggestionController extends Controller
{
    private const CATEGORIES = ['Izklaide', 'Veselība', 'Mākonis', 'Cits'];

    // Neapstiprināto ieteikumu saraksts
    public function index(Request $request): JsonResponse
    {
        $suggestions = EmailSuggestion::where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->map(fn ($s) => $this->present($s));

        return response()->json($suggestions->values());
    }

    // Apstiprina ieteikumu: izveido īstu abonementu (ar iespēju laboti datus)
    public function accept(Request $request, int $id): JsonResponse
    {
        $suggestion = $this->findPending($request, $id);

        // Ja lauks nav nosūtīts, izmanto no e-pasta izvilkto vērtību
        $request->merge([
            'name' => $request->input('name', $suggestion->name),
            'amount' => $request->input('amount', $suggestion->amount),
            'next_payment' => $request->input(
                'next_payment',
                $suggestion->next_payment?->format('Y-m-d')
            ),
        ]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01|max:99999',
            'next_payment' => 'required|date_format:Y-m-d',
            'category' => ['sometimes', Rule::in(self::CATEGORIES)],
            'remind_days_before' => ['sometimes', Rule::in([1, 3, 7, 14])],
            'rarely_used' => 'sometimes|boolean',
        ]);

        $subscription = DB::transaction(function () use ($request, $suggestion, $data) {
            $subscription = $request->user()->subscriptions()->create([
                'name' => $data['name'],
                'amount' => $data['amount'],
                'next_payment' => $data['next_payment'],
                'category' => $data['category'] ?? 'Cits',
                'remind_days_before' => $data['remind_days_before'] ?? 3,
                'rarely_used' => $data['rarely_used'] ?? false,
            ]);

            $suggestion->update(['status' => 'accepted']);

            return $subscription;
        });

        return response()->json($subscription, 201);
    }

    // Noraida ieteikumu
    public function reject(Request $request, int $id): JsonResponse
    {
        $suggestion = $this->findPending($request, $id);
        $suggestion->update(['status' => 'rejected']);

        return response()->json(['message' => 'Ieteikums noraidīts.']);
    }

    private function findPending(Request $request, int $id): EmailSuggestion
    {
        return EmailSuggestion::where('user_id', $request->user()->id)
            ->where('status', 'pending')
            ->findOrFail($id); // cita lietotāja vai jau apstrādāts ieteikums → 404
    }

    private function present(EmailSuggestion $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'amount' => $s->amount !== null ? (float) $s->amount : null,
            'next_payment' => $s->next_payment?->format('Y-m-d'),
            'sender' => $s->sender,
        ];
    }
}