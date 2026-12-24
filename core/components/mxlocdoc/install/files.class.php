<?php
/**
 * File operations of the installer. A source is deleted only when its copy is proved to be equal.
 *
 * @package mxlocdoc
 * @subpackage install
 */
class mxLocDocFiles
{
    /** @var array sha256 of the manual files of the previous releases => true */
    protected $shipped;

    public function __construct(array $shipped)
    {
        $this->shipped = array_flip($shipped);
    }

    public function normalize($path)
    {
        return rtrim(preg_replace('#/+#', '/', str_replace('\\', '/', (string)$path)), '/');
    }

    /**
     * @return string[]
     */
    public function entries($directory)
    {
        $entries = is_dir($directory) ? @scandir($directory) : false;

        return $entries === false ? array() : array_values(array_diff($entries, array('.', '..')));
    }

    /**
     * Copy a tree. Links are recreated, never followed.
     *
     * @param string[] $except Names skipped on the first level.
     * @return bool
     */
    public function copy($source, $target, array $except = array())
    {
        if (!is_dir($source) || (!is_dir($target) && !@mkdir($target, 0755, true)) || @scandir($source) === false) {
            return false;
        }
        foreach (array_diff($this->entries($source), $except) as $name) {
            $from = $source . '/' . $name;
            $to = $target . '/' . $name;
            if (is_link($from)) {
                $done = @symlink($this->linkTarget($from, $source), $to);
            } elseif (is_dir($from)) {
                $done = $this->copy($from, $to);
            } else {
                $done = @copy($from, $to) && $this->isSame($from, $to);
                if ($done) {
                    @touch($to, filemtime($from));
                }
            }
            if (!$done) {
                return false;
            }
        }

        return true;
    }

    public function move($source, $target)
    {
        if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0755, true)) {
            return false;
        }
        if (@rename($source, $target)) {
            return true;
        }
        if (is_dir($source) && !is_link($source)) {
            return $this->copy($source, $target);
        }

        return @copy($source, $target) && $this->isSame($source, $target);
    }

    /**
     * Delete from the source everything that has an equal copy.
     */
    public function removeCopied($source, $target, array $except = array())
    {
        foreach (array_diff($this->entries($source), $except) as $name) {
            $from = $source . '/' . $name;
            $to = $target . '/' . $name;
            if (is_link($from)) {
                if (is_link($to)) {
                    $this->unlink($from);
                }
            } elseif (is_dir($from)) {
                $this->removeCopied($from, $to);
            } elseif ($this->isShipped($from) || (is_file($to) && $this->isSame($from, $to))) {
                @unlink($from);
            }
        }
        if (!$except) {
            @rmdir($source);
        }
    }

    /**
     * Delete untouched manual files of the previous releases and the directories they leave empty.
     */
    public function removeShipped($directory, array $except = array())
    {
        if (is_link($directory)) {
            return;
        }
        foreach (array_diff($this->entries($directory), $except) as $name) {
            $path = $directory . '/' . $name;
            if (is_link($path)) {
                continue;
            }
            if (is_dir($path)) {
                $this->removeShipped($path);
                @rmdir($path);
            } elseif ($this->isShipped($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Replace untouched manual files with the current ones; edited, own and missing files stay as they are.
     */
    public function refresh($manual, $target)
    {
        foreach ($this->entries($manual) as $name) {
            $from = $manual . '/' . $name;
            $to = $target . '/' . $name;
            if (is_dir($from)) {
                $this->refresh($from, $to);
            } elseif (is_file($to) && !is_link($to) && $this->isShipped($to) && !$this->isSame($from, $to)) {
                @copy($from, $to);
            }
        }
    }

    public function hasOwnFiles($directory, array $except = array())
    {
        foreach (array_diff($this->entries($directory), $except) as $name) {
            $path = $directory . '/' . $name;
            if (is_link($path) || (is_dir($path) ? $this->hasOwnFiles($path) : !$this->isShipped($path))) {
                return true;
            }
        }

        return false;
    }

    public function removeTree($directory)
    {
        if (is_link($directory) || !is_dir($directory)) {
            $this->unlink($directory);
            return;
        }
        foreach ($this->entries($directory) as $name) {
            $this->removeTree($directory . '/' . $name);
        }
        @rmdir($directory);
    }

    public function unlink($path)
    {
        // Windows removes a link to a directory with rmdir().
        if (is_link($path) || is_file($path)) {
            @unlink($path) || @rmdir($path);
        }
    }

    protected function isShipped($file)
    {
        return isset($this->shipped[hash_file('sha256', $file)]);
    }

    protected function isSame($first, $second)
    {
        return filesize($first) === filesize($second) && hash_file('sha256', $first) === hash_file('sha256', $second);
    }

    /**
     * A relative link that stays inside its directory keeps its text, any other becomes absolute.
     */
    protected function linkTarget($link, $directory)
    {
        $text = readlink($link);
        $real = realpath($link);
        if ($real === false || strpos($this->normalize($real) . '/', $this->normalize(realpath($directory)) . '/') === 0) {
            return $text;
        }

        return $real;
    }
}
