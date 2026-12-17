<?php

declare(strict_types = 1);

$file = $argv[1] ?? 'var/coverage/clover.xml';
$minimum = (float) ($argv[2] ?? '80');

$xml = simplexml_load_file($file);

if ($xml === false) {
    fwrite(STDERR, "Unable to read the coverage report: {$file}\n");
    exit(1);
}

$metrics = $xml->project->metrics;
$statements = (int) $metrics['statements'];
$covered = (int) $metrics['coveredstatements'];

if ($statements === 0) {
    fwrite(STDOUT, "No executable lines in src/ yet; coverage check skipped.\n");
    exit(0);
}

$coverage = $covered / $statements * 100;

fwrite(STDOUT, sprintf("Line coverage: %.2f%% (minimum %.2f%%)\n", $coverage, $minimum));

exit($coverage >= $minimum ? 0 : 1);
