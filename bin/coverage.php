<?php
// Every line of the plugin has to be run by at least one of the test runs. Usage: php bin/coverage.php <clover file>...

declare(strict_types=1);

const PLUGIN = 'eaaguard-accessibility-checker/';
$counts = [];
$files = [];
foreach (array_slice($argv, 1) as $path) {
    $report = is_file($path) ? simplexml_load_file($path) : false;
    if ($report === false) {
        fwrite(STDERR, "{$path} is no report\n");
        exit(1);
    }
    foreach ($report->xpath('//file') as $file) {
        $name = substr((string) $file['name'], strrpos((string) $file['name'], PLUGIN) + strlen(PLUGIN));
        $files[$name] = true;
        $source = file(dirname(__DIR__) . '/' . PLUGIN . $name);
        foreach ($file->xpath('line[@type="stmt"]') as $line) {
            // The guard against a direct call ends the process, so no test comes back from it.
            if (str_ends_with(rtrim($source[(int) $line['num'] - 1]), '|| exit;')) {
                continue;
            }
            $counts["{$name}:{$line['num']}"] = ($counts["{$name}:{$line['num']}"] ?? 0) + (int) $line['count'];
        }
    }
}
$missing = array_keys($counts, 0, true);
// A file no test has loaded is in no report.
$root = dirname(__DIR__) . '/' . PLUGIN;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
    $name = substr($file->getPathname(), strlen($root));
    if ($file->getExtension() === 'php' && !str_starts_with($name, 'languages/') && !isset($files[$name])) {
        $missing[] = $name;
    }
}
echo $missing === [] ? 'Every one of ' . count($counts) . " lines is tested\n" : 'Not tested: ' . implode(', ', $missing) . "\n";
exit($missing === [] ? 0 : 1);
