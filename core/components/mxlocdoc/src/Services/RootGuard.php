<?php
namespace MxLocDoc\Services;

use MODX\Revolution\modX;

/**
 * Decides whether a directory may serve as the documentation root.
 *
 * @package mxlocdoc
 */
class RootGuard
{
    /** @var modX */
    protected $modx;

    /** MODX core directories that never hold project documentation. */
    protected $coreDirectories = array(
        'cache', 'config', 'error', 'export', 'import', 'include',
        'lexicon', 'model', 'packages', 'src', 'vendor', 'xpdo',
    );

    protected $systemDirectories = array(
        '/bin', '/boot', '/dev', '/etc', '/lib', '/lib64', '/proc', '/root', '/run', '/sbin', '/sys',
        '/var/backups', '/var/cache', '/var/lib', '/var/log', '/var/run', '/var/spool',
    );

    public function __construct(modX &$modx)
    {
        $this->modx =& $modx;
    }

    /**
     * @param string $path Real path of an existing directory.
     * @return bool
     */
    public function isAllowed($path)
    {
        $path = $this->normalize($path);
        $core = $this->option('core_path');
        $base = $this->option('base_path');
        $assets = $this->option('assets_path');

        // The site itself, the core and everything above them.
        foreach (array($base, $core) as $directory) {
            if ($directory !== '' && $this->isInside($directory, $path)) {
                return false;
            }
        }

        // Directories shared by all packages: a package folder inside them is fine.
        foreach (array($core, $assets) as $directory) {
            if ($directory !== '' && $path === $directory . 'components/') {
                return false;
            }
        }

        $closed = array(
            $this->option('manager_path'),
            $this->option('connectors_path'),
            $this->option('processors_path'),
            $this->option('cache_path'),
        );
        foreach ($this->coreDirectories as $name) {
            $closed[] = $core === '' ? '' : $core . $name . '/';
        }
        foreach ($closed as $directory) {
            if ($directory !== '' && $this->isInside($path, $directory)) {
                return false;
            }
        }

        foreach ($this->systemDirectories as $name) {
            $directory = $name . '/';
            // Some hosts keep the site itself under such a directory.
            if ($this->isInside($path, $directory)
                && !$this->isInside($base, $directory)
                && !$this->isInside($core, $directory)
            ) {
                return false;
            }
        }

        return !preg_match('#/\.[^/]#', $this->belowSite($path, array($core, $base)));
    }

    /**
     * Hidden directories (.git, .ssh) are closed; the ones the whole site lives in do not count.
     */
    protected function belowSite($path, array $directories)
    {
        foreach ($directories as $directory) {
            if ($directory !== '' && $this->isInside($path, $directory)) {
                return '/' . substr($path, strlen($directory));
            }
        }

        return $path;
    }

    protected function option($key)
    {
        $path = (string)$this->modx->getOption($key, null, '');
        $real = $path === '' ? false : realpath($path);

        return $real === false ? '' : $this->normalize($real);
    }

    protected function normalize($path)
    {
        return rtrim(str_replace('\\', '/', (string)$path), '/') . '/';
    }

    protected function isInside($path, $directory)
    {
        return strpos($path, $directory) === 0;
    }
}
