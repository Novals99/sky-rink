<?php

declare(strict_types=1);

/**
 * Portable PHPUnit runner for environments where PHP's is_readable()
 * returns false despite files being readable (e.g., restricted Windows ACL sandboxes).
 * Reads environment variables/constants from phpunit.xml, preloads tests/bootstrap.php,
 * and invokes PHPUnit without modifying vendor/.
 */
$root = dirname(__DIR__);
chdir($root);

$xmlFile = $root . DIRECTORY_SEPARATOR . 'phpunit.xml';
if (is_file($xmlFile)) {
    $xml = simplexml_load_file($xmlFile);
    if ($xml && isset($xml->php)) {
        foreach ($xml->php->const as $const) {
            $name = (string) $const['name'];
            $val  = (string) $const['value'];
            if (! defined($name)) {
                define($name, $val);
            }
        }
        foreach ($xml->php->server as $srv) {
            $name = (string) $srv['name'];
            $val  = (string) $srv['value'];
            $_SERVER[$name] = $val;
        }
        foreach ($xml->php->env as $env) {
            $name = (string) $env['name'];
            $val  = (string) $env['value'];
            putenv("{$name}={$val}");
            $_ENV[$name]    = $val;
            $_SERVER[$name] = $val;
        }
    }
}

require_once $root . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$args = array_slice($argv, 1);
$cmd  = array_merge(['phpunit', '--no-configuration', '--testdox'], $args ?: ['tests/feature']);

$app = new PHPUnit\TextUI\Application();
$app->run($cmd);
