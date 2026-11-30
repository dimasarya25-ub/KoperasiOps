<?php

/**
 * Runner pengujian mandiri KoperasiOps.
 * Menghindari kendala pemeriksaan Win32 is_readable pada restricted token terminal.
 */

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
putenv('SESSION_DRIVER=array');

require __DIR__ . '/../vendor/autoload.php';

$args = array_slice($argv, 1);
if (empty($args)) {
    $args = ['tests'];
}

array_unshift($args, 'phpunit', '--no-configuration');

$exitCode = (new PHPUnit\TextUI\Application)->run($args);

exit($exitCode);

