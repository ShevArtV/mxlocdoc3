<?php
namespace MxLocDoc\Services;

use MODX\Revolution\modX;
use MxLocDoc\MxLocDoc;

/**
 * Protected asset repository.
 *
 * @package mxlocdoc
 */
class AssetRepository
{
    /** @var modX */
    protected $modx;

    /** @var MxLocDoc */
    protected $mxlocdoc;

    /** @var PathResolver */
    protected $pathResolver;

    /** The setting may only narrow this list: nothing else is ever served. */
    protected $mimeTypes = array(
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        'pdf' => 'application/pdf',
    );

    public function __construct(modX &$modx, MxLocDoc $mxlocdoc, PathResolver $pathResolver)
    {
        $this->modx =& $modx;
        $this->mxlocdoc = $mxlocdoc;
        $this->pathResolver = $pathResolver;
    }

    public function get($path)
    {
        $resolved = $this->pathResolver->resolveFile($path);
        if (!$resolved['success']) {
            return $resolved;
        }

        $extension = $this->pathResolver->normalizeExtension($resolved['path']);
        if (!$this->isAllowedExtension($extension)) {
            return $this->failure('extension_not_allowed', $this->modx->lexicon('mxlocdoc_error_asset_extension'));
        }

        $sizeCheck = $this->pathResolver->checkFileSize($resolved['path']);
        if (!$sizeCheck['success']) {
            return $sizeCheck;
        }

        $asset = array(
            'success' => true,
            'path' => $resolved['path'],
            'relative_path' => $resolved['relative_path'],
            'name' => basename($resolved['path']),
            'extension' => $extension,
            'mime' => $this->mimeTypes[$extension],
            'size' => filesize($resolved['path']),
        );
        if ($extension !== 'svg') {
            return $asset;
        }

        $content = $this->mxlocdoc->getSvgSanitizer()->clean(@file_get_contents($resolved['path']));
        if ($content === false) {
            return $this->failure('svg_invalid', $this->modx->lexicon('mxlocdoc_error_svg_invalid'));
        }
        $asset['content'] = $content;
        $asset['size'] = strlen($content);

        return $asset;
    }

    protected function isAllowedExtension($extension)
    {
        return isset($this->mimeTypes[$extension])
            && in_array($extension, $this->mxlocdoc->config['allowed_asset_extensions'], true);
    }

    protected function failure($code, $message)
    {
        return array(
            'success' => false,
            'code' => $code,
            'message' => $message,
        );
    }
}
