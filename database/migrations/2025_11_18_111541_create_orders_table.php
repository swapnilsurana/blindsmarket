<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
	{
		Schema::create('orders', function (Blueprint $table) {
			$table->id();

			$table->unsignedBigInteger('customer_id');
			$table->unsignedBigInteger('user_id')->nullable(); // If logged-in user

			$table->string('order_number')->unique();
			$table->decimal('subtotal', 10, 2);
			$table->decimal('total', 10, 2);
			$table->string('payment_status')->default('pending'); // pending, paid, failed
			$table->string('payment_method')->nullable();
			$table->string('stripe_payment_id')->nullable();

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
