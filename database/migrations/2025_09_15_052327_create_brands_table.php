<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up() {
        if (!Schema::hasTable('brands')) {
    Schema::create('brands', function (Blueprint $table) {
$table->id();
            $table->string('name')->index();
            $table->string('slug')->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->timestamps();
        
    });
}
    }
    public function down() { Schema::dropIfExists('brands'); }
};
