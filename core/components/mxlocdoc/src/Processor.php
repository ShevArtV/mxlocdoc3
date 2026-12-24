<?php
namespace MxLocDoc;

use MODX\Revolution\Processors\Processor as ModxProcessor;

if (!defined('MODX_CORE_PATH')) {
    exit;
}

/**
 * Common part of every mxLocDoc processor: access check and service loading.
 *
 * @package mxlocdoc
 */
abstract class Processor extends ModxProcessor
{
    /** @var MxLocDoc */
    protected $mxlocdoc;

    public $languageTopics = array('mxlocdoc:default');

    public function checkPermissions()
    {
        return Access::check($this->modx);
    }

    public function initialize()
    {
        if (!$this->modx->services->has('mxlocdoc')) {
            return $this->modx->lexicon('mxlocdoc_error_service_unavailable');
        }
        $this->mxlocdoc = $this->modx->services->get('mxlocdoc');
        $this->mxlocdoc->setLanguage($this->getProperty('language', ''));

        return parent::initialize();
    }

    /**
     * Turn a service result into a processor response.
     *
     * @param array $result
     * @return array|string
     */
    protected function respond(array $result)
    {
        return empty($result['success'])
            ? $this->failure($result['message'], array('code' => $result['code']))
            : $this->success('', $result);
    }
}
