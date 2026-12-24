<?php
namespace MxLocDoc\Processors;

use MxLocDoc\Processor;

if (!defined('MODX_CORE_PATH')) {
    exit;
}

/**
 * Stream a protected documentation asset.
 *
 * @package mxlocdoc
 * @subpackage processors
 */
class AssetGet extends Processor
{
    public function process()
    {
        $result = $this->mxlocdoc->getAssetRepository()->get($this->getProperty('path', ''));
        if (empty($result['success'])) {
            return $this->respond($result);
        }

        @session_write_close();
        header('Content-Type: ' . $result['mime']);
        header('Content-Length: ' . $result['size']);
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($result['name']));
        header('X-Content-Type-Options: nosniff');
        if (isset($result['content'])) {
            // SVG is a document: even the cleaned one is opened without scripts and page origin.
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; sandbox");
            echo $result['content'];
        } else {
            readfile($result['path']);
        }
        exit;
    }
}

return \MxLocDoc\Processors\AssetGet::class;
