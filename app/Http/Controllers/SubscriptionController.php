<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    private const CATEGORIES = ['Izklaide', 'Veselība', 'Mākonis', 'Cits'];

    // S-05: abonementu saraksts (tikai pieteikušā lietotāja)
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()
            ->subscriptions()
            ->orderBy('next_payment')
            ->get();

        return response()->json($items);
    }

    // S-07: pievienot abonementu
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $subscription = $request->user()->subscriptions()->create($data);

        return response()->json($subscription, 201);
    }

    // S-08: viena abonementa detaļas
    public function show(Request $request, Subscription $subscription): JsonResponse
    {
        $this->checkOwner($request, $subscription);

        return response()->json($subscription);
    }

    // S-08: rediģēt abonementu
    public function update(Request $request, Subscription $subscription): JsonResponse
    {
        $this->checkOwner($request, $subscription);

        $data = $request->validate($this->rules());
        $subscription->update($data);

        return response()->json($subscription);
    }

    // S-09: dzēst abonementu
    public function destroy(Request $request, Subscription $subscription): JsonResponse
    {
        $this->checkOwner($request, $subscription);

        $subscription->delete();

        return response()->json(['message' => 'Izdzēsts.']);
    }

    // Validācijas noteikumi (tādi paši kā lietotnes formā)
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'next_payment' => ['required', 'date_format:Y-m-d'],
            'rarely_used' => ['sometimes', 'boolean'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'remind_days_before' => ['sometimes', 'integer', 'min:0', 'max:30'],
        ];
    }

    // Cita lietotāja abonementu nevar redzēt vai mainīt
    private function checkOwner(Request $request, Subscription $subscription): void
    {
        abort_if($subscription->user_id !== $request->user()->id, 404);
    }
}