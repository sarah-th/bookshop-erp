<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Makes Arabic text render correctly in dompdf PDFs.
 *
 * dompdf neither joins Arabic letters nor lays text out right-to-left, so Arabic
 * comes out as separate, reversed letters. This class does both jobs before the
 * text reaches dompdf:
 *
 *  1. Shaping: each letter is replaced by its joined form (isolated / initial /
 *     medial / final, Unicode "Arabic Presentation Forms-B"), including the
 *     lam-alef ligatures.
 *  2. Ordering: the line is put into visual (left-to-right) order — Arabic runs
 *     are reversed, while English words and numbers stay readable left-to-right.
 *
 * Because the text is reordered, dompdf can't wrap it by itself (it would put the
 * end of a sentence on the first line), so long text is split into lines first.
 * Text without Arabic is returned unchanged. Needs a font with these glyphs; the
 * DejaVu Sans font that ships with dompdf has all of them.
 *
 * In Blade PDF templates: @ar($client->name) or @ar($notes, 60) to wrap at ~60 chars.
 */
class PdfArabic
{
    /** letter => [isolated, final, initial, medial]; two entries = joins only to the previous letter */
    private const FORMS = [
        'ء' => ["\u{FE80}"],
        'آ' => ["\u{FE81}", "\u{FE82}"],
        'أ' => ["\u{FE83}", "\u{FE84}"],
        'ؤ' => ["\u{FE85}", "\u{FE86}"],
        'إ' => ["\u{FE87}", "\u{FE88}"],
        'ئ' => ["\u{FE89}", "\u{FE8A}", "\u{FE8B}", "\u{FE8C}"],
        'ا' => ["\u{FE8D}", "\u{FE8E}"],
        'ب' => ["\u{FE8F}", "\u{FE90}", "\u{FE91}", "\u{FE92}"],
        'ة' => ["\u{FE93}", "\u{FE94}"],
        'ت' => ["\u{FE95}", "\u{FE96}", "\u{FE97}", "\u{FE98}"],
        'ث' => ["\u{FE99}", "\u{FE9A}", "\u{FE9B}", "\u{FE9C}"],
        'ج' => ["\u{FE9D}", "\u{FE9E}", "\u{FE9F}", "\u{FEA0}"],
        'ح' => ["\u{FEA1}", "\u{FEA2}", "\u{FEA3}", "\u{FEA4}"],
        'خ' => ["\u{FEA5}", "\u{FEA6}", "\u{FEA7}", "\u{FEA8}"],
        'د' => ["\u{FEA9}", "\u{FEAA}"],
        'ذ' => ["\u{FEAB}", "\u{FEAC}"],
        'ر' => ["\u{FEAD}", "\u{FEAE}"],
        'ز' => ["\u{FEAF}", "\u{FEB0}"],
        'س' => ["\u{FEB1}", "\u{FEB2}", "\u{FEB3}", "\u{FEB4}"],
        'ش' => ["\u{FEB5}", "\u{FEB6}", "\u{FEB7}", "\u{FEB8}"],
        'ص' => ["\u{FEB9}", "\u{FEBA}", "\u{FEBB}", "\u{FEBC}"],
        'ض' => ["\u{FEBD}", "\u{FEBE}", "\u{FEBF}", "\u{FEC0}"],
        'ط' => ["\u{FEC1}", "\u{FEC2}", "\u{FEC3}", "\u{FEC4}"],
        'ظ' => ["\u{FEC5}", "\u{FEC6}", "\u{FEC7}", "\u{FEC8}"],
        'ع' => ["\u{FEC9}", "\u{FECA}", "\u{FECB}", "\u{FECC}"],
        'غ' => ["\u{FECD}", "\u{FECE}", "\u{FECF}", "\u{FED0}"],
        'ف' => ["\u{FED1}", "\u{FED2}", "\u{FED3}", "\u{FED4}"],
        'ق' => ["\u{FED5}", "\u{FED6}", "\u{FED7}", "\u{FED8}"],
        'ك' => ["\u{FED9}", "\u{FEDA}", "\u{FEDB}", "\u{FEDC}"],
        'ل' => ["\u{FEDD}", "\u{FEDE}", "\u{FEDF}", "\u{FEE0}"],
        'م' => ["\u{FEE1}", "\u{FEE2}", "\u{FEE3}", "\u{FEE4}"],
        'ن' => ["\u{FEE5}", "\u{FEE6}", "\u{FEE7}", "\u{FEE8}"],
        'ه' => ["\u{FEE9}", "\u{FEEA}", "\u{FEEB}", "\u{FEEC}"],
        'و' => ["\u{FEED}", "\u{FEEE}"],
        'ى' => ["\u{FEEF}", "\u{FEF0}"],
        'ي' => ["\u{FEF1}", "\u{FEF2}", "\u{FEF3}", "\u{FEF4}"],
    ];

    /** alef that follows lam => [isolated, final] lam-alef ligature */
    private const LAM_ALEF = [
        'آ' => ["\u{FEF5}", "\u{FEF6}"],
        'أ' => ["\u{FEF7}", "\u{FEF8}"],
        'إ' => ["\u{FEF9}", "\u{FEFA}"],
        'ا' => ["\u{FEFB}", "\u{FEFC}"],
    ];

    private const TATWEEL = 'ـ';

    /** Brackets flip direction inside right-to-left text. */
    private const MIRROR = ['(' => ')', ')' => '(', '[' => ']', ']' => '[', '{' => '}', '}' => '{', '<' => '>', '>' => '<', '«' => '»', '»' => '«'];

