<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('sku', 64)->nullable()->index();
            $table->string('name');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('unit', 32)->default('PCS');
            $table->decimal('weight', 10, 2)->default(0);
            $table->decimal('volume', 10, 3)->default(0);
            $table->string('hs_code', 32)->nullable();
            $table->boolean('is_hazardous')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};
