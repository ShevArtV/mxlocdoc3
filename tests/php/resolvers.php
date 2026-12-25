<?php
/**
 * Резолверы plugins и leftovers на подставном транспорте: обновление сохраняет выбор владельца сайта,
 * удаление убирает записи пакета.
 * Запуск: php tests/php/resolvers.php
 */

use xPDO\Transport\xPDOTransport;

set_error_handler(function ($no, $msg, $file, $line) {
    if (error_reporting() & $no) {
        throw new ErrorException($msg, 0, $no, $file, $line);
    }
});

require __DIR__ . '/transport.php';

class Item
{
    public $row;
    public $saves = 0;

    public function __construct(array $row)
    {
        $this->row = $row;
    }

    public function get($key)
    {
        return $this->row[$key];
    }

    public function set($key, $value)
    {
        $this->row[$key] = $value;
    }

    public function save()
    {
        $this->saves++;
    }
}

class Record
{
    private $site;
    private $id;

    public function __construct(Site $site, $id)
    {
        $this->site = $site;
        $this->id = $id;
    }

    public function remove()
    {
        $this->site->removed[] = $this->id;
    }
}

class Site
{
    public $items = array();
    public $removed = array();

    private static function id($class, array $key)
    {
        $parts = explode('\\', $class);

        return end($parts) . json_encode(array_map('strval', $key));
    }

    public function getOption($key, $options = null, $default = null)
    {
        return $default;
    }

    public function getObject($class, array $key)
    {
        $id = self::id($class, $key);

        return isset($this->items[$id]) ? $this->items[$id] : null;
    }

    public function getCollection($class, array $where, $cache = true)
    {
        return array(new Record($this, self::id($class, $where) . ($cache ? ' из кэша' : '')));
    }

    public function removeCollection($class, array $where)
    {
        $this->removed[] = self::id($class, $where);
    }
}

$resolvers = __DIR__ . '/../../package_builder/packages/mxlocdoc/resolvers/';
$failed = 0;
$check = function ($what, $expected, $run) use (&$failed) {
    try {
        $actual = $run();
    } catch (Throwable $e) {
        $actual = $e->getMessage();
    }
    $ok = $actual === $expected;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . ($ok ? '' : ': ' . json_encode($actual, 256)) . "\n";
};
$action = function ($name, array $more = array()) {
    return $more + array(xPDOTransport::PACKAGE_ACTION => $name);
};

// Сразу после записи архива: приоритет 0, плагин включён. В _preserved первая запись объекта — прежняя, вторая — повтор.
$plugins = function (array $options) use ($resolvers) {
    return function () use ($resolvers, $options) {
        $event = function ($name, $priority) {
            return array('object' => array('pluginid' => 3, 'event' => $name, 'priority' => $priority));
        };
        $plugin = function ($disabled) {
            return array('object' => array('id' => 3, 'plugincode' => '', 'disabled' => $disabled));
        };
        $transport = new xPDOTransport();
        $transport->xpdo = $site = new Site();
        foreach (array('mine', 'same', 'fresh') as $name) {
            $site->items['modPluginEvent' . json_encode(array('pluginid' => '3', 'event' => $name))] = new Item(array('priority' => 0));
        }
        $site->items['modPlugin{"id":"3"}'] = new Item(array('disabled' => 0));
        $transport->_preserved = array(
            array('files' => array()), array('object' => array('key' => 'setting')),
            $event('mine', 7), $event('same', 0), $event('gone', 5), $plugin(1), $event('mine', 0), $plugin(0),
        );
        $state = array(require $resolvers . 'plugins.php');
        foreach ($site->items as $item) {
            $state[] = reset($item->row) . '/' . $item->saves;
        }

        return implode(' ', $state);
    };
};
$check('обновление: прежние приоритет и «отключён», лишних записей нет', '1 7/1 0/0 0/0 1/1', $plugins($action(xPDOTransport::ACTION_UPGRADE)));
$check('установка: значения архива', '1 0/0 0/0 0/0 0/0', $plugins($action(xPDOTransport::ACTION_INSTALL)));
$check('удаление: приоритеты не трогает', '1 0/0 0/0 0/0 0/0', $plugins($action(xPDOTransport::ACTION_UNINSTALL)));

$leftovers = function (array $options) use ($resolvers) {
    return function () use ($resolvers, $options) {
        $transport = new xPDOTransport();
        $transport->xpdo = $site = new Site();
        $result = require $resolvers . 'leftovers.php';

        return array($result, $site->removed);
    };
};
$records = array(
    'modSystemSetting{"namespace":"mxlocdoc","key:!=":"mxlocdoc.docs_path"}', 'modMenu{"namespace":"mxlocdoc"}',
    'modPlugin{"name":"mxLocDocCacheClear"}', 'modCategory{"category":"mxLocDoc"}',
    'modAccessNamespace{"target":"mxlocdoc"}', 'modNamespace{"name":"mxlocdoc"}',
);
$uninstall = xPDOTransport::ACTION_UNINSTALL;
$check('удаление: все записи, кроме пути к документам', array(true, $records), $leftovers($action($uninstall)));
$check('удаление в режиме «убрать»', array(true, $records), $leftovers($action($uninstall, array(xPDOTransport::PREEXISTING_MODE => '1'))));
$check('возврат к прежней версии: записи остаются', array(true, array()), $leftovers($action($uninstall, array(xPDOTransport::PREEXISTING_MODE => '2'))));
$check('обновление: записи остаются', array(true, array()), $leftovers($action(xPDOTransport::ACTION_UPGRADE)));
exit($failed ? 1 : 0);
