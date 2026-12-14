<?php

declare(strict_types=1);

namespace voku\cache;

/**
 * AdapterFileSimple: File-adapter (simple)
 */
abstract class AdapterFileAbstract implements iAdapter
{
    const CACHE_FILE_PREFIX = '__';

    const CACHE_FILE_SUBFIX = '.php.cache';

    /**
     * @var bool
     */
    public $installed = false;

    /**
     * @var string
     */
    protected $cacheDir;

    /**
     * @var iSerializer
     */
    protected $serializer;

    /**
     * @var string
     */
    protected $fileMode = '0755';

    /**
     * @param callable|string|null $cacheDir
     */
    public function __construct($cacheDir = null)
    {
        $this->serializer = new SerializerIgbinary();

        if (!$cacheDir) {
            $cacheDir = \realpath(\sys_get_temp_dir()) . '/simple_php_cache';
        }

        if (\is_callable($cacheDir)) {
            $this->cacheDir = (string) \call_user_func($cacheDir);
        } else {
            $this->cacheDir = (string) $cacheDir;
        }

        if ($this->createCacheDirectory($this->cacheDir) === true) {
            $this->installed = true;
        }
    }

    /**
     * Recursively creates & chmod directories.
     *
     * @param string $path
     *
     * @return bool
     */
    protected function createCacheDirectory($path): bool
    {
        if (
            !$path
            ||
            $path === '/'
            ||
            $path === '.'
            ||
            $path === '\\'
        ) {
            return false;
        }

        // if the directory already exists, just return true
        if (\is_dir($path) && \is_writable($path)) {
            return true;
        }

        // if more than one level, try parent first
        if (\dirname($path) !== '.') {
            $return = $this->createCacheDirectory(\dirname($path));
            // if creating parent fails, we can abort immediately
            if (!$return) {
                return false;
            }
        }

        $mode_dec = \intval($this->fileMode, 8);
        $old_umask = \umask(0);

        /** @noinspection PhpUsageOfSilenceOperatorInspection */
        if (!@\mkdir($path, $mode_dec) && !\is_dir($path)) {
            $return = false;
        } else {
            $return = true;
        }

        if (\is_dir($path) && !\is_writable($path)) {
            $return = \chmod($path, $mode_dec);
        }

        \umask($old_umask);

        return $return;
    }

