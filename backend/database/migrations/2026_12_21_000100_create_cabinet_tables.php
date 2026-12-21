<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('inn', 12);
            $table->string('kpp', 9)->nullable();
            $table->string('address');
            $table->string('email');
            $table->boolean('is_fictional')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('payer_id')->constrained('payers');
            // Процесс обработки заявки и оплата — две независимые оси статусов
            $table->string('processing_status', 32);
            $table->string('payment_status', 32);
            $table->char('currency', 3)->default('RUB');
            $table->string('manager_name')->nullable();
            $table->string('manager_email')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('client_name', 500);
            $table->string('supplier_name', 500)->nullable();
            $table->string('supplier_sku', 64)->nullable();
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 16);
            // Деньги храним в копейках, чтобы избежать ошибок округления
            $table->unsignedBigInteger('unit_price_kopecks')->nullable();
            $table->unsignedBigInteger('line_total_kopecks')->nullable();
            $table->string('shipping_eta')->nullable();
            $table->string('status', 32);
            $table->string('note', 1000)->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'position']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('number', 64)->unique();
            $table->string('filename');
            $table->string('storage_path');
            $table->unsignedBigInteger('total_kopecks');
            $table->unsignedSmallInteger('items_count');
            $table->boolean('is_training')->default(false);
            $table->string('note')->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('title');
            $table->string('description', 1000)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('payers');
    }
};
