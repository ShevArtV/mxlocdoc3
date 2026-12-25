<?php
/**
 * Keeps project documents outside the package directory, so that neither an update nor a removal
 * of the package can touch them.
 *
 * @package mxlocdoc
 * @subpackage install
 */
if (!defined('MODX_CORE_PATH')) {
    exit;
}
require_once dirname(__FILE__) . '/files.class.php';

class mxLocDocStorage
{
    const CLASS_PREFIX = 'MODX\\Revolution\\';
    const SETTING = 'mxlocdoc.docs_path';

    /** Everything the package itself puts into its core directory. */
    protected $packageEntries = array(
        'bootstrap.php', 'composer.json', 'composer.lock', 'controllers', 'docs', 'elements', 'install', 'lexicon',
        'manual', 'model', 'processors', 'services', 'src', 'templates', 'vendor',
    );

    protected $packageTexts = array('changelog.txt', 'readme.txt', 'license.txt');

    /** @var \MODX\Revolution\modX */
    protected $modx;

    /** @var mxLocDocFiles */
    protected $files;

    protected $component;
    protected $storage;

    public function __construct($modx)
    {
        $this->modx = $modx;
        $this->files = new mxLocDocFiles(include dirname(__FILE__) . '/shipped.php');
        $this->component = $this->files->normalize(MODX_CORE_PATH . 'components/mxlocdoc');
        $this->storage = $this->files->normalize(MODX_CORE_PATH . 'mxlocdoc');
    }

    /**
     * New site: create the folder with the manual. Existing one: move documents out of the package directory.
     *
     * @return bool
     */
    public function install()
    {
        $settings = $this->findSettings();
        $result = $this->moveDocuments($settings);

        $system = $this->systemSetting();
        $path = $system ? $this->expand($system->get('value')) : '';
        if ($path === '' || ($this->isPackagePath($path) && !is_dir($path))) {
            $result = $this->createDefault($system) && $result;
        }

        foreach ($this->managedFolders() as $folder) {
            $this->files->refresh($this->component . '/manual', $folder);
        }
        $this->modx->cacheManager->refresh(array(
            'system_settings' => array(),
            'context_settings' => array('contexts' => $this->contexts()),
        ));

        return $result;
    }

    /**
     * Called before the package files are deleted: whatever is not a part of the package leaves its directory.
     *
     * @return bool
     */
    public function rescue()
    {
        $result = true;
        $this->files->removeShipped($this->component . '/docs', $this->packageTexts);
        foreach ($this->files->entries($this->component) as $name) {
            $path = $this->component . '/' . $name;
            if (is_link($path)) {
                // Deleting a directory follows links, so only the link itself is removed.
                $this->files->unlink($path);
            } elseif ($name === 'docs') {
                $result = $this->rescueDocs($path) && $result;
            } elseif (!in_array($name, $this->packageEntries, true)) {
                $result = $this->rescueEntry($path, $this->newFolder() . '/' . $name) && $result;
            }
        }

        $system = $this->systemSetting();
        // A path to a kept folder stays: the next installation goes on with the same documents.
        if ($system && $this->isPackagePath($this->expand($system->get('value')))) {
            $system->remove();
        }

        return $result;
    }

    protected function rescueDocs($path)
    {
        $entries = array_diff($this->files->entries($path), $this->packageTexts);
        if (!$entries) {
            return true;
        }

        $target = $this->newFolder() . '/' . ($this->managedFolders() ? 'saved' : 'docs');
        $result = true;
        foreach ($entries as $name) {
            $result = $this->rescueEntry($path . '/' . $name, $target . '/' . $name) && $result;
        }

        return $result;
    }

    protected function rescueEntry($source, $target)
    {
        if ($this->prepareStorage() && $this->files->move($source, $target)) {
            $this->log('INFO', 'saved ' . $source . ' to ' . $target);
            return true;
        }
        $this->log('ERROR', 'could not save ' . $source . ' to ' . $target);

        return false;
    }

    /**
     * Copy, compare, switch the settings and only then clean the old place.
     */
    protected function moveDocuments(array $settings)
    {
        $moved = array();
        $result = true;
        foreach ($settings as $setting) {
            $path = $this->expand($setting->get('value'));
            if ($path === '' || !$this->isPackagePath($path) || !is_dir($path)) {
                continue;
            }

            $real = $this->files->normalize(realpath($path));
            if (!isset($moved[$real])) {
                $moved[$real] = $this->isPackagePath($real) ? $this->copyDocuments($real) : $real;
            }
            if ($moved[$real] === false) {
                $result = false;
                continue;
            }

            $setting->set('value', $this->settingValue($moved[$real]));
            if (!$setting->save()) {
                $this->log('ERROR', 'could not save the new documentation path ' . $moved[$real]);
                $moved[$real] = false;
                $result = false;
            }
        }

        foreach ($moved as $source => $target) {
            if ($target === false || $target === $source) {
                continue;
            }
            $this->files->removeCopied($source, $target, $this->textsOf($source));
            $this->log('INFO', 'documentation moved from ' . $source . ' to ' . $target);
        }
        if (!in_array(false, $moved, true)) {
            $this->files->removeShipped($this->component . '/docs', $this->packageTexts);
        }

        return $result;
    }

