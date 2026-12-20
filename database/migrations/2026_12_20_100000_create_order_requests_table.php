<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Order requests: what we ask a supplier to deliver (like a quotation, but to a
 * supplier and without a status). A purchase invoice can optionally be created
 * from one, and then remembers it in purchase_invoices.order_request_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_requests', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();                              // ORQ-00001
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->date('valid_until')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('general_discount', 5, 2)->default(0);
            $table->decimal('general_discount_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('discount', 5, 2)->default(0);
            $table->decimal('net_value', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->foreignId('order_request_id')->nullable()->after('invoice_number')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->dropForeign(['order_request_id']);
            $table->dropColumn('order_request_id');
        });

        Schema::dropIfExists('order_request_items');
        Schema::dropIfExists('order_requests');
    }
};
