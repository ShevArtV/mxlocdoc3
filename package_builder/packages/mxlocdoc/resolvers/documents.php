<?php
/**
 * Permission and project documents. Runs after the package files are copied and before they are deleted.
 *
 * @var \xPDO\Transport\xPDOTransport $transport
 * @var array $options
 */

use xPDO\Transport\xPDOTransport;
use xPDO\xPDO;

if (!$transport->xpdo) {
    return true;
}

$modx = $transport->xpdo;
$component = MODX_CORE_PATH . 'components/mxlocdoc/';
$uninstall = $options[xPDOTransport::PACKAGE_ACTION] === xPDOTransport::ACTION_UNINSTALL;
if (!is_file($component . 'install/storage.class.php') || !is_file($component . 'install/permission.class.php')) {
    $modx->log(xPDO::LOG_LEVEL_ERROR, '[mxLocDoc] installer files are missing, documents were not checked');

    return $uninstall;
}
require_once $component . 'install/storage.class.php';
require_once $component . 'install/permission.class.php';

$permission = new mxLocDocPermission($modx);
$storage = new mxLocDocStorage($modx);
if ($uninstall) {
    $permission->revoke();

    return $storage->rescue();
}
$permission->grant();

// Left by the previous releases, the code does not use it any more.
$files = new mxLocDocFiles([]);
$files->removeTree($component . 'vendor');
foreach (['composer.json', 'composer.lock'] as $name) {
    if (is_file($component . $name)) {
        @unlink($component . $name);
    }
}

return $storage->install();