    /**
     * @return string|false
     */
    protected function copyDocuments($source)
    {
        $target = $this->newFolder() . '/docs';
        $manual = $this->component . '/manual';
        if ($this->prepareStorage()) {
            $copied = $this->files->hasOwnFiles($source, $this->textsOf($source))
                ? $this->files->copy($source, $target, $this->textsOf($source))
                : $this->files->copy($manual, $target);
            if ($copied) {
                return $target;
            }
        }

        $this->files->removeTree(dirname($target));
        $this->log('ERROR', 'could not copy ' . $source . ' to ' . $target . ', documentation stays in the old place');

        return false;
    }

    protected function createDefault($setting)
    {
        $folders = $this->managedFolders();
        if (count($folders) > 1) {
            $this->log('WARN', 'several documentation folders found, the latest one is used: ' . $folders[0]);
        }
        $target = $folders ? $folders[0] : $this->newFolder() . '/docs';
        if (!$folders && (!$this->prepareStorage() || !$this->files->copy($this->component . '/manual', $target))) {
            $this->files->removeTree(dirname($target));
            $this->log('ERROR', 'could not create ' . $target . ', set mxlocdoc.docs_path manually');
            return false;
        }

        if (!$setting) {
            $setting = $this->modx->newObject(self::CLASS_PREFIX . 'modSystemSetting');
            $setting->fromArray(array(
                'key' => self::SETTING,
                'xtype' => 'textfield',
                'namespace' => 'mxlocdoc',
                'area' => 'mxlocdoc:filesystem',
            ), '', true, true);
        }
        $setting->set('value', $this->settingValue($target));

        return $setting->save();
    }

    /**
     * Direct access is closed by the server rules where they work, and by a random name everywhere.
     */
    protected function prepareStorage()
    {
        if (!is_dir($this->storage) && !@mkdir($this->storage, 0755, true)) {
            return false;
        }
        $guards = array(
            '.htaccess' => "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n",
            'web.config' => "<?xml version=\"1.0\"?>\n<configuration><system.webServer><authorization>"
                . "<deny users=\"*\" /></authorization></system.webServer></configuration>\n",
            'index.html' => '',
        );
        foreach ($guards as $name => $content) {
            $file = $this->storage . '/' . $name;
            if (!file_exists($file) && @file_put_contents($file, $content) === false) {
                return false;
            }
        }

        return true;
    }

    protected function newFolder()
    {
        return $this->storage . '/' . bin2hex(random_bytes(16));
    }

    /**
     * @return string[] Latest first.
     */
    protected function managedFolders()
    {
        $folders = array();
        foreach (glob($this->storage . '/*/docs', GLOB_ONLYDIR) ?: array() as $folder) {
            if (preg_match('#^[0-9a-f]{32}$#', basename(dirname($folder)))) {
                $folders[$this->files->normalize($folder)] = filemtime($folder);
            }
        }
        arsort($folders);

        return array_keys($folders);
    }

    /**
     * Read past the xPDO query cache: with "cache_db" on, a list and a single object requested by the same
     * condition share one cache entry, and the object comes back broken.
     */
    protected function systemSetting()
    {
        return $this->modx->getObject(self::CLASS_PREFIX . 'modSystemSetting', array('key' => self::SETTING), false);
    }

    protected function findSettings()
    {
        $settings = array();
        foreach (array('modSystemSetting', 'modContextSetting', 'modUserSetting', 'modUserGroupSetting') as $class) {
            foreach ($this->modx->getCollection(self::CLASS_PREFIX . $class, array('key' => self::SETTING), false) as $setting) {
                $settings[] = $setting;
            }
        }

        return $settings;
    }

    protected function contexts()
    {
        $keys = array();
        foreach ($this->modx->getCollection(self::CLASS_PREFIX . 'modContext') as $context) {
            $keys[] = $context->get('key');
        }

        return $keys;
    }

    protected function expand($value)
    {
        $value = str_replace(
            array('[[+corePath]]', '[[+basePath]]', '[[+assetsPath]]'),
            array(MODX_CORE_PATH, MODX_BASE_PATH, MODX_ASSETS_PATH),
            trim((string)$value)
        );
        if ($value === '') {
            return '';
        }
        $absolute = $value[0] === '/' || preg_match('#^[A-Za-z]:[/\\\\]#', $value);

        return $this->files->normalize($absolute ? $value : MODX_CORE_PATH . $value);
    }

    protected function settingValue($path)
    {
        $core = $this->files->normalize(MODX_CORE_PATH) . '/';

        return strpos($path . '/', $core) === 0 ? '[[+corePath]]' . substr($path, strlen($core)) . '/' : $path . '/';
    }

    protected function isPackagePath($path)
    {
        $assets = $this->files->normalize(MODX_ASSETS_PATH . 'components/mxlocdoc');
        foreach (array($this->component, $assets) as $directory) {
            $real = realpath($directory);
            foreach (array($directory, $real ? $this->files->normalize($real) : $directory) as $root) {
                if (strpos($path . '/', $root . '/') === 0) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function textsOf($source)
    {
        return basename($source) === 'docs' ? $this->packageTexts : array();
    }

    protected function log($level, $message)
    {
        $this->modx->log(constant('xPDO\\xPDO::LOG_LEVEL_' . $level), '[mxLocDoc] ' . $message);
    }
}
