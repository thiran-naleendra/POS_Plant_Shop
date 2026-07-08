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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name')->nullable();
            $table->text('shop_address')->nullable();
            $table->string('shop_phone')->nullable();
            $table->string('invoice_prefix')->default('INV');
            $table->string('product_code_prefix')->default('PRD');
            $table->decimal('tax_percentage', 5, 2)->default(0);
            $table->text('receipt_footer_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
