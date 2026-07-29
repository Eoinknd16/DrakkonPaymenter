<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drakkon_infra_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('drakkon_infra_type_id')->nullable()->constrained('drakkon_infra_types')->nullOnDelete();
            $table->enum('drakkon_status', ['available', 'coming_soon'])->default('available');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('drakkon_infra_type_id');
            $table->dropColumn('drakkon_status');
        });

        Schema::dropIfExists('drakkon_infra_types');
    }
};
