<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Imports the suppliers from "بيانات الموردين.xls".
 *
 *  - id = كود المورد without leading zeros ("005" → 5); codes 38 and 46 are unused
 *  - address = عنوان المورد 1 + ", " + عنوان المورد 2
 *  - adds fax (فاكس المورد) and is_local (المورد محلى)
 *  - payment_method_id = كود طريقة التعامل without leading zeros ("03" → 3)
 *  - phone, email and address become optional: most suppliers in the sheet have none
 *  - not imported: توقف التعامل معه, المورد معتمد, حد الائتمان
 *  - a supplier that already exists with the same name (ignoring case and spaces)
 *    is updated in place and keeps its id
 */
return new class extends Migration
{
    /** id => [name, address, phone, fax, email, is_local, payment_method_id] */
    private const SUPPLIERS = [
        1 => ['infinity', '8 عبد الخالق ثروت ------ ثروت', '035841380', '0227538253', 'infinity.alex@hotmail.com', true, 3],
        2 => ['Pbloom Press', '16 Nagi Farid St Dokki, Cairo', '20233370738', '20233370749', null, true, 3],
        3 => ['المركز الدولى للكتاب', 'عمارات السعودية متفرع من شارع النزهه, مصر الجديدة', null, null, null, true, 3],
        4 => ['المكتبة الانجليزية الحديثة', 'روكسى', null, null, null, true, 3],
        5 => ['المكتبة الدولية للغات', 'مصر الجديدة', null, null, null, true, 3],
        6 => ['المصرية الدولية للنشر والتوزيع', 'منشية البكرى, القاهرة', null, null, null, true, 3],
        7 => ['شركة بوك لاين', 'سموحه', null, null, null, true, 3],
        8 => ['شركة نهضة مصر للطباعة والنشر', 'احمد عرابى, المنهدسين', null, null, null, true, 3],
        9 => ['Alex Book Center', 'سموحه', '034294362', '034294367', null, true, 3],
        10 => ['لشركة اديو تك', 'القاهره', null, null, null, true, 3],
        11 => ['ARABIA', 'Camp Chiezar', null, null, 'arabia_bookshop@inbox.com', true, 3],
        12 => ['Middle East', 'cairo', null, null, null, true, 3],
        13 => ['Cairo Trade Centre', 'هدى شعرواى', '035853678', '035853678', null, true, 3],
        14 => ['مصر 2000', 'القاهره', null, null, null, true, 3],
        15 => ['شركة نيوهورايزون', 'ميامى', null, null, null, true, 3],
        16 => ['Unlimited Press', 'Cairo', null, null, null, true, 3],
        17 => ['Utopia Egypt', 'سموحه', null, null, null, true, 3],
        18 => ['Alexandria Library', 'الشاطبى', '035926148', '035918930', null, true, 3],
        19 => ['I Book Center', 'الصعيد', null, null, null, true, 3],
        20 => ['شركة أبو الهول للنشر', '127 طريق الحرية الشلالات', '033910514', '033924839', 'sphinx@link.net', true, 3],
        21 => ['الموسسة الذهبية للكتاب', '147 شارع رمسيس, القاهرة', null, null, null, true, 1],
        22 => ['Tiba', '3 شارع المنصورة ساباباشا, الاسكندرية', '035857592', null, null, true, 3],
        23 => ['مكتبة عبودة', 'سيدى بشر', null, null, null, true, 3],
        24 => ['Ial Academy', '14 Diab ST Gleem', '2035855352', null, null, true, 1],
        25 => ['Book Galaxy Trade', 'شارع هدى شعرواى', null, null, null, true, 3],
        26 => ['الشركة الدولية للتجارة والتسوي', 'شارع شعرواى', null, null, null, true, 1],
        27 => ['dar almostkbl', null, '0020224037792', '00201227856613', 'dar_almostakbl@hotmail.com', true, 3],
        28 => ['الدار الصولتية للتربية', 'القاهره', '0227009913', null, 'info@sawlatia.com', true, 3],
        29 => ['Generation Book', '15 ST 314 Division of Judges Smouha', '+201200068781', null, 'generationsbook@yahoo.com', true, 3],
        30 => ['شركة فوكس للكمبيوتر', '8 شارع احمد فريخه من شارع الحلو بجوار, مدرسة قاسم امين', '0403304624', '01005162247', null, true, 3],
        31 => ['Dar Al Moustafa', null, '20222623147', '2035410247', 'almostafa_dar@yahoo.com', true, 1],
        32 => ['شركة ثرى دى كمبيوتر سنتر', 'طنطا', null, null, null, true, 1],
        33 => ['Smart Book Center', 'القاهرة', null, null, null, true, 3],
        34 => ['شركة حورس', 'القاهرة', null, null, null, true, 3],
        35 => ['شركة تويستر للتوزيع', 'مصر الجديدة', null, null, null, true, 3],
        36 => ['الدار الرائدة للتربية', 'القاهرة', '0223717924', null, null, true, 3],
        37 => ['شركة اديو هاوس', 'شارع مصطفى كامل', null, null, null, true, 3],
        39 => ['Eduhouse Publishing', 'شارع مصطفي كامل, الساعه', null, null, null, true, 3],
        40 => ['Life Press', 'القاهرة, زهراء المعادى', '01005178616', null, null, true, 3],
        41 => ['El Hayah Book Supplies', 'السيوف', null, null, null, true, 3],
        42 => ['TIBA BOOK SUPPLIEIS', 'Saba Basha', '035857592', null, 'tibaalex@yahoo.com', true, 3],
        43 => ['شركة انفنتتي جروب للنشر والتوز', '108 التحرير ---- الدقي, القاهرة', '20237628635', '20237628652', null, true, 3],
        44 => ['United Education', '45 العصافرة', null, null, null, true, 3],
        45 => ['Dar Misr For Languages', '174 (G), Gate (1), Pyramids Gardens, Giza, Egyp', null, null, null, true, 3],
        47 => ['edu tec', 'القاهرة', '01000138385', null, null, true, 1],
        48 => ['Leaders Publishing', 'مدنية نصر, القاهرة', null, null, null, true, 3],
        49 => ['The Modern House', '16 Badr Towers - Maadi Ring Road next To Carrefour, القاهرة', null, null, 'cs@mhouse-egypt.com', true, 3],
        50 => ['Pyramids Book Center', 'سموحة', null, null, null, true, 3],
        51 => ['مكتبة النجاح', 'القاهرة', null, null, null, true, 3],
        52 => ['Creative Education Services', 'Compound 1 Katameya Building 112 Foor 8, Cairo', '01001388686', null, null, true, 3],
        53 => ['kolognepub', 'القاهرة', null, null, 'asmaa.kolognepub@gmail.com', true, 1],
        54 => ['شركة بكة لتكنولوجيا المعلومات', 'القاهرة', '+20227023752', null, 'info@baccah.com', true, 1],
        55 => ['Capital Publishing Distributio', 'المهندسين, القاهرة', null, null, null, true, 3],
        56 => ['هوست للتوزيع', 'المقطم, القاهرة', null, null, null, true, 3],
        57 => ['Knowledge House For Languages', '51 Al Shaheed Ahmed Hamdy St, Faisal,Giza', '0237258945', '01126108007', 'admin@knowledhouse.tech', true, 3],
        58 => ['Eagles Press', 'القاهرة', null, null, null, true, 1],
        59 => ['Fusion Education SERVICES', null, null, null, null, true, 2],
        60 => ['اليكس جلوبال', null, null, null, null, true, 3],
    ];

    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
            $table->text('address')->nullable()->change();
            $table->string('email')->nullable()->change();          // still unique when filled in
            $table->string('fax')->nullable()->after('phone');      // فاكس المورد
            $table->boolean('is_local')->default(true)->after('email'); // المورد محلى
        });

        $methods = DB::table('payment_methods')->pluck('id')->flip();
        $squash = fn (string $value) => Str::lower(preg_replace('/[\s_\-]+/u', '', $value));
        $existing = DB::table('suppliers')->get(['id', 'name']);
        $claimed = []; // existing suppliers already matched to a sheet row (each matches once)

        foreach (self::SUPPLIERS as $id => [$name, $address, $phone, $fax, $email, $isLocal, $paymentMethodId]) {
            $values = [
                'name' => $name,
                'address' => $address,
                'phone' => $phone,
                'fax' => $fax,
                'email' => $email,
                'is_local' => $isLocal,
                'payment_method_id' => isset($methods[$paymentMethodId]) ? $paymentMethodId : null,
                'updated_at' => now(),
            ];

            $free = $existing->reject(fn ($s) => isset($claimed[$s->id]));
            $match = $free->first(fn ($s) => $s->id === $id && $squash($s->name) === $squash($name))
                ?? $free->first(fn ($s) => $s->name === $name)
                ?? $free->first(fn ($s) => $squash($s->name) === $squash($name));

            // Another supplier in this database already uses the same email: keep the import, drop the email.
            if ($email && DB::table('suppliers')->where('email', $email)->when($match, fn ($q) => $q->where('id', '!=', $match->id))->exists()) {
                $values['email'] = null;
                echo "  Supplier {$id} \"{$name}\": email {$email} already used by another supplier, left empty.\n";
            }

            if ($match) {
                $claimed[$match->id] = true;
                DB::table('suppliers')->where('id', $match->id)->update($values);

                continue;
            }

            if (DB::table('suppliers')->where('id', $id)->exists()) {
                DB::table('suppliers')->insert($values + ['created_at' => now()]);
                echo "  Supplier {$id} \"{$name}\": id already used, added with a new id.\n";

                continue;
            }

            DB::table('suppliers')->insert($values + ['id' => $id, 'created_at' => now()]);
        }
    }

    public function down(): void
    {
        // Imported suppliers stay (books and invoices may refer to them), and phone/email/address
        // stay optional (imported rows have empty ones); only the added columns are removed.
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(['fax', 'is_local']);
        });
    }
};
