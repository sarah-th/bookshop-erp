<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Imports the clients from "بيانات العملاء بعد التعديل.xls".
 *
 *  - id = كود الموزع without leading zeros ("005" → 5); the sheet skips many codes
 *  - address = عنوان الموزع 1 + ", " + عنوان الموزع 2
 *  - adds fax (فاكس الموزع) and is_local (الموزع محلى)
 *  - payment_method_id = كود طريقة التعامل without leading zeros ("03" → 3)
 *  - type (school / company) isn't in the sheet: names with مدرسة, مدارس,
 *    school, معهد, kinder… are schools, the rest companies
 *  - phone, email and address become optional: most clients in the sheet have none
 *  - client 58's "email" is a website (www.wataneyaschool.com), so it's left empty
 *  - not imported: توقف التعامل معه, الموزع معتمد, حد الائتمان
 *  - a client that already exists with the same name (ignoring case and spaces)
 *    is updated in place and keeps its id
 */
return new class extends Migration
{
    /** id => [name, type, address, phone, fax, email, is_local, payment_method_id] */
    private const CLIENTS = [
        1 => ['مدرسة معالى السيوف لغات', 'school', '8 شارع حلمى شلبى عبده, السيوف', null, null, null, true, 3],
        3 => ['مدرسة يثرب لغات', 'school', '11 شارع بورسعيد, ابوقير', null, null, null, true, 3],
        5 => ['الاكاديمية العربية للعلوم', 'school', 'ميامى', null, null, null, true, 3],
        6 => ['مدرسة سيدى جابر بنين', 'school', 'سموحه', null, null, null, true, 3],
        7 => ['مدرسة سيدى جابر بنات', 'school', 'سموحه', null, null, null, true, 3],
        8 => ['مدرسة المنار للبنات', 'school', 'محطة الرمل', null, null, null, true, 3],
        10 => ['مدرسة الفراعنة', 'school', 'شارع فواد', null, null, null, true, 3],
        11 => ['كلية النصر للبنات EGC', 'school', 'الشاطبى', null, null, null, true, 3],
        12 => ['مدرسة أجيال الخاصة', 'school', 'تقاطع شارع احمد عبد الوهاب متفرع من مصطفى كامل', '035340077', '035357477', null, true, 3],
        14 => ['شركة بوك لاين', 'company', 'سموحه', null, null, null, true, 3],
        15 => ['شركة نيوهورايزون', 'company', 'ميامى', null, null, null, true, 3],
        16 => ['كلية البنات', 'school', 'زيزينيا', null, null, null, true, 3],
        17 => ['مدرسة صقر للغات', 'school', 'اشارع صندوق الدعم, السيوف', null, null, null, true, 3],
        18 => ['مدرسة اسكندرية للغات', 'school', 'السيوف', null, null, null, true, 3],
        19 => ['مدرسة المرقسية الخاصة للغات', 'school', '9 شارع الحافظ - متفرع من الاسكندارنى', null, null, null, true, 3],
        20 => ['معهد الرواد الازهرى', 'school', 'المنيا, بنى مزار', null, null, null, true, 3],
        21 => ['حضانة الارقم', 'school', 'المنيا, بنى مزار', null, null, null, true, 3],
        22 => ['مدرسة مصر الحديثة', 'school', 'ابيس', '035057772', null, null, true, 3],
        26 => ['Kinder House', 'school', null, null, null, null, true, 3],
        27 => ['حضانة القدم الصغير', 'school', 'ابيس', null, null, null, true, 3],
        28 => ['كلية فيكتوريا', 'school', 'فيكتوريا', null, null, null, true, 3],
        29 => ['شركة المركز الدولى للكتاب', 'company', '11 عمارات السعودية متفرع من شارع النزاهه', null, null, null, true, 3],
        31 => ['مدرسة مرايف الخاصة', 'school', 'العامرية', null, null, null, true, 3],
        32 => ['مدرسة ثمرة الحياة الخاصة', 'school', 'ميدان الساعة', null, null, null, true, 3],
        33 => ['مدرسة الراشدين الخاصة', 'school', 'شارع خير الله, الهانوفيل', null, null, null, true, 3],
        34 => ['مدرسة محرم بك للغات', 'school', '6 شارع بنى الاحمر - محرم بك', null, null, null, true, 3],
        36 => ['مدرسة قناة السويس الخاصة', 'school', '17 شارع عبد القادر الغريانى - محرم بك', '033931679', null, null, true, 3],
        37 => ['مدرسة النجاح لغات', 'school', '10 شارع الكاب متفرع من شارع جرين', null, null, null, true, 3],
        38 => ['مدرسة ماريا اوزيليا ترتيش', 'school', '25 شارع بنى العباسى - محطة الازاريطة', null, null, null, true, 3],
        39 => ['مدرسة الشهيد يوسف السباعى', 'school', 'سيدى بشر بحرى - ارض المحمرة', null, null, null, true, 3],
        41 => ['مدرسة معالى سيدى بشر الجديده', 'school', '39 شارع ابراهيم سيف - المنتزة', null, null, null, true, 3],
        42 => ['مدرسة معالى الاسلام الخاصة', 'school', '29 شارع صلاح الدين - سيدى بشر قبلى', null, null, null, true, 3],
        43 => ['مدرسة عهد السلام الخاصة', 'school', '27 شارع ملك حفنى, العصافرة', null, null, null, true, 3],
        44 => ['مدرسة الجذور الخاصة', 'school', 'ميامى', null, null, null, true, 3],
        45 => ['مدرسة العهد السعيد الخاصة', 'school', '9 شارع جمال عبد الناصر', '039547596', null, null, true, 3],
        46 => ['مدرسة الروم الكاثوليك الخاصة', 'school', '22 شارع ابى الدرداء, اللبان', '033927805', null, null, true, 3],
        47 => ['مدرسة مودرن منار المعمورة', 'school', 'شارع البحرية, الطابية', '035610996', null, null, true, 3],
        49 => ['مدرسة مكه المكرمة الخاصة', 'school', 'نهاية وديع باشور, السيوف', null, null, null, true, 3],
        50 => ['مدرسة الفاورقية الخاصة', 'school', '37 شارع التين - قبلى لسكه الحديد, المعمورة البلد', '035615413', null, null, true, 3],
        51 => ['مدرسة منارات الاسكندرية', 'school', 'شارع مصطفى كامل الملاحة, العمراوى', null, null, null, true, 3],
        52 => ['مدارس المنتزة الخاصة', 'school', 'شارع نعمة الله, المندرة', null, null, null, true, 3],
        54 => ['مدرسة الاقباط الخاصة', 'school', 'محافظة المنيا, مركز بنى مزار', null, null, null, true, 3],
        55 => ['مدرسة الكرمة الخاصة', 'school', 'محافظة المنيا, مركز بنى مزار', null, null, null, true, 3],
        58 => ['مدرسة الوطينة الخاصة', 'school', 'امتداد شارع احمد عبد الوهاب, الراس السوداء', '039586617', null, null, true, 3],
        59 => ['مدرسة السيدة زنيب الخاصة', 'school', 'ميدان الساعه', '035296522', null, null, true, 3],
        60 => ['شركة انفنتى', 'company', 'المعادى', '0227538253', null, null, true, 3],
        61 => ['مدارس المنارة الخاصة', 'school', 'محافظة دمنهور, طريق النصر -- دمنهور', '0453363087', '0453345560', null, true, 3],
        62 => ['مدارس الصفوة الخاصة', 'school', 'محافظة دمنهور', null, null, null, true, 3],
        63 => ['مدرسة المحبة الخاصة', 'school', 'محافظة دمنهور', null, null, null, true, 3],
        64 => ['مدارس طبية الخاصة', 'school', 'محافظة الاسكنرية, شارع 45 بجوار الطريق الدولي', null, null, null, true, 3],
        65 => ['Pakistan English Academy', 'school', null, null, null, null, true, 3],
        66 => ['مدرسة الرؤية للغات', 'school', 'الطريق الدائرى - طريق أبيس الرابعة', null, null, 'visionlschool@yahoo.com', true, 3],
        67 => ['مدارس أبويوسف الخاصة', 'school', 'كم 18- أبويوسف امام محطة بنزين السلام', null, null, null, true, 3],
        68 => ['Nile Moderrn Language Schools', 'school', 'شارع احمد عبد الوهاب متفرع من شارع مصطفى كامل, الراس السوداء', '039582266', null, null, true, 3],
        69 => ['مدرسة معالى السلام الخاصة', 'school', 'شارع السلام, الهانوفيل', null, null, null, true, 3],
        70 => ['مدرسة كوين الخاصة', 'school', 'الهانوفيل', null, null, null, true, 3],
        71 => ['مدرسة شمس العلا', 'school', 'ابو يوسف, العجمى', null, null, null, true, 3],
        73 => ['مدرسة التميز الخاصة', 'school', 'ابو ثلات, العجمى', null, null, null, true, 3],
        74 => ['مدارس المدنية المنورة الخاصة', 'school', 'السيوف, الاسكندرية', '035262812', '035264070', null, true, 3],
        75 => ['مدرسة سيدى جابر الدائرى', 'school', 'الطريق الدائرى', null, null, null, true, 3],
        76 => ['مدارس اليكس وست للغات', 'school', 'الساحل الشمالى ك22 بعد الكوبرى, الاسكندرية', '035084444', '035084445', 'info@alexwest-school.com', true, 3],
        77 => ['مدرسة المستقبل للغات', 'school', 'محافظة الغربية, ك 1 طنطا المحلة', '0403882231', null, null, true, 3],
        79 => ['مدرسة الايمان الخاصة', 'school', 'شارع مرتضى, شدس', '035736785', '035736784', null, true, 3],
        80 => ['Continental Language School', 'school', 'الكليو 21 بعد البوابة بجوار محطة البنزين', '035084484', '035084485', null, true, 3],
        82 => ['مدرسة السلام الخاصة', 'school', 'مركز بنى مزار, محافظة المنيا', null, null, null, true, 3],
        83 => ['مدرسة الاباء الفرنسيسكان', 'school', 'متفرع من خالد ابن الوليد, سيدى بشر', null, null, null, true, 3],
        84 => ['مدرسة دنيا الخاصة', 'school', 'ابو ثلات', null, null, null, true, 3],
        87 => ['شركة المصرية الدولية للنشر', 'company', '10 شارع لطفى متفرع نت الخليفة المامون, منشية البكرى', null, null, null, true, 3],
        88 => ['كنسية مارمرقس', 'company', 'محافظة المنيا, مركز بنى مزار ---- شرق المحطة', null, null, null, true, 3],
        89 => ['شركة يوتوبيا مصر', 'company', 'جزيرة العرب, المنهدسين', '0233451838', '0233451837', null, true, 3],
        105 => ['مدرسة أجياد الخاصة لغات', 'school', 'ابو يوسف, العجمى', '033181178', '01201107093', null, true, 3],
        107 => ['مدرسة الحرية الخاصة', 'school', 'العجمى بجوار بوابة 8', '034394881', null, null, true, 3],
        109 => ['مكتبة اسكندرية', 'company', 'الشاطبى', null, null, null, true, 3],
        113 => ['مدرسة اسكندرية الدولية', 'school', 'اسكندرية', null, null, null, true, 3],
        115 => ['كلية ميامى للغات', 'school', 'اسكندر ابراهيم --- ميامى, اسكندرية', null, null, null, true, 3],
        116 => ['Generations Book', 'company', '15 St 314 Division of judges Smouha', '01200068781', null, 'generationsbook@yahoo.com', true, 3],
        117 => ['مدرسة العجمى النموذجية الخاصة', 'school', 'الهانوفيل', null, null, null, true, 3],
        118 => ['مدرسة أمون الخاصة', 'school', 'مجمع المدارس الطريق الدائرى, محافظة الاسماعلية', null, null, null, true, 3],
        119 => ['مدرسة التحرير الخاصة', 'school', '117 شارع التحرير, محافظة الاسماعلية', '0643919368', null, null, true, 3],
        120 => ['مدرسة سان فنسان الخاصة', 'school', 'ميامى, جمال عبد الناصر', null, null, null, true, 3],
        121 => ['مدرسة الاسراء الخاصة', 'school', 'العجمى', null, null, null, true, 3],
        122 => ['مدرسة أوائل البيطاش الخاصة', 'school', 'العجمى', null, null, null, true, 3],
        123 => ['مدرسة أوائل الهانوفيل الخاصة', 'school', 'العجمى', null, null, null, true, 3],
        124 => ['مدرسة رمسيس الخاصة', 'school', 'سيدى بشر ---- بحرى', null, null, null, true, 3],
        127 => ['شركة اريبا بوك شوب', 'company', null, null, null, null, true, 3],
        129 => ['el hayah supplies books', 'company', null, null, null, 'elhayah.books@gmail.com', true, 3],
        131 => ['شركة تويستر للنشر والتوزيع', 'company', 'مصرة الجديدة, القاهرة', null, null, null, true, 3],
        132 => ['مدرسة حورس الخاصة', 'school', 'المندرة', null, null, null, true, 3],
        133 => ['مدرسة عيون مصر الخاصة', 'school', 'برج العرب', null, null, null, true, 3],
        134 => ['مدرسة البارونات الخاصة', 'school', 'العجمى الكليو 21', null, null, null, true, 3],
        135 => ['international academy', 'school', '14 Diab st Gleeam, Alexandria', '035855352', null, null, true, 1],
        136 => ['Alex Book Center', 'company', 'سموحة', null, null, null, true, 3],
        138 => ['مدرسة المستقبل القسم الدولية', 'school', 'الكليو 1 طنطا المحله', null, null, null, true, 3],
        139 => ['شركة طيبه لتوريد الكتب', 'company', '3 EL Mansoura st ---- Saba Basha', '035857592', '035857592', 'tibaalex@yahoo.com', true, 3],
        140 => ['حضانة جمعية سيدي جابر', 'school', 'امام محطة سيدي جابر الشيخ', null, null, null, true, 3],
        141 => ['Modern Science Languaga School', 'school', 'الهانوفيل, العجمي', null, null, null, true, 3],
        142 => ['مدارس قرطبة للغات', 'school', 'الكليو 21, بعد الكوبري', null, null, null, true, 3],
        143 => ['United Education', 'company', 'العصافرة, شارع 45', null, null, null, true, 3],
        145 => ['Princess Languages School', 'school', 'ابو يوسف, العجمي', null, null, null, true, 3],
        146 => ['مدرسة المصرية البريطانية', 'school', 'العجمي', null, null, null, true, 1],
        147 => ['شركة انفنتي جروب', 'company', 'الدقي', null, null, null, true, 3],
        148 => ['Dar Misr For Languages', 'company', '174 (G), Gate (1), Pyramids Gardens, Giza, Egyp', null, null, null, true, 3],
        149 => ['مكتبة النجاح للغات', 'company', 'القاهرة', null, null, null, true, 1],
        151 => ['مدرسة القومية الخاصة', 'school', 'شارع فواد', null, null, null, true, 3],
        152 => ['مدرسة الآباء الفرنسيسكان', 'school', 'كفر الدوار', '2212213', null, 'francschool_kd@yahoo.com', true, 3],
        153 => ['مدرسة سان جورج الخاصة', 'school', 'غبرايال', null, null, null, true, 3],
        154 => ['مدرسة سانت كاترين الخاصة', 'school', 'المنشية', null, null, null, true, 3],
        155 => ['مدرسة الاباء الفرنسيسكان ابو ق', 'school', 'ابو قير', null, null, null, true, 3],
        156 => ['مدرسة الاباء الفرنسيسكان', 'school', 'محافظة السويس', null, null, null, true, 3],
        157 => ['مدرسة القومية الخاصة الدولية', 'school', 'كنيج مريوط', null, null, null, true, 3],
        158 => ['مدرسة سانت مارى الخاصة', 'school', 'شارع الجيش, محافظة بورسعيد', '0663222671', null, null, true, 3],
        159 => ['مدرسة الفيروز الخاصة', 'school', 'تقسيم بروتكس, محافظة بورسعيد', null, null, null, true, 3],
        160 => ['مدرسة بورسعيد الدولية', 'school', 'محافظة بورسعيد', null, null, null, true, 3],
        161 => ['مدارس السلام الانجيلية الخاصة', 'school', 'الطريق الدائري, محافظة الاسماعيلية', null, null, null, true, 3],
        162 => ['مدرسة سان فنسان للغات', 'school', 'محافظة الاسماعيلية', null, null, null, true, 3],
        163 => ['مدرسة المرقسية الخاصة', 'school', 'بجوار مسجد المطافي, محاغظة الاسماعيلية', '0643143883', null, null, true, 3],
    ];

    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
            $table->text('address')->nullable()->change();
            $table->string('email')->nullable()->change();              // still unique when filled in
            $table->string('fax')->nullable()->after('phone');          // فاكس الموزع
            $table->boolean('is_local')->default(true)->after('email'); // الموزع محلى
        });

        $methods = DB::table('payment_methods')->pluck('id')->flip();
        $squash = fn (string $value) => Str::lower(preg_replace('/[\s_\-]+/u', '', $value));
        $existing = DB::table('clients')->get(['id', 'name']);
        $claimed = []; // existing clients already matched to a sheet row (each matches once)

        foreach (self::CLIENTS as $id => [$name, $type, $address, $phone, $fax, $email, $isLocal, $paymentMethodId]) {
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

            // Same id and name first, then exact name, then name ignoring case/spaces. The sheet has two
            // schools named "مدرسة الاباء الفرنسيسكان" (83 and 156), so each existing client matches only once.
            $free = $existing->reject(fn ($c) => isset($claimed[$c->id]));
            $match = $free->first(fn ($c) => $c->id === $id && $squash($c->name) === $squash($name))
                ?? $free->first(fn ($c) => $c->name === $name)
                ?? $free->first(fn ($c) => $squash($c->name) === $squash($name));

            // Another client in this database already uses the same email: keep the import, drop the email.
            if ($email && DB::table('clients')->where('email', $email)->when($match, fn ($q) => $q->where('id', '!=', $match->id))->exists()) {
                $values['email'] = null;
                echo "  Client {$id} \"{$name}\": email {$email} already used by another client, left empty.\n";
            }

            if ($match) {
                // An existing client keeps the type it already has.
                $claimed[$match->id] = true;
                DB::table('clients')->where('id', $match->id)->update($values);

                continue;
            }

            if (DB::table('clients')->where('id', $id)->exists()) {
                DB::table('clients')->insert($values + ['type' => $type, 'created_at' => now()]);
                echo "  Client {$id} \"{$name}\": id already used, added with a new id.\n";

                continue;
            }

            DB::table('clients')->insert($values + ['id' => $id, 'type' => $type, 'created_at' => now()]);
        }
    }

    public function down(): void
    {
        // Imported clients stay (invoices may refer to them), and phone/email/address stay
        // optional (imported rows have empty ones); only the added columns are removed.
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['fax', 'is_local']);
        });
    }
};
