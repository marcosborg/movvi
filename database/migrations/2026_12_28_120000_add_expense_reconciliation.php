<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Some installations predate the maintenance integration.
        if (!Schema::hasColumn('vehicle_expenses', 'document_number')) {
            Schema::table('vehicle_expenses', fn (Blueprint $t) => $t->string('document_number', 120)->nullable());
        }
        Schema::table('vehicle_items', function (Blueprint $table) {
            $table->string('vin', 17)->nullable()->unique();
        });
        Schema::table('vehicle_expenses', function (Blueprint $table) {
            $table->string('supplier_tax_id', 32)->nullable();
            $table->unsignedBigInteger('fleet_company_id')->nullable()->index();
        });
        Schema::table('company_expenses', function (Blueprint $table) {
            $table->string('supplier_tax_id', 32)->nullable();
            $table->string('document_number', 120)->nullable();
            $table->string('invoice_path')->nullable();
            $table->date('last_reminder_due')->nullable();
        });
        Schema::create('expense_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('source_id', 80)->unique();
            $table->string('conta_azul_id', 100);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->unique(['company_id', 'conta_azul_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_links');
        Schema::table('company_expenses', fn (Blueprint $t) => $t->dropColumn(['supplier_tax_id', 'document_number', 'invoice_path', 'last_reminder_due']));
        Schema::table('vehicle_expenses', fn (Blueprint $t) => $t->dropColumn(['supplier_tax_id', 'fleet_company_id']));
        Schema::table('vehicle_items', fn (Blueprint $t) => $t->dropColumn('vin'));
    }
};
