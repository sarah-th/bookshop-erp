<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use BezhanSalleh\LanguageSwitch\Enums\Placement;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(['ar', 'en'])
                ->labels([
                    'ar' => 'العربية',
                    'en' => 'English',
                ])
                ->circular()
                ->visible(insidePanels: true, outsidePanels: true);
        });

        // PDF templates: @ar($text) or @ar($text, $maxCharsPerLine) prints text with Arabic shaped for dompdf.
        Blade::directive('ar', fn (string $expression) => "<?php echo \\App\\Support\\PdfArabic::text({$expression}); ?>");
    }
}
