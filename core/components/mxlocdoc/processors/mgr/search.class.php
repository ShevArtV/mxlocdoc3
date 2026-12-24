<?php
namespace MxLocDoc\Processors;

use MxLocDoc\Processor;

if (!defined('MODX_CORE_PATH')) {
    exit;
}

/**
 * Search Markdown documentation.
 *
 * @package mxlocdoc
 * @subpackage processors
 */
class Search extends Processor
{
    public function process()
    {
        return $this->respond($this->mxlocdoc->getSearchIndex()->search(
            $this->getProperty('query', ''),
            $this->getProperty('limit', 20)
        ));
    }
}

return \MxLocDoc\Processors\Search::class;
