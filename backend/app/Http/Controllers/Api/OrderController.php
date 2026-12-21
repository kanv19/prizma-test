<?php

namespace App\Http\Controllers\Api;

use App\Enums\DemoScenario;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\DemoScenarioApplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function scenarios(): JsonResponse
    {
        return response()->json([
            'default' => DemoScenario::DEFAULT->value,
            'items' => array_map(fn (DemoScenario $scenario): array => [
                'code' => $scenario->value,
                'title' => $scenario->title(),
                'description' => $scenario->description(),
            ], DemoScenario::cases()),
        ]);
    }

    public function show(Request $request, Order $order, DemoScenarioApplier $applier): OrderResource
    {
        $validated = $request->validate([
            'scenario' => ['nullable', Rule::enum(DemoScenario::class)],
        ]);

        $scenario = DemoScenario::tryFrom($validated['scenario'] ?? '') ?? DemoScenario::DEFAULT;

        return new OrderResource($applier->apply($order, $scenario), $scenario);
    }

    public function invoice(Order $order): StreamedResponse
    {
        $invoice = $order->invoice;

        abort_if($invoice === null || ! Storage::disk('local')->exists($invoice->storage_path), 404, 'Счёт ещё не выставлен.');

        return Storage::disk('local')->download(
            $invoice->storage_path,
            "schet-{$invoice->number}.pdf",
            ['Content-Type' => 'application/pdf'],
        );
    }
}
