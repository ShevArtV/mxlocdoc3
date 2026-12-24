<?php
namespace MxLocDoc\Services;

use MODX\Revolution\modX;

/**
 * Bounded walk over the documentation folder.
 *
 * Linked directories are skipped: whatever they may legally point to is inside
 * the same folder and is found there, and a link to a parent would never end.
 *
 * @package mxlocdoc
 */
class DocumentWalker
{
    /** @var modX */
    protected $modx;

    protected $maxDepth;

    protected $maxFiles;

    public function __construct(modX &$modx, $maxDepth, $maxFiles)
    {
        $this->modx =& $modx;
        $this->maxDepth = (int)$maxDepth;
        $this->maxFiles = (int)$maxFiles;
    }

    /**
     * @param string $root Directory with a trailing separator.
     * @param bool $firstOnly Stop at the first document.
     * @return array paths (relative) and warnings
     */
    public function walk($root, $firstOnly = false)
    {
        $paths = array();
        $warnings = array();
        $queue = array(array('', 1));
        $seen = 0;

        while ($queue) {
            list($directory, $depth) = array_shift($queue);
            $entries = @scandir($root . $directory);
            foreach ($entries === false ? array() : $entries as $entry) {
                if ($entry[0] === '.') {
                    continue;
                }
                if (++$seen > $this->maxFiles) {
                    $warnings['max_files'] = $this->warning('max_files', $directory, $this->maxFiles);
                    break 2;
                }

                $path = $directory . $entry;
                if (!Text::isValid($entry)) {
                    $warnings[] = $this->warning('file_name_encoding', Text::clean($path));
                    continue;
                }

                if (is_dir($root . $path)) {
                    if (is_link($root . $path)) {
                        continue;
                    }
                    if ($depth >= $this->maxDepth) {
                        $warnings['max_depth'] = $this->warning('max_depth', $path, $this->maxDepth);
                        continue;
                    }
                    $queue[] = array($path . '/', $depth + 1);
                } elseif (preg_match('/\.(md|markdown)$/i', $entry) && is_file($root . $path)) {
                    $paths[] = $path;
                    if ($firstOnly) {
                        break 2;
                    }
                }
            }
        }

        sort($paths, SORT_NATURAL | SORT_FLAG_CASE);

        return array('paths' => $paths, 'warnings' => array_values($warnings));
    }

    public function hasDocuments($root)
    {
        $found = $this->walk($root, true);

        return !empty($found['paths']);
    }

    protected function warning($code, $path, $limit = 0)
    {
        return array(
            'type' => 'folder',
            'path' => $path,
            'code' => $code,
            'message' => $this->modx->lexicon('mxlocdoc_warning_' . $code, array('limit' => $limit)),
        );
    }
}
