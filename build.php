<?php

declare(strict_types=1);

/**
 * Build the Joomla component and its plugins into one installable package.
 *
 * Usage: php build.php <output-directory>
 */

if (PHP_SAPI !== 'cli' || $argc !== 2 || !class_exists(ZipArchive::class)) {
    fwrite(STDERR, "Run php build.php <output-directory> with the PHP zip extension enabled.\n");
    exit(1);
}

/**
 * Build a ZIP with Joomla manifests at its root.
 *
 * @param array<string,string> $files ZIP entries mapped to local files or directories.
 */
function buildZip(string $destination, array $files): void
{
    $zip = new ZipArchive();
    if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot write ' . $destination);
    }

    foreach ($files as $name => $source) {
        if (is_dir($source)) {
            $filesInFolder = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($filesInFolder as $file) {
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($source) + 1));
                if (!$zip->addFile($file->getPathname(), $name . '/' . $relative)) {
                    throw new RuntimeException('Cannot add ' . $relative);
                }
            }
        } elseif (!$zip->addFile($source, $name)) {
            throw new RuntimeException('Cannot add ' . $source);
        }
    }

    if (!$zip->close()) {
        throw new RuntimeException('Cannot finalize ' . $destination);
    }
}

$root = __DIR__;
$output = $argv[1];
if (!is_dir($output) && !mkdir($output, 0777, true)) {
    throw new RuntimeException('Cannot create ' . $output);
}
$manifest = simplexml_load_file($root . '/package/pkg_csc.xml');
if ($manifest === false) {
    throw new RuntimeException('Cannot read the package manifest.');
}
$temporary = sys_get_temp_dir() . '/csc-build-' . bin2hex(random_bytes(6));
if (!mkdir($temporary)) {
    throw new RuntimeException('Cannot create a temporary build directory.');
}

$component = $temporary . '/com_csc.zip';
$plugin = $temporary . '/plg_fields_csc.zip';
$console = $temporary . '/plg_console_csc.zip';
$task = $temporary . '/plg_task_csc.zip';
$package = $output . '/pkg_csc-' . $manifest->version . '.zip';
try {
    $pluginSource = $root . '/plugin/fields/csc';
    buildZip($component, [
        'csc.xml' => $root . '/component/csc.xml',
        'install.php' => $root . '/component/install.php',
        'admin' => $root . '/component/admin',
        'site' => $root . '/component/site',
        'media' => $root . '/component/media',
        'LICENSE.txt' => $root . '/LICENSE.txt',
    ]);
    buildZip($plugin, [
        'csc.xml' => $pluginSource . '/csc.xml',
        'services' => $pluginSource . '/services',
        'params' => $pluginSource . '/params',
        'src' => $pluginSource . '/src',
        'tmpl' => $pluginSource . '/tmpl',
        'language' => $pluginSource . '/language',
        'LICENSE.txt' => $root . '/LICENSE.txt',
    ]);
    $consoleSource = $root . '/plugin/console/csc';
    buildZip($console, [
        'csc.xml' => $consoleSource . '/csc.xml',
        'services' => $consoleSource . '/services',
        'src' => $consoleSource . '/src',
        'language' => $consoleSource . '/language',
        'LICENSE.txt' => $root . '/LICENSE.txt',
    ]);
    $taskSource = $root . '/plugin/task/csc';
    buildZip($task, [
        'csc.xml' => $taskSource . '/csc.xml',
        'install.php' => $taskSource . '/install.php',
        'services' => $taskSource . '/services',
        'src' => $taskSource . '/src',
        'forms' => $taskSource . '/forms',
        'language' => $taskSource . '/language',
        'LICENSE.txt' => $root . '/LICENSE.txt',
    ]);
    buildZip($package, [
        'pkg_csc.xml' => $root . '/package/pkg_csc.xml',
        'install.php' => $root . '/package/install.php',
        'language' => $root . '/package/language',
        'packages/com_csc.zip' => $component,
        'packages/plg_fields_csc.zip' => $plugin,
        'packages/plg_console_csc.zip' => $console,
        'packages/plg_task_csc.zip' => $task,
        'LICENSE.txt' => $root . '/LICENSE.txt',
        'DATA-NOTICE.md' => $root . '/DATA-NOTICE.md',
    ]);
} finally {
    foreach ([$component, $plugin, $console, $task] as $archive) {
        if (is_file($archive)) {
            unlink($archive);
        }
    }
    rmdir($temporary);
}

echo $package . PHP_EOL;
