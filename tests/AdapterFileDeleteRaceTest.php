<?php

use voku\cache\AdapterFileSimple;

/**
 * Regression: deleteFile() must not warn when another process removed the file
 * between the existence check and unlink() (e.g. two requests expiring the same entry).
 *
 * @internal
 */
final class AdapterFileDeleteRaceTest extends \PHPUnit\Framework\TestCase
{
    const SCHEME = 'simplecacherace';

    protected function setUp(): void
    {
        \stream_wrapper_register(self::SCHEME, RaceDeleteStreamWrapper::class);
        RaceDeleteStreamWrapper::$exists = true;
        RaceDeleteStreamWrapper::$deletedByOtherProcess = true;
    }

    protected function tearDown(): void
    {
        \stream_wrapper_unregister(self::SCHEME);
    }

    public function testDeleteFileIgnoresFileRemovedByConcurrentProcess()
    {
        // stat says "file exists", but unlink() finds it gone: the exact production race
        $deleted = $this->createAdapter()->deleteFilePublic(self::SCHEME . '://entry.php');

        static::assertFalse($deleted);
    }

    public function testDeleteFileStillReportsRealFailures()
    {
        // stat says "file exists" before and after a failing unlink(): e.g. missing permissions
        RaceDeleteStreamWrapper::$deletedByOtherProcess = false;

        $warnings = [];
        \set_error_handler(static function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;

            return true;
        });
        try {
            $deleted = $this->createAdapter()->deleteFilePublic(self::SCHEME . '://entry.php');
        } finally {
            \restore_error_handler();
        }

        static::assertFalse($deleted);
        static::assertCount(1, $warnings);
        static::assertStringContainsString('Permission denied', $warnings[0]);
    }

    public function testDeleteFileRemovesExistingFile()
    {
        $file = \tempnam(\sys_get_temp_dir(), 'scr');

        static::assertTrue($this->createAdapter()->deleteFilePublic($file));
        static::assertFileDoesNotExist($file);
    }

    private function createAdapter(): DeleteFileExposingAdapter
    {
        return new DeleteFileExposingAdapter(\sys_get_temp_dir() . '/simple_php_cache_race_test');
    }
}

final class DeleteFileExposingAdapter extends AdapterFileSimple
{
    public function deleteFilePublic(string $file): bool
    {
        return $this->deleteFile($file);
    }
}

final class RaceDeleteStreamWrapper
{
    /**
     * @var bool
     */
    public static $exists = true;

    /**
     * @var bool
     */
    public static $deletedByOtherProcess = true;

    /**
     * @var resource|null
     */
    public $context;

    public function url_stat(string $path, int $flags)
    {
        if (!self::$exists) {
            return false;
        }

        return ['mode' => 0100644, 'size' => 1];
    }

    public function unlink(string $path): bool
    {
        if (self::$deletedByOtherProcess) {
            self::$exists = false;
            \trigger_error('unlink(' . $path . '): No such file or directory', \E_USER_WARNING);

            return false;
        }

        \trigger_error('unlink(' . $path . '): Permission denied', \E_USER_WARNING);

        return false;
    }
}
