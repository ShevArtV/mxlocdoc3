<?php
namespace MxLocDoc\Services;

use MODX\Revolution\modX;
use MxLocDoc\MxLocDoc;

/**
 * Markdown document repository.
 *
 * @package mxlocdoc
 */
class DocumentRepository
{
    /** @var modX */
    protected $modx;

    /** @var MxLocDoc */
    protected $mxlocdoc;

    /** @var PathResolver */
    protected $pathResolver;

    /** Front matter is looked for in the beginning of the file only. */
    const HEAD_SIZE = 16384;

    protected $allowedExtensions = array('md', 'markdown');

    public function __construct(modX &$modx, MxLocDoc $mxlocdoc, PathResolver $pathResolver)
    {
        $this->modx =& $modx;
        $this->mxlocdoc = $mxlocdoc;
        $this->pathResolver = $pathResolver;
    }

    /**
     * Full document. A document hidden by front matter is closed for direct links too,
     * unless mxlocdoc.hidden_access allows them.
     */
    public function get($path)
    {
        $document = $this->read($path);
        if (!$document['success']) {
            return $document;
        }

        $meta = $this->describe($document);
        if ($meta['hidden'] && empty($this->mxlocdoc->config['hidden_access'])) {
            return $this->failure('document_hidden', $this->modx->lexicon('mxlocdoc_error_document_hidden'));
        }

        $document['title'] = $meta['title'];
        $document['warnings'] = array();
        if (!Text::isValid($document['content'])) {
            $document['content'] = Text::clean($document['content']);
            $document['warnings'][] = array(
                'type' => 'document',
                'path' => $document['path'],
                'code' => 'encoding_invalid',
                'message' => $this->modx->lexicon('mxlocdoc_warning_encoding_invalid'),
            );
        }

        return $document;
    }

    public function getMetadata($path)
    {
        $document = $this->read($path, self::HEAD_SIZE);
        if (!$document['success']) {
            return $document;
        }

        $meta = $this->describe($document);
        unset($document['content']);

        return array_merge($document, $meta);
    }

    /**
     * @return array items (metadata of every readable document) and warnings
     */
    public function listAll()
    {
        $root = $this->pathResolver->resolveDirectory('');
        if (!$root['success']) {
            return $root;
        }

        $found = $this->mxlocdoc->getDocumentWalker()->walk($root['path']);

        $items = array();
        foreach ($found['paths'] as $path) {
            $metadata = $this->getMetadata($path);
            if (!empty($metadata['success'])) {
                $items[] = $metadata;
            }
        }

        return array(
            'success' => true,
            'items' => $items,
            'warnings' => $found['warnings'],
        );
    }

    protected function read($path, $length = 0)
    {
        $resolved = $this->pathResolver->resolveFile($path);
        if (!$resolved['success']) {
            return $resolved;
        }

        $extension = $this->pathResolver->normalizeExtension($resolved['path']);
        if (!in_array($extension, $this->allowedExtensions, true)) {
            return $this->failure('extension_not_allowed', $this->modx->lexicon('mxlocdoc_error_document_extension'));
        }

        $sizeCheck = $this->pathResolver->checkFileSize($resolved['path']);
        if (!$sizeCheck['success']) {
            return $sizeCheck;
        }

        $content = $length > 0
            ? @file_get_contents($resolved['path'], false, null, 0, $length)
            : @file_get_contents($resolved['path']);
        if ($content === false) {
            return $this->failure('file_not_readable', $this->modx->lexicon('mxlocdoc_error_file_not_readable'));
        }

        return array(
            'success' => true,
            'path' => $resolved['relative_path'],
            'name' => basename($resolved['path']),
            'extension' => $extension,
            'size' => filesize($resolved['path']),
            'content' => $content,
        );
    }

    protected function describe(array $document)
    {
        $frontMatter = $this->parseFrontMatter($document['content']);

        return array(
            'title' => isset($frontMatter['title'])
                ? Text::clean($frontMatter['title'])
                : $this->titleFromPath($document['path']),
            'order' => isset($frontMatter['order']) ? (int)$frontMatter['order'] : 0,
            'hidden' => !empty($frontMatter['hidden']),
        );
    }

    protected function parseFrontMatter($content)
    {
        $content = ltrim((string)$content);
        if (strpos($content, "---\n") !== 0 && strpos($content, "---\r\n") !== 0) {
            return array();
        }

        /*
         * (*BSR_ANYCRLF) — переводом строки считаем только CR, LF и CRLF.
         * Без него PCRE в 8-битном режиме принимает за перевод строки и байт 0x85
         * (NEL), а это второй байт кириллической «х» в UTF-8 (D1 85): заголовок
         * «Механики сайта» разрывался прямо внутри буквы, title приходил битым,
         * json_encode на невалидном UTF-8 возвращал false — и ответ уходил пустым.
         */
        if (!preg_match('/(*BSR_ANYCRLF)^---\\R(.*?)\\R---\\R/s', $content, $matches)) {
            return array();
        }

        $data = array();
        foreach (preg_split('/(*BSR_ANYCRLF)\\R/', trim($matches[1])) as $line) {
            if (strpos($line, ':') === false) {
                continue;
            }

            list($key, $value) = explode(':', $line, 2);
            $key = strtolower(trim($key));
            $value = trim($value, " \t\n\r\0\x0B\"'");

            if ($key === 'title') {
                $data['title'] = $value;
            } elseif ($key === 'order') {
                $data['order'] = is_numeric($value) ? (int)$value : 0;
            } elseif ($key === 'hidden') {
                $data['hidden'] = in_array(strtolower($value), array('1', 'true', 'yes', 'on'), true);
            }
        }

        return $data;
    }

    protected function titleFromPath($path)
    {
        $name = basename($path);
        $base = preg_replace('/\\.(md|markdown)$/i', '', $name);
        if (strtolower($base) === 'readme') {
            $directory = trim(dirname($path), '.');
            $base = $directory === '' ? 'README' : basename($directory);
        }

        $base = str_replace(array('-', '_'), ' ', $base);
        return ucwords($base);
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
