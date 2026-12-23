<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('driver_status_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action', 32);
            $table->unsignedBigInteger('previous_state')->nullable();
            $table->unsignedBigInteger('new_state')->nullable();
            $table->dateTime('created_at');
            $table->index(['driver_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_status_audits');
    }
};
