<?php
/**
 * Leftovers on removal: records which MODX keeps after an update, because it takes them for foreign.
 * The path to the documents stays (see mxLocDocStorage::rescue), so does everything on a rollback.
 *
 * @var \xPDO\Transport\xPDOTransport $transport
 * @var array $options
 */

use MODX\Revolution\modAccessNamespace;
use MODX\Revolution\modCategory;
use MODX\Revolution\modMenu;
use MODX\Revolution\modNamespace;
use MODX\Revolution\modPlugin;
use MODX\Revolution\modSystemSetting;
use xPDO\Transport\xPDOTransport;

/** @var \MODX\Revolution\modX $modx */
$modx =& $transport->xpdo;

if ($options[xPDOTransport::PACKAGE_ACTION] !== xPDOTransport::ACTION_UNINSTALL) {
    return true;
}
$mode = isset($options[xPDOTransport::PREEXISTING_MODE]) ? (int)$options[xPDOTransport::PREEXISTING_MODE] : 0;
if ($mode === xPDOTransport::RESTORE_PREEXISTING) {
    return true;
}
$criteria = array(
    modSystemSetting::class => array('namespace' => 'mxlocdoc', 'key:!=' => 'mxlocdoc.docs_path'),
    modMenu::class => array('namespace' => 'mxlocdoc'),
    modPlugin::class => array('name' => 'mxLocDocCacheClear'),
    modCategory::class => array('category' => 'mxLocDoc'),
);
foreach ($criteria as $class => $where) {
    foreach ($modx->getCollection($class, $where, false) as $item) {
        $item->remove();
    }
}
// remove() of a namespace takes all its settings along, the path to the documents too.
$modx->removeCollection(modAccessNamespace::class, array('target' => 'mxlocdoc'));
$modx->removeCollection(modNamespace::class, array('name' => 'mxlocdoc'));

return true;
