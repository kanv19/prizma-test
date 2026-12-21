<?php

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProcessingStatus;
use App\Models\Order;
use App\Models\Payer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Загружает учебную заявку из database/data/order.json и учебный PDF-счёт.
 * Сидер идемпотентен: повторный запуск пересоздаёт заявку.
 */
class TrainingOrderSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<string, mixed> $data */
        $data = json_decode(file_get_contents(database_path('data/order.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            Order::query()->where('number', $data['number'])->delete();

            $payer = Payer::query()->updateOrCreate(
                ['inn' => $data['payer']['inn'], 'name' => $data['payer']['name']],
                [
                    'kpp' => $data['payer']['kpp'],
                    'address' => $data['payer']['address'],
                    'email' => $data['payer']['email'],
                    'is_fictional' => $data['payer']['isFictional'],
                    'note' => $data['payer']['note'],
                ],
            );

            $receivedAt = Carbon::parse('2026-12-18 09:40:00');

            $order = Order::query()->create([
                'number' => $data['number'],
                'payer_id' => $payer->id,
                'processing_status' => ProcessingStatus::Matching,
                'payment_status' => $data['paymentStatus'] === 'paid' ? PaymentStatus::Paid : PaymentStatus::Unpaid,
                'currency' => $data['currency'],
                'manager_name' => 'Учебный менеджер',
                'manager_email' => 'manager@example.com',
                'received_at' => $receivedAt,
            ]);

            foreach ($data['items'] as $item) {
                $status = ItemStatus::from($item['status']);

                $order->items()->create([
                    'position' => $item['id'],
                    'client_name' => $item['clientName'],
                    'supplier_name' => $item['supplierName'],
                    'supplier_sku' => $item['supplierSku'],
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'unit_price_kopecks' => $item['unitPriceKopecks'],
                    'line_total_kopecks' => $item['lineTotalKopecks'],
                    'shipping_eta' => $item['shippingEta'],
                    'status' => $status,
                    'note' => $status === ItemStatus::Pending
                        ? 'Ищем у поставщиков товар с нужными параметрами. После подбора выставим на него дополнительный счёт.'
                        : null,
                ]);
            }

            $storagePath = 'invoices/'.$data['invoice']['filename'];
            Storage::disk('local')->put($storagePath, file_get_contents(database_path('data/'.$data['invoice']['filename'])));

            $matchedCount = collect($data['items'])->where('status', 'matched')->count();

            $order->invoice()->create([
                'number' => $data['invoice']['number'],
                'filename' => $data['invoice']['filename'],
                'storage_path' => $storagePath,
                'total_kopecks' => $data['totalKopecks'],
                'items_count' => $matchedCount,
                'is_training' => $data['invoice']['isTraining'],
                'note' => $data['invoice']['note'],
                'issued_at' => Carbon::parse('2026-12-19 16:20:00'),
            ]);

            $events = [
                ['received', 'Заявка получена', 'Список из 10 позиций поступил в работу.', '2026-12-18 09:40:00'],
                ['matching_started', 'Начат подбор товаров', 'Менеджер запросил цены и сроки у поставщиков.', '2026-12-18 11:05:00'],
                ['items_matched', 'Подобрано 9 из 10 позиций', 'Цены и сроки отгрузки подтверждены поставщиками.', '2026-12-19 16:05:00'],
                ['invoice_issued', 'Выставлен счёт на подобранные позиции', 'Счёт DEMO-853933 на 9 позиций. Позиция 10 войдёт в отдельный счёт.', '2026-12-19 16:20:00'],
            ];

            foreach ($events as [$type, $title, $description, $at]) {
                $order->events()->create([
                    'type' => $type,
                    'title' => $title,
                    'description' => $description,
                    'occurred_at' => Carbon::parse($at),
                ]);
            }
        });
    }
}
