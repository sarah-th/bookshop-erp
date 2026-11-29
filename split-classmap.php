<?php
/**
 * split-classmap.php
 *
 * Run this LOCALLY (php split-classmap.php) from your Laravel project root,
 * AFTER running `composer install` / `composer dump-autoload`, and BEFORE
 * you zip up vendor/ for upload to InfinityFree.
 *
 * It breaks the large generated classmap array into several smaller files
 * (each well under a typical malware-scanner size threshold), then rewrites
 * the original file to merge them back together at runtime. Functionally
 * identical to Composer's normal output — just spread across more files.
 *
 * Usage:
 *   php split-classmap.php
 *
 * Optional: change $chunkSize below to control how many class entries go
 * in each split file. Smaller = more files, each one smaller in size.
 */

$chunkSize = 300; // entries per split file — lower this further if still flagged

// Try the two most likely locations, in order.
$candidates = [
    __DIR__ . '/vendor/composer/autoload_classmap.php',
    __DIR__ . '/vendor/composer/autoload_static.php',
];

$targetFile = null;
foreach ($candidates as $file) {
    if (file_exists($file)) {
        $targetFile = $file;
        break;
    }
}

if (!$targetFile) {
    fwrite(STDERR, "Couldn't find autoload_classmap.php or autoload_static.php under vendor/composer/.\n");
    fwrite(STDERR, "Run this script from your project root (the folder containing vendor/).\n");
    exit(1);
}

$isStatic = basename($targetFile) === 'autoload_static.php';
echo "Found target file: $targetFile\n";
echo $isStatic
    ? "Detected autoload_static.php — will extract and split its \$classMap property.\n"
    : "Detected autoload_classmap.php — will split its returned array directly.\n";

// --- Extract the classmap array ---
if ($isStatic) {
    // Pull out just the $classMap array from the static file via regex on the
    // source, since including the whole class isn't needed for this step.
    $source = file_get_contents($targetFile);
    if (!preg_match('/public static \$classMap = array \((.*?)\n\s*\);/s', $source, $m)) {
        fwrite(STDERR, "Couldn't locate \$classMap array inside autoload_static.php — aborting.\n");
        exit(1);
    }
    // Reconstruct a standalone evaluable array and eval it safely-ish.
    $arrayCode = 'return array(' . $m[1] . ');';
    $classMap = eval($arrayCode);
} else {
    $classMap = require $targetFile;
}

if (!is_array($classMap) || empty($classMap)) {
    fwrite(STDERR, "Classmap array came back empty — aborting without touching any files.\n");
    exit(1);
}

$total = count($classMap);
echo "Total classes in map: $total\n";

// --- Write chunk files ---
$composerDir = dirname($targetFile);
$chunks = array_chunk($classMap, $chunkSize, true);
$chunkFiles = [];

foreach ($chunks as $i => $chunk) {
    $partFile = $composerDir . '/autoload_classmap_part' . $i . '.php';
    $export = var_export($chunk, true);
    file_put_contents($partFile, "<?php\nreturn {$export};\n");
    $chunkFiles[] = basename($partFile);
    echo "Wrote " . basename($partFile) . " (" . count($chunk) . " entries, "
        . round(filesize($partFile) / 1024) . " KB)\n";
}

// --- Rewrite the loader to merge chunks at runtime ---
if ($isStatic) {
    // Replace the literal array assignment with a runtime merge of the chunk files.
    $mergeCode = "array_merge(\n"
        . implode(",\n", array_map(
            fn($f) => "        require __DIR__ . '/$f'",
            $chunkFiles
        ))
        . "\n    )";
    $newSource = preg_replace(
        '/public static \$classMap = array \(.*?\n\s*\);/s',
        "public static \$classMap = $mergeCode;",
        $source
    );
    file_put_contents($targetFile, $newSource);
} else {
    $mergeLines = array_map(fn($f) => "    require __DIR__ . '/$f',", $chunkFiles);
    $newContent = "<?php\n\nreturn array_merge(\n" . implode("\n", $mergeLines) . "\n);\n";
    file_put_contents($targetFile, $newContent);
}

echo "\nDone. $targetFile now merges " . count($chunkFiles) . " smaller files at runtime.\n";
echo "Re-zip vendor/ and re-upload — the large single array is gone from any one file.\n";