<?php

use Illuminate\Support\Facades\Route;
use App\Models\Quotation;
use App\Models\Invoice;
use App\Models\PurchaseInvoice;
use Barryvdh\DomPDF\Facade\Pdf;
use BezhanSalleh\LanguageSwitch\Http\Middleware\SwitchLanguageLocale;
use App\Filament\Pages\Reports\ReportPage;
use Illuminate\Http\Request;

// Public website (same language as the admin panel's language switch).
Route::get('/', fn () => view('welcome'))->middleware(SwitchLanguageLocale::class)->name('home');

Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);
    session()->put('locale', $locale);
    cookie()->queue(cookie()->forever('filament_language_switch_locale', $locale));

    return redirect()->back(fallback: route('home'));
})->name('lang.switch');

// Print views: logged-in users only.
Route::middleware('auth')->group(function () {
    Route::get('/quotation/{quotation}/print', function (Quotation $quotation) {
        $pdf = Pdf::loadView('pdf.quotation', compact('quotation'));
        return $pdf->stream('quotation-' . $quotation->quotation_number . '.pdf');
    })->name('quotation.print');

    Route::get('/invoice/{invoice}/print', function (Invoice $invoice) {
        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'));
        return $pdf->stream('invoice-' . $invoice->invoice_number . '.pdf');
    })->name('invoice.print');

    Route::get('/purchase_invoice/{invoice}/print', function (PurchaseInvoice $invoice) {
        $pdf = Pdf::loadView('pdf.purchase_invoice', compact('invoice'));
        return $pdf->stream('invoice-' . $invoice->invoice_number . '.pdf');
    })->name('purchase_invoice.print');

    Route::get('/order_request/{order}/print', function (\App\Models\OrderRequest $order) {
        $order->load('supplier', 'items.book.publisher');
        $pdf = Pdf::loadView('pdf.order_request', compact('order'));
        return $pdf->stream('order-request-' . $order->order_number . '.pdf');
    })->name('order_request.print');

    Route::get('/book_order/{bookOrder}/print', function (\App\Models\BookOrder $bookOrder) {
        $order = $bookOrder->load('client', 'items.book.publisher');
        $pdf = Pdf::loadView('pdf.book_order', compact('order'));
        return $pdf->stream('book-order-' . $order->order_number . '.pdf');
    })->name('book_order.print');

    // The book order's attached file, kept privately in storage/app/private/book-orders.
    Route::get('/book_order/{bookOrder}/attachment', function (\App\Models\BookOrder $bookOrder) {
        abort_unless($bookOrder->hasAttachment(), 404);
        return \Illuminate\Support\Facades\Storage::disk(\App\Models\BookOrder::ATTACHMENT_DISK)
            ->download($bookOrder->attachment_path, $bookOrder->attachmentDownloadName());
    })->name('book_order.attachment');

    // Print view for every report page (browser print, so Arabic renders correctly).
    Route::get('/admin/reports/{report}/print', function (Request $request, string $report) {
        $page = ReportPage::findByKey($report) ?? abort(404);
        $result = $page::buildReport($request->query());
        abort_unless($result, 422, __('Fill in the filters above to see the report.'));

        return view('reports.print', ['report' => $result]);
    })->middleware(SwitchLanguageLocale::class)->name('reports.print');
});
