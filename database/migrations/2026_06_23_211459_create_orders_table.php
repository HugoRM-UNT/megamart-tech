<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            
            // Datos del pago
            $table->string('payment_method'); // 'card', 'paypal', 'google'
            $table->string('payment_status')->default('completed'); // completed, pending, failed
            $table->string('transaction_id')->unique()->nullable();
            $table->decimal('total_amount', 10, 2);
            
            // Datos del cliente
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone');
            
            // Dirección de entrega
            $table->string('address');
            $table->string('department');
            $table->string('district');
            $table->string('zipcode')->nullable();
            $table->text('reference')->nullable();
            $table->text('notes')->nullable();
            
            // Método de envío
            $table->string('shipping_method'); // 'free', 'express'
            $table->decimal('shipping_cost', 10, 2)->default(0);
            
            // Carrito de productos (JSON)
            $table->json('items')->nullable();
            
            // Estado del pedido
            $table->string('order_status')->default('pending'); // pending, processing, shipped, delivered, cancelled
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
