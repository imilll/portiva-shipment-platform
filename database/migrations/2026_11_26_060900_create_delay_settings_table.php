<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delay_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('grace_minutes')->default(0);
            $table->decimal('low_max_hours', 6, 2)->default(6.00);
            $table->decimal('medium_max_hours', 6, 2)->default(24.00);
            $table->boolean('auto_flag_delay')->default(true);
            $table->string('default_timezone', 64)->default('UTC');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delay_settings');
    }
};
