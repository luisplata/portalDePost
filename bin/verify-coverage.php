<?php

/**
 * Verifica el umbral minimo de cobertura de lineas a partir de un clover.xml.
 *
 * Uso:
 *   php bin/verify-coverage.php build/coverage/clover.xml [minPercent]
 *
 * El minimo tambien puede venir por env COVERAGE_MIN (el argumento gana).
 * Sale con codigo 1 si la cobertura es menor al umbral, si el archivo no
 * existe o si no contiene lineas medibles.
 */

$cloverPath = isset($argv[1]) ? $argv[1] : 'build/coverage/clover.xml';
$minRaw = isset($argv[2]) ? $argv[2] : (getenv('COVERAGE_MIN') !== false ? getenv('COVERAGE_MIN') : '85');

if (!is_numeric($minRaw) || (float) $minRaw < 0 || (float) $minRaw > 100) {
    fwrite(STDERR, "Umbral de cobertura invalido: {$minRaw}\n");
    exit(1);
}
$min = (float) $minRaw;

if (!is_file($cloverPath)) {
    fwrite(STDERR, "No existe el reporte de cobertura: {$cloverPath}\n");
    exit(1);
}

$previous = libxml_use_internal_errors(true);
$xml = simplexml_load_file($cloverPath);
libxml_clear_errors();
libxml_use_internal_errors($previous);

if ($xml === false) {
    fwrite(STDERR, "No se pudo parsear el clover XML: {$cloverPath}\n");
    exit(1);
}

$total = 0;
$covered = 0;
$files = [];

foreach ($xml->project->file as $file) {
    $fileTotal = 0;
    $fileCovered = 0;

    foreach ($file->line as $line) {
        if ((string) $line['type'] !== 'stmt') {
            continue;
        }
        $fileTotal++;
        if ((int) $line['count'] > 0) {
            $fileCovered++;
        }
    }

    if ($fileTotal === 0) {
        continue;
    }

    $total += $fileTotal;
    $covered += $fileCovered;
    $files[] = [
        'name' => (string) $file['name'],
        'total' => $fileTotal,
        'covered' => $fileCovered,
        'pct' => ($fileCovered / $fileTotal) * 100,
    ];
}

if ($total === 0) {
    fwrite(STDERR, "El reporte no tiene lineas medibles: {$cloverPath}\n");
    exit(1);
}

$pct = ($covered / $total) * 100;
printf(
    "Cobertura de lineas: %.2f%% (%d/%d) - minimo %.2f%%\n",
    $pct,
    $covered,
    $total,
    $min
);

if ($pct < $min) {
    usort($files, function ($a, $b) {
        return $a['pct'] <=> $b['pct'];
    });
    fwrite(STDERR, "Umbral de cobertura NO alcanzado. Archivos con menor cobertura:\n");
    foreach (array_slice($files, 0, 10) as $file) {
        fwrite(STDERR, sprintf(
            "  %.2f%% (%d/%d) %s\n",
            $file['pct'],
            $file['covered'],
            $file['total'],
            $file['name']
        ));
    }
    exit(1);
}

exit(0);
