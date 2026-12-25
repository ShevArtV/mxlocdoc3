<?php
/**
 * The order of plugins and a disabled plugin are the choice of the site owner. An update writes the values of the
 * archive over them, so the previous ones are put back here. A new event keeps the priority of the archive.
 *
 * @var \xPDO\Transport\xPDOTransport $transport
 * @var array $options
 */

use MODX\Revolution\modPlugin;
use MODX\Revolution\modPluginEvent;
use xPDO\Transport\xPDOTransport;

if ($options[xPDOTransport::PACKAGE_ACTION] !== xPDOTransport::ACTION_UPGRADE) {
    return true;
}
/** @var \MODX\Revolution\modX $modx */
$modx =& $transport->xpdo;

// xPDO keeps the previous fields of updated objects for a rollback. The first record of an object is the real one.
$seen = array();
foreach ($transport->_preserved as $preserved) {
    $old = isset($preserved['object']) ? $preserved['object'] : array();
    if (isset($old['pluginid'], $old['event'], $old['priority'])) {
        $class = modPluginEvent::class;
        $key = array('pluginid' => $old['pluginid'], 'event' => $old['event']);
        $field = 'priority';
    } elseif (isset($old['id'], $old['plugincode'], $old['disabled'])) {
        $class = modPlugin::class;
        $key = array('id' => $old['id']);
        $field = 'disabled';
    } else {
        continue;
    }
    $id = $class . implode('|', $key);
    if (isset($seen[$id])) {
        continue;
    }
    $seen[$id] = true;
    $item = $modx->getObject($class, $key);
    if ($item && (int)$item->get($field) !== (int)$old[$field]) {
        $item->set($field, $old[$field]);
        $item->save();
    }
}

return true;
