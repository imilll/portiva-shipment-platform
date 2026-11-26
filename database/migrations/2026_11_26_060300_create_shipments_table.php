<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number', 50)->unique();
            $table->string('reference_number', 80)->nullable()->index();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->restrictOnDelete();
            $table->foreignId('origin_location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('current_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cargo_type', 100)->index();
            $table->decimal('total_weight', 12, 2)->default(0);
            $table->decimal('total_volume', 12, 3)->default(0);
            $table->dateTime('expected_departure')->index();
            $table->dateTime('expected_arrival')->index();
            $table->dateTime('estimated_arrival')->nullable()->index();
            $table->dateTime('actual_departure')->nullable();
            $table->dateTime('actual_arrival')->nullable();
            $table->string('status', 32)->default('CREATED')->index();
            $table->boolean('is_delayed')->default(false)->index();
            $table->integer('delay_minutes')->default(0);
            $table->string('delay_severity', 20)->default('NONE')->index();
            $table->text('delay_reason')->nullable();
            $table->json('delay_threshold_snapshot')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_delayed']);
            $table->index(['customer_id', 'status']);
            $table->index(['carrier_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
