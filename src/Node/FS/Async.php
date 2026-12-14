<?php
declare(strict_types=1);

namespace Node\FS\Async;

function readFileImpl(string $file, object $options, callable $callback): void
{
    if (\function_exists('\Amp\File\read') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($file, $callback): void {
            try {
                $result = \Amp\File\read($file);
                $callback(null, $result);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }

    $result = @\file_get_contents($file);
    if ($result === false) {
        $callback(new \Exception("Failed to read file: {$file}"), null);
    } else {
        $callback(null, $result);
    }
}

function writeFileImpl(string $file, mixed $buffer, object $options, callable $callback): void
{
    $bytes = (string) $buffer;
    if (\function_exists('\Amp\File\write') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($file, $bytes, $callback): void {
            try {
                \Amp\File\write($file, $bytes);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }

    $result = \file_put_contents($file, $bytes);
    if ($result === false) {
        $lastError = \error_get_last();
        $message =
            "Failed to write file: {$file}. Error: " .
            ($lastError !== null ? $lastError['message'] : 'Unknown');
        \file_put_contents('php://stderr', $message . "\n");
        $callback(new \Exception($message), null);
    } else {
        $callback(null, null);
    }
}

function mkdirImpl(string $file, object $options, callable $callback): void
{
    if (
        \function_exists('\Amp\File\createDirectoryRecursively') &&
        \class_exists(\Revolt\EventLoop::class)
    ) {
        \Revolt\EventLoop::queue(static function () use ($file, $callback): void {
            try {
                \Amp\File\createDirectoryRecursively($file, 0777);
                $callback(null, null);
            } catch (\Throwable $error) {
                if (!\is_dir($file)) {
                    $callback($error, null);
                } else {
                    $callback(null, null);
                }
            }
        });
        return;
    }

    $result = @\mkdir($file, 0777, true);
    if (!$result && !\is_dir($file)) {
        $callback(new \Exception("Failed to create directory: {$file}"), null);
    } else {
        $callback(null, null);
    }
}

function readdirImpl(string $file, callable $callback): void
{
    if (\function_exists('\Amp\File\listFiles') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($file, $callback): void {
            try {
                $result = \Amp\File\listFiles($file);
                $callback(null, \array_values($result));
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }

    $result = @\scandir($file);
    if ($result === false) {
        $callback(new \Exception("Failed to read directory: {$file}"), null);
    } else {
        $filtered = \array_values(
            \array_filter($result, static fn(string $item): bool => $item !== '.' && $item !== '..'),
        );
        $callback(null, $filtered);
    }
}

function renameImpl(string $oldPath, string $newPath, callable $callback): void
{
    if (\function_exists('\Amp\File\move') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($oldPath, $newPath, $callback): void {
            try {
                \Amp\File\move($oldPath, $newPath);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }

    if (!@\rename($oldPath, $newPath)) {
        $callback(new \Exception("Failed to rename {$oldPath} to {$newPath}"), null);
    } else {
        $callback(null, null);
    }
}

function unlinkImpl(string $file, callable $callback): void
{
    if (\function_exists('\Amp\File\deleteFile') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($file, $callback): void {
            try {
                \Amp\File\deleteFile($file);
                $callback(null, null);
            } catch (\Throwable $error) {
                if (\file_exists($file)) {
                    $callback($error, null);
                } else {
                    $callback(null, null);
                }
            }
        });
        return;
    }

    $result = @\unlink($file);
    if ($result === false && \file_exists($file)) {
        $callback(new \Exception("Failed to unlink: {$file}"), null);
    } else {
        $callback(null, null);
    }
}

function accessImpl(string $path, mixed $mode, callable $callback): void
{
    if (\class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $callback): void {
            \file_exists($path) ? $callback(null) : $callback(new \Exception('ENOENT'));
        });
        return;
    }
    \file_exists($path) ? $callback(null) : $callback(new \Exception('ENOENT'));
}

function copyFileImpl(string $source, string $destination, mixed $flags, callable $callback): void
{
    if (\class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($source, $destination, $callback): void {
            @\copy($source, $destination)
                ? $callback(null, null)
                : $callback(new \Exception('Copy failed'), null);
        });
        return;
    }
    @\copy($source, $destination)
        ? $callback(null, null)
        : $callback(new \Exception('Copy failed'), null);
}

function mkdtempImpl(string $prefix, string $encoding, callable $callback): void
{
    $callback(new \Exception('mkdtempImpl not implemented'), null);
}

function truncateImpl(string $path, int $length, callable $callback): void
{
    $callback(new \Exception('truncateImpl not implemented'), null);
}

function chownImpl(string $path, int $uid, int $gid, callable $callback): void
{
    if (\function_exists('\Amp\File\changeOwner') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $uid, $gid, $callback): void {
            try {
                \Amp\File\changeOwner($path, $uid, $gid);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    @\chown($path, $uid) && @\chgrp($path, $gid)
        ? $callback(null, null)
        : $callback(new \Exception('chown failed'), null);
}

function chmodImpl(string $path, string $mode, callable $callback): void
{
    $modeInt = (int) \octdec($mode);
    if (\function_exists('\Amp\File\changePermissions') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $modeInt, $callback): void {
            try {
                \Amp\File\changePermissions($path, $modeInt);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    @\chmod($path, $modeInt)
        ? $callback(null, null)
        : $callback(new \Exception('chmod failed'), null);
}

function statImpl(string $path, callable $callback): void
{
    if (\function_exists('\Amp\File\getStatus') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $callback): void {
            try {
                $stats = \Amp\File\getStatus($path);
                if ($stats) {
                    $callback(null, $stats);
                } else {
                    $callback(new \Exception('ENOENT'), null);
                }
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    $stats = @\stat($path);
    $stats !== false ? $callback(null, $stats) : $callback(new \Exception('ENOENT'), null);
}

function lstatImpl(string $path, callable $callback): void
{
    if (\function_exists('\Amp\File\getLinkStatus') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $callback): void {
            try {
                $stats = \Amp\File\getLinkStatus($path);
                if ($stats) {
                    $callback(null, $stats);
                } else {
                    $callback(new \Exception('ENOENT'), null);
                }
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    $stats = @\lstat($path);
    $stats !== false ? $callback(null, $stats) : $callback(new \Exception('ENOENT'), null);
}

function linkImpl(string $existing, string $newPath, callable $callback): void
{
    if (\function_exists('\Amp\File\createHardlink') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($existing, $newPath, $callback): void {
            try {
                \Amp\File\createHardlink($existing, $newPath);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    @\link($existing, $newPath)
        ? $callback(null, null)
        : $callback(new \Exception('link failed'), null);
}

function symlinkImpl(string $target, string $path, string $type, callable $callback): void
{
    if (\function_exists('\Amp\File\createSymlink') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($target, $path, $callback): void {
            try {
                \Amp\File\createSymlink($target, $path);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    @\symlink($target, $path)
        ? $callback(null, null)
        : $callback(new \Exception('symlink failed'), null);
}

function readlinkImpl(string $path, callable $callback): void
{
    if (\function_exists('\Amp\File\readLink') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $callback): void {
            try {
                $result = \Amp\File\readLink($path);
                $callback(null, $result);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    $result = @\readlink($path);
    $result !== false
        ? $callback(null, $result)
        : $callback(new \Exception('readlink failed'), null);
}

function realpathImpl(string $path, object $options, callable $callback): void
{
    $result = @\realpath($path);
    $result !== false
        ? $callback(null, $result)
        : $callback(new \Exception('realpath failed'), null);
}

function rmdirImpl(string $path, object $options, callable $callback): void
{
    if (\function_exists('\Amp\File\deleteDirectory') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $callback): void {
            try {
                \Amp\File\deleteDirectory($path);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    @\rmdir($path) ? $callback(null, null) : $callback(new \Exception('rmdir failed'), null);
}

function rmImpl(string $path, object $options, callable $callback): void
{
    if (\function_exists('\Amp\File\deleteFile') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $callback): void {
            try {
                \Amp\File\deleteFile($path);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    @\unlink($path) ? $callback(null, null) : $callback(new \Exception('rm failed'), null);
}

function utimesImpl(string $path, int $atime, int $mtime, callable $callback): void
{
    if (\function_exists('\Amp\File\touch') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($path, $atime, $mtime, $callback): void {
            try {
                \Amp\File\touch($path, $mtime, $atime);
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    @\touch($path, $mtime, $atime)
        ? $callback(null, null)
        : $callback(new \Exception('utimes failed'), null);
}

function appendFileImpl(string $file, mixed $buffer, object $options, callable $callback): void
{
    $bytes = (string) $buffer;
    if (\function_exists('\Amp\File\openFile') && \class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($file, $bytes, $callback): void {
            try {
                $handle = \Amp\File\openFile($file, 'a');
                $handle->write($bytes);
                $handle->close();
                $callback(null, null);
            } catch (\Throwable $error) {
                $callback($error, null);
            }
        });
        return;
    }
    $result = @\file_put_contents($file, $bytes, \FILE_APPEND);
    $result !== false
        ? $callback(null, null)
        : $callback(new \Exception('appendFile failed'), null);
}

function openImpl(string $path, string $flags, mixed $mode, callable $callback): void
{
    $callback(new \Exception('openImpl not fully implemented'), null);
}

function readImpl(
    mixed $handle,
    mixed $buffer,
    int $offset,
    int $length,
    mixed $position,
    callable $callback,
): void {
    $callback(new \Exception('readImpl not fully implemented'), null);
}

function writeImpl(
    mixed $handle,
    mixed $buffer,
    int $offset,
    int $length,
    mixed $position,
    callable $callback,
): void {
    $callback(new \Exception('writeImpl not fully implemented'), null);
}

function closeImpl(mixed $handle, callable $callback): void
{
    $callback(new \Exception('closeImpl not fully implemented'), null);
}
