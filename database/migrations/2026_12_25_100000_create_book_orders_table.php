<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Book orders: a client's list of books (ISBN, title, quantity — no prices),
 * with an optional attached file (e.g. the school's order sheet). The file is
 * stored privately in storage/app/private/book-orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();                           // BOR-00001
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();                      // path on the private "local" disk
            $table->string('attachment_name')->nullable();                      // original file name, for downloads
            $table->timestamps();
        });

        Schema::create('book_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_order_items');
        Schema::dropIfExists('book_orders');
    }
};
