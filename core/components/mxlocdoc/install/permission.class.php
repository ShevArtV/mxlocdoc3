<?php
/**
 * Adds the package permission to the manager access policies.
 *
 * @package mxlocdoc
 * @subpackage install
 */
class mxLocDocPermission
{
    const CLASS_PREFIX = 'MODX\\Revolution\\';
    const NAME = 'mxlocdoc_view';

    /** @var \MODX\Revolution\modX */
    protected $modx;

    public function __construct($modx)
    {
        $this->modx = $modx;
    }

    /**
     * Administrators keep the section: these are the policies that already manage packages and settings.
     * A template that knows the permission is left alone, so the choice made on the site survives updates.
     */
    public function grant()
    {
        $templates = array();
        foreach ($this->modx->getCollection(self::CLASS_PREFIX . 'modAccessPolicy') as $policy) {
            $data = $policy->get('data');
            if (!is_array($data) || empty($data['packages']) || empty($data['settings'])) {
                continue;
            }

            $template = (int)$policy->get('template');
            if (!isset($templates[$template])) {
                $templates[$template] = $this->addToTemplate($template);
            }
            if ($templates[$template]) {
                $data[self::NAME] = true;
                $policy->set('data', $data);
                $policy->save();
            }
        }
        $this->modx->cacheManager->flushPermissions();

        return true;
    }

    public function revoke()
    {
        $this->modx->removeCollection(self::CLASS_PREFIX . 'modAccessPermission', array('name' => self::NAME));
        foreach ($this->modx->getCollection(self::CLASS_PREFIX . 'modAccessPolicy') as $policy) {
            $data = $policy->get('data');
            if (is_array($data) && array_key_exists(self::NAME, $data)) {
                unset($data[self::NAME]);
                $policy->set('data', $data);
                $policy->save();
            }
        }
        $this->modx->cacheManager->flushPermissions();

        return true;
    }

    protected function addToTemplate($template)
    {
        $key = array('template' => $template, 'name' => self::NAME);
        if ($this->modx->getCount(self::CLASS_PREFIX . 'modAccessPermission', $key)) {
            return false;
        }
        $permission = $this->modx->newObject(self::CLASS_PREFIX . 'modAccessPermission');
        $permission->fromArray(array_merge($key, array(
            'description' => 'mxLocDoc: просмотр документации проекта',
            'value' => true,
        )));

        return $permission->save();
    }
}
