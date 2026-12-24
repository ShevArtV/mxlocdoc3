<?php
/**
 * mxLocDoc namespace bootstrap.
 *
 * Loaded automatically by the MODX 3 core for the mxlocdoc namespace on every request of the site
 * (see \MODX\Revolution\modX::_loadExtensionPackages), so it must never stop the site.
 *
 * @var \MODX\Revolution\modX $modx
 * @var array $namespace
 *
 * @package mxlocdoc
 */
if (!isset($modx, $namespace)) {
    return;
}

$source = $namespace['path'] . 'src/';
if (!is_file($source . 'MxLocDoc.php')) {
    $modx->log(
        \MODX\Revolution\modX::LOG_LEVEL_ERROR,
        '[mxLocDoc] package files are missing in ' . $source . ', the section is unavailable. Reinstall the package.'
    );

    return;
}

spl_autoload_register(static function ($class) use ($source) {
    if (strncmp($class, 'MxLocDoc\\', 9) !== 0) {
        return;
    }
    $file = $source . str_replace('\\', '/', substr($class, 9)) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$modx->services->add('mxlocdoc', function ($c) use ($modx) {
    return new \MxLocDoc\MxLocDoc($modx);
});
