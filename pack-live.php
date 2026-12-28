<?php

/**
 * Packs this project into ..\samuel-live.zip for uploading to the live server.
 * It only reads the project. Secrets (.env) and local-only files are left out.
 *
 * Run: php pack-live.php
 */

set_time_limit(0);

$root = str_replace('\\', '/', __DIR__);
$target = dirname($root).'/samuel-live.zip';

$skip = [
    'node_modules', '.git', '.claude', '.idea', '.vscode',
    'public/storage', 'public/hot', 'public/fonts-manifest.dev.json',
    'database/database.sqlite', 'storage/app/private/livewire-tmp',
    'pack-live.php',
];

if (! class_exists('ZipArchive')) {
    exit("STOP: this PHP has no zip support.\n");
}

$wanted = function (string $path) use ($skip): bool {
    if (in_array($path, $skip, true)) {
        return false;
    }

    // Every .env file stays here, except the blank example.
    if (preg_match('#^\.env(\..+)?$#', $path) && $path !== '.env.example') {
        return false;
    }

    // Old logs, sessions and compiled pages are not needed on the server.
    return ! preg_match('#^storage/(logs|framework/(sessions|views|cache/data|testing))/(?!\.gitignore$).+#', $path);
};

$zip = new ZipArchive;

if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    exit("STOP: could not create {$target}\n");
}

$files = 0;
$walk = function (string $folder) use (&$walk, &$files, $zip, $root, $wanted): void {
    foreach (scandir($folder === '' ? $root : "{$root}/{$folder}") as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }

        $path = ltrim("{$folder}/{$name}", '/');

        if (! $wanted($path)) {
            continue;
        }

        if (is_dir("{$root}/{$path}")) {
            $zip->addEmptyDir($path);
            $walk($path);
        } elseif ($zip->addFile("{$root}/{$path}", $path)) {
            $files++;
        } else {
            exit("STOP: could not add {$path}\n");
        }
    }
};

echo "Packing, please wait...\n";
$walk('');

if (! $zip->close()) {
    exit("STOP: the zip was not finished.\n");
}

// Open it again and make sure the important files are really inside.
$check = new ZipArchive;

if ($check->open($target, ZipArchive::CHECKCONS) !== true) {
    exit("STOP: the zip is damaged.\n");
}

foreach (['artisan', 'public/index.php', 'public/build/manifest.json', 'vendor/autoload.php', 'resources/views/pages/settings/⚡profile.blade.php'] as $must) {
    if ($check->locateName($must) === false) {
        exit("STOP: {$must} is missing from the zip.\n");
    }
}

if ($check->locateName('.env') !== false) {
    exit("STOP: .env is inside the zip. Do not upload it.\n");
}

$check->close();

echo "GOOD - {$files} files packed\n";
echo 'Size: '.number_format(filesize($target))." bytes\n";
echo "File: {$target}\n";
