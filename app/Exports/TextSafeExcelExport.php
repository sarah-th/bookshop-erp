<?php

namespace App\Exports;

use App\Exports\Concerns\BindsStringsAsText;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

/** Filament table export that keeps text (phones, ISBNs) as text. */
class TextSafeExcelExport extends ExcelExport implements WithCustomValueBinder
{
    use BindsStringsAsText;
}
