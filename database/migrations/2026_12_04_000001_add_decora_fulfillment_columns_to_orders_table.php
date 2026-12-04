<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'decora_status')) {
                $table->string('decora_status')->nullable();
            }
            if (! Schema::hasColumn('orders', 'decora_xml_file')) {
                $table->string('decora_xml_file')->nullable();
            }
            if (! Schema::hasColumn('orders', 'decora_sent_at')) {
                $table->timestamp('decora_sent_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'decora_error')) {
                $table->text('decora_error')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('orders', 'decora_status') ? 'decora_status' : null,
                Schema::hasColumn('orders', 'decora_xml_file') ? 'decora_xml_file' : null,
                Schema::hasColumn('orders', 'decora_sent_at') ? 'decora_sent_at' : null,
                Schema::hasColumn('orders', 'decora_error') ? 'decora_error' : null,
            ]);

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
