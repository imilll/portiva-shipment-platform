<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40)->default('CHECKPOINT')->index();
            $table->string('shipment_status', 32)->nullable()->index();
            $table->dateTime('event_timestamp')->index();
            $table->string('location_name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description');
            $table->boolean('is_exception')->default(false)->index();
            $table->json('weather_snapshot')->nullable();
            $table->timestamps();

            $table->index(['shipment_id', 'event_timestamp']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
    }
};
