<?php
namespace MxLocDoc;

use MODX\Revolution\modX;

/**
 * The only place that decides who may read the documentation.
 *
 * @package mxlocdoc
 */
class Access
{
    const PERMISSION = 'mxlocdoc_view';

    /**
     * Manager context, manager session and the package permission are all required.
     *
     * @param modX $modx
     * @return bool
     */
    public static function check(modX $modx)
    {
        return $modx->context
            && $modx->context->get('key') === 'mgr'
            && $modx->user
            && $modx->user->isAuthenticated('mgr')
            && (bool)$modx->hasPermission(self::PERMISSION);
    }
}
