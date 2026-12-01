<?php

declare(strict_types=1);

$file = $argv[1] ?? 'coverage.clover.xml';
$minimum = (float) ($argv[2] ?? 80);

if (!is_file($file)) {
    fwrite(STDERR, "Missing coverage file: {$file}\n");
    exit(1);
}

$xml = simplexml_load_file($file);
if ($xml === false || !isset($xml->project->metrics)) {
    fwrite(STDERR, "Invalid clover report: {$file}\n");
    exit(1);
}

$metrics = $xml->project->metrics;
$statements = (int) $metrics['statements'];
$covered = (int) $metrics['coveredstatements'];
$percent = $statements > 0 ? $covered / $statements * 100 : 0.0;

printf("Coverage: %.1f%% (%d/%d statements)\n", $percent, $covered, $statements);

if ($percent < $minimum) {
    fwrite(STDERR, sprintf("Coverage %.1f%% is below the required %.1f%%\n", $percent, $minimum));
    exit(1);
}
