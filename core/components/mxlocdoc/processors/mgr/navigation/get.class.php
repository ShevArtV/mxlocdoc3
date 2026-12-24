<?php
namespace MxLocDoc\Processors;

use MxLocDoc\Processor;

if (!defined('MODX_CORE_PATH')) {
    exit;
}

/**
 * Get documentation navigation.
 *
 * @package mxlocdoc
 * @subpackage processors
 */
class NavigationGet extends Processor
{
    public function process()
    {
        $result = $this->mxlocdoc->getNavigationBuilder()->build();
        if (empty($result['success'])) {
            return $this->respond($result);
        }

        $languageContext = $this->mxlocdoc->getPathResolver()->getLanguageContext();
        if (!empty($languageContext['success'])) {
            $result['language'] = $languageContext['language'];
            $result['languages'] = $languageContext['languages'];
            $result['is_multilingual'] = $languageContext['is_multilingual'];
        }

        return $this->respond($result);
    }
}

return \MxLocDoc\Processors\NavigationGet::class;