    /**
     * @param string $cacheFileWithPath
     *
     * @return bool
     */
    protected function deleteFile($cacheFileWithPath): bool
    {
        // No is_file() pre-check: another process can delete the same file between the check and
        // unlink() (e.g. two requests expiring the same entry), which used to raise a warning.
        $unlinkWarning = null;
        \set_error_handler(static function (int $errno, string $errstr) use (&$unlinkWarning): bool {
            $unlinkWarning = $errstr;

            return true;
        });
        try {
            $deleted = \unlink($cacheFileWithPath);
        } finally {
            \restore_error_handler();
        }

        if ($deleted) {
            return true;
        }

        // Already gone (or never existed): same result as before, but without a warning.
        \clearstatcache(true, $cacheFileWithPath);
        if (!\is_file($cacheFileWithPath)) {
            return false;
        }

        // The file is still there, so this is a real failure (e.g. permissions): keep reporting it.
        if ($unlinkWarning !== null) {
            \trigger_error($unlinkWarning, \E_USER_WARNING);
        }

        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function exists(string $key): bool
    {
        $value = $this->get($key);

        return $value !== null;
    }

    /**
     * {@inheritdoc}
     */
    abstract public function get(string $key);

    /**
     * {@inheritdoc}
     */
    public function installed(): bool
    {
        return $this->installed;
    }

    /**
     * {@inheritdoc}
     */
    public function remove(string $key): bool
    {
        $cacheFile = $this->getFileName($key);

        return $this->deleteFile($cacheFile);
    }

    /**
     * {@inheritdoc}
     */
    public function removeAll(): bool
    {
        if (!$this->cacheDir) {
            return false;
        }

        $return = [];
        foreach (new \DirectoryIterator($this->cacheDir) as $fileInfo) {
            if (!$fileInfo->isDot()) {
                $return[] = \unlink($fileInfo->getPathname());
            }
        }

        return \in_array(false, $return, true) === false;
    }

    /**
     * {@inheritdoc}
     *
     * <p>Scans the cache directory and returns the store keys of all currently cached files
     * by stripping CACHE_FILE_PREFIX and CACHE_FILE_SUBFIX from each filename.
     * When used through the {@link Cache} class the keys will be MD5 hashes because
     * {@link Cache::calculateStoreKey()} hashes the raw key for file-based adapters.</p>
     */
    public function getAllKeys(): array
    {
        if (!$this->cacheDir || !\is_dir($this->cacheDir)) {
            return [];
        }

        $prefix = self::CACHE_FILE_PREFIX;
        $suffix = self::CACHE_FILE_SUBFIX;
        $prefixLen = \strlen($prefix);
        $suffixLen = \strlen($suffix);
        $keys = [];

        foreach (new \DirectoryIterator($this->cacheDir) as $fileInfo) {
            if ($fileInfo->isDot() || !$fileInfo->isFile()) {
                continue;
            }

            $filename = $fileInfo->getFilename();

            if (
                \str_starts_with($filename, $prefix)
                &&
                \str_ends_with($filename, $suffix)
            ) {
                $key = \substr($filename, $prefixLen, -$suffixLen);
                if ($key !== '') {
                    $keys[] = $key;
                }
            }
        }

        return $keys;
    }

    /**
     * {@inheritdoc}
     */
    public function set(string $key, $value): bool
    {
        return $this->setExpired($key, $value);
    }

    /**
     * {@inheritdoc}
     */
    abstract public function setExpired(string $key, $value, int $ttl = 0): bool;

    /**
     * @param string $key
     *
     * @return string
     */
    protected function getFileName(string $key): string
    {
        return $this->cacheDir . \DIRECTORY_SEPARATOR . self::CACHE_FILE_PREFIX . $key . self::CACHE_FILE_SUBFIX;
    }

    /**
     * Set the file-mode for new cache-files.
     *
     * e.g. '0777', or '0755' ...
     *
     * @param string $fileMode
     *
     * @return void
     */
    public function setFileMode($fileMode)
    {
        $this->fileMode = $fileMode;
    }

    /**
     * @param int $ttl
     *
     * @return bool
     */
    protected function ttlHasExpired(int $ttl): bool
    {
        if ($ttl === 0) {
            return false;
        }

        return \time() > $ttl;
    }

    /**
     * @param mixed $data
     *
     * @return bool
     */
    protected function validateDataFromCache($data): bool
    {
        if (!\is_array($data)) {
            return false;
        }

        foreach (['value', 'ttl'] as $missing) {
            if (!\array_key_exists($missing, $data)) {
                return false;
            }
        }

        return true;
    }

    /**
     * copy&past from https://github.com/webimpress/safe-writer (thx @michalbundyra)
     *
     * @param string   $file
     * @param string   $content
     * @param int|null $chmod
     *
     * @return bool
     */
    protected function writeFile($file, $content, $chmod = null): bool
    {
        if (!$file) {
            return false;
        }

        if ($chmod === null) {
            $chmod = \intval($this->fileMode, 8);
        }

        $dir = \dirname($file);

        $tmp = \tempnam($dir, 'wsw');
        if ($tmp === false) {
            throw Exception\RuntimeException::unableToCreateTemporaryFile($dir);
        }

        if (\file_put_contents($tmp, $content) === false) {
            \unlink($tmp);

            throw Exception\WriteContentException::unableToWriteContent($tmp);
        }

        if (\chmod($tmp, $chmod & ~\umask()) === false) {
            \unlink($tmp);

            throw Exception\ChmodException::unableToChangeChmod($tmp);
        }

        // On windows try again if rename was not successful but target file is writable.
        /** @noinspection PhpUsageOfSilenceOperatorInspection */
        while (@\rename($tmp, $file) === false) {
            if (\is_writable($file) && \stripos(\PHP_OS, 'WIN') === 0) {
                continue;
            }
            \unlink($tmp);

            throw Exception\RenameException::unableToMoveFile($tmp, $file);
        }

        return true;
    }
}
