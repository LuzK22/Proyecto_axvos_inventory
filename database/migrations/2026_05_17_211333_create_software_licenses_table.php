<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('software_licenses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('manufacturer')->nullable();
            $table->text('license_key')->nullable(); // Will be cast as encrypted in Laravel
            $table->integer('seats')->default(1);
            $table->date('purchase_date')->nullable();
            $table->date('expiration_date')->nullable();
            $table->decimal('purchase_value', 12, 2)->nullable();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->text('observations')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('software_licenses');
    }
};
