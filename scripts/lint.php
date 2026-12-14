<?php

$root = dirname(__DIR__);
$directories = ['app', 'bootstrap', 'config', 'database', 'routes', 'tests'];
$failures = 0;

foreach ($directories as $directory) {
    $path = $root.DIRECTORY_SEPARATOR.$directory;

    if (! is_dir($path)) {
        continue;
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($files as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $output = [];
        $exitCode = 0;
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file->getPathname()).' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            $failures++;
            fwrite(STDERR, implode(PHP_EOL, $output).PHP_EOL);
        }
    }
}

if ($failures > 0) {
    fwrite(STDERR, "{$failures} arquivo(s) PHP com erro de sintaxe.".PHP_EOL);
    exit(1);
}

echo "Nenhum erro de sintaxe PHP encontrado.".PHP_EOL;
