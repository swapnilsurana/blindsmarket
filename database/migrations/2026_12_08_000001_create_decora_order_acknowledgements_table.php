<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'decora_order_no')) {
                    $table->string('decora_order_no')->nullable()->after('decora_xml_file');
                }
                if (! Schema::hasColumn('orders', 'decora_acknowledged_at')) {
                    $table->timestamp('decora_acknowledged_at')->nullable()->after('decora_sent_at');
                }
            });
        }

        if (! Schema::hasTable('decora_order_acknowledgements')) {
            Schema::create('decora_order_acknowledgements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('remote_file_name')->unique();
                $table->string('local_path');
                $table->string('decora_order_no')->nullable()->index();
                $table->string('customer_order_no')->nullable()->index();
                $table->string('customer_reference')->nullable()->index();
                $table->date('order_date')->nullable();
                $table->date('required_date')->nullable();
                $table->decimal('nett_total', 10, 2)->nullable();
                $table->decimal('vat_total', 10, 2)->nullable();
                $table->decimal('gross_total', 10, 2)->nullable();
                $table->json('header_attributes')->nullable();
                $table->json('details')->nullable();
                $table->timestamp('downloaded_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('decora_order_acknowledgements');

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $columns = array_filter([
                    Schema::hasColumn('orders', 'decora_order_no') ? 'decora_order_no' : null,
                    Schema::hasColumn('orders', 'decora_acknowledged_at') ? 'decora_acknowledged_at' : null,
                ]);

                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