    /**
     * Escaped HTML for a PDF template. Arabic text is shaped, reordered and, when
     * $maxChars is given, wrapped onto lines of about that many characters.
     */
    public static function text(?string $value, ?int $maxChars = null): HtmlString
    {
        $value = (string) $value;

        if (! self::hasArabic($value)) {
            return new HtmlString(nl2br(e($value)));
        }

        $lines = [];
        foreach (preg_split('/\R/u', $value) as $paragraph) {
            foreach (self::wrap($paragraph, $maxChars) as $line) {
                $lines[] = e(self::visual($line));
            }
        }

        return new HtmlString(implode('<br>', $lines));
    }

    public static function hasArabic(string $value): bool
    {
        return (bool) preg_match('/\p{Arabic}/u', $value);
    }

    /** One line of logical (typed) text → shaped glyphs in left-to-right visual order. */
    public static function visual(string $line): string
    {
        if (! self::hasArabic($line)) {
            return $line;
        }

        $chars = mb_str_split(self::shape($line));
        $classes = array_map(self::classify(...), $chars);
        $classes = self::resolveNeutrals($classes, $chars);

        // Group into runs of the same direction, then lay runs out right-to-left.
        $runs = [];
        foreach ($chars as $i => $char) {
            $last = array_key_last($runs);
            if ($last !== null && $runs[$last]['dir'] === $classes[$i]) {
                $runs[$last]['chars'][] = $char;
            } else {
                $runs[] = ['dir' => $classes[$i], 'chars' => [$char]];
            }
        }

        $out = '';
        foreach (array_reverse($runs) as $run) {
            $out .= $run['dir'] === 'L'
                ? implode('', $run['chars'])
                : implode('', array_map(fn ($c) => self::MIRROR[$c] ?? $c, array_reverse($run['chars'])));
        }

        return $out;
    }

    /** Replaces letters with their joined presentation forms (logical order is kept). */
    public static function shape(string $text): string
    {
        // Diacritics (tashkeel) can't be positioned by dompdf; drop them.
        $chars = mb_str_split(preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text));
        $count = count($chars);
        $out = '';

        for ($i = 0; $i < $count; $i++) {
            $char = $chars[$i];
            $prevJoins = $i > 0 && self::joinsNext($chars[$i - 1], $chars[$i - 2] ?? null, $chars[$i] ?? null);

            if ($char === 'ل' && isset($chars[$i + 1], self::LAM_ALEF[$chars[$i + 1]])) {
                $out .= self::LAM_ALEF[$chars[$i + 1]][$prevJoins ? 1 : 0];
                $i++;

                continue;
            }

            if (! isset(self::FORMS[$char])) {
                $out .= $char;

                continue;
            }

            $forms = self::FORMS[$char];
            $nextJoins = count($forms) === 4 && isset($chars[$i + 1]) && self::joinsPrevious($chars[$i + 1]);

            $out .= match (true) {
                count($forms) === 1 => $forms[0],
                count($forms) === 2 => $forms[$prevJoins ? 1 : 0],
                $prevJoins && $nextJoins => $forms[3],
                $prevJoins => $forms[1],
                $nextJoins => $forms[2],
                default => $forms[0],
            };
        }

        return $out;
    }

    /** Can $char connect to the letter after it? (lam followed by alef becomes a ligature that doesn't.) */
    private static function joinsNext(string $char, ?string $before, ?string $after): bool
    {
        if ($char === self::TATWEEL) {
            return true;
        }

        // $char is the alef of a lam-alef ligature: the ligature never joins forward.
        if ($before === 'ل' && isset(self::LAM_ALEF[$char])) {
            return false;
        }

        return isset(self::FORMS[$char]) && count(self::FORMS[$char]) === 4;
    }

    private static function joinsPrevious(string $char): bool
    {
        return $char === self::TATWEEL || (isset(self::FORMS[$char]) && count(self::FORMS[$char]) > 1);
    }

    /** R = Arabic, L = Latin letters and digits, N = neutral (spaces, punctuation). */
    private static function classify(string $char): string
    {
        return match (true) {
            (bool) preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $char)
                && ! preg_match('/[\x{0660}-\x{0669}\x{06F0}-\x{06F9}]/u', $char) => 'R',
            (bool) preg_match('/[\p{L}\p{N}]/u', $char) => 'L',
            default => 'N',
        };
    }

    /**
     * Neutrals between two left-to-right characters stay left-to-right (so
     * "Grade 5", "1,234.50" and "2026-01-01" keep their order); a "%" or currency
     * sign touching a number stays with it; every other neutral follows the
     * right-to-left paragraph.
     */
    private static function resolveNeutrals(array $classes, array $chars): array
    {
        $count = count($classes);

        for ($i = 0; $i < $count; $i++) {
            if ($classes[$i] !== 'N') {
                continue;
            }

            $j = $i;
            while ($j < $count && $classes[$j] === 'N') {
                $j++;
            }

            $before = $classes[$i - 1] ?? 'R';
            $after = $classes[$j] ?? 'R';
            $direction = $before === 'L' && $after === 'L' ? 'L' : 'R';

            for ($k = $i; $k < $j; $k++) {
                $classes[$k] = $direction;
            }

            // "50%" / "100$": keep the sign attached to the number before it.
            if ($direction === 'R' && $before === 'L' && preg_match('/^[%$€£]$/u', $chars[$i])) {
                $classes[$i] = 'L';
            }

            $i = $j - 1;
        }

        return $classes;
    }

    /** Splits a paragraph into lines of at most ~$maxChars characters at spaces. */
    private static function wrap(string $paragraph, ?int $maxChars): array
    {
        if (! $maxChars || mb_strlen($paragraph) <= $maxChars) {
            return [$paragraph];
        }

        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($paragraph)) as $word) {
            if ($line !== '' && mb_strlen($line.' '.$word) > $maxChars) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $line === '' ? $word : $line.' '.$word;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }
}
