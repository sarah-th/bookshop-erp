<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * General company details (name and contact information), edited from
 * "Company Settings" in the admin panel and printed on PDFs, reports and the
 * website. The table holds a single row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');                 // الاسم
            $table->text('address')->nullable();    // العنوان (may span several lines)
            $table->string('phone')->nullable();    // التليفون
            $table->string('fax')->nullable();      // الفاكس
            $table->string('email')->nullable();    // البريد
            $table->string('website')->nullable();
            $table->timestamps();
        });

        DB::table('company_settings')->insert([
            'name' => 'Future Book Center',
            'address' => "3 شارع المنصورة ساباباشا\nالاسكندرية",
            'phone' => '0100 - 9712531',
            'fax' => null,
            'email' => 'FutureBookCenter@Gmail.Com',
            'website' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
