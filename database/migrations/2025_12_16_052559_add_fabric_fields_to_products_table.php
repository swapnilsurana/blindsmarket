<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
           // $table->string('sustainibility')->nullable();
          //  $table->string('light_characterstics')->nullable();
         //   $table->string('moist_envoirnment')->nullable();
         //   $table->string('cleaning_maintence')->nullable();
        //    $table->string('fabric_handle')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'fabric_width_in_mt',
                'sustainibility',
                'light_characterstics',
                'moist_envoirnment',
                'cleaning_maintence',
                'fabric_handle'
            ]);
        });
    }
};
