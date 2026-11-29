<?php

namespace App\Exports\Concerns;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Keeps text as text in Excel. By default number-looking strings become numbers,
 * so phone numbers lose their leading zero (01012345678 → 1012345678) and ISBNs
 * show as 9.78E+12. Real ints/floats stay numeric so Excel can still sum them.
 * Use together with Maatwebsite\Excel\Concerns\WithCustomValueBinder.
 */
trait BindsStringsAsText
{
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return (new DefaultValueBinder)->bindValue($cell, $value);
    }
}
