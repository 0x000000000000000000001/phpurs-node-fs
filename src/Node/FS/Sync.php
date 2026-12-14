<?php
declare(strict_types=1);

namespace Node\FS\Sync;

function removeRecursive(string $target): void
{
    if (\is_dir($target) && !\is_link($target)) {
        $entries = @\scandir($target);
        if (\is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry !== '.' && $entry !== '..') {
                    removeRecursive($target . '/' . $entry);
                }
            }
        }
        @\rmdir($target);
    } else {
        @\unlink($target);
    }
}

function readFileSyncImpl(string $file, object $options): string
{
    $result = @\file_get_contents($file);
    if ($result === false) {
        throw new \Exception("Failed to read file: {$file}");
    }
    return $result;
}

function writeFileSyncImpl(string $file, mixed $buffer, object $options): void
{
    $result = @\file_put_contents($file, (string) $buffer);
    if ($result === false) {
        throw new \Exception("Failed to write file: {$file}");
    }
}

function mkdirSyncImpl(string $file, object $options): void
{
    $result = @\mkdir($file, 0777, true);
    if (!$result && !\is_dir($file)) {
        throw new \Exception("Failed to create directory: {$file}");
    }
}

function readdirSyncImpl(string $file): array
{
    $result = @\scandir($file);
    if ($result === false) {
        throw new \Exception("Failed to read directory: {$file}");
    }
    return \array_values(
        \array_filter($result, static fn(string $item): bool => $item !== '.' && $item !== '..'),
    );
}

function renameSyncImpl(string $oldPath, string $newPath): void
{
    if (!@\rename($oldPath, $newPath)) {
        throw new \Exception("Failed to rename {$oldPath} to {$newPath}");
    }
}

function unlinkSyncImpl(string $file): void
{
    $result = @\unlink($file);
    if ($result === false && \file_exists($file)) {
        throw new \Exception("Failed to unlink: {$file}");
    }
}

function appendFileSyncImpl(string $file, mixed $buffer, object $options): void
{
    $result = @\file_put_contents($file, (string) $buffer, \FILE_APPEND);
    if ($result === false) {
        throw new \Exception("Failed to append to file: {$file}");
    }
}

function accessImpl(string $file, mixed $mode): mixed
{
    // The PureScript wrapper catches exceptions (try/blush); a returned value
    // would be treated as success.
    if (!\file_exists($file)) {
        throw new \Exception("ENOENT: no such file or directory, access '{$file}'");
    }
    $modeInt = \is_object($mode) ? (int) ($mode->value0 ?? 0) : (int) $mode;
    if ($modeInt === 2 && !\is_writable($file)) {
        throw new \Exception("EACCES: permission denied, access '{$file}'");
    }
    if ($modeInt === 4 && !\is_readable($file)) {
        throw new \Exception("EACCES: permission denied, access '{$file}'");
    }
    if ($modeInt === 1 && !\is_executable($file)) {
        throw new \Exception("EACCES: permission denied, access '{$file}'");
    }
    return null;
}

function copyFileImpl(string $source, string $destination, mixed $mode): void
{
    $modeInt = \is_object($mode) ? (int) ($mode->value0 ?? 0) : (int) $mode;
    if ($modeInt === 1 && \file_exists($destination)) {
        throw new \Exception("EEXIST: file already exists, copyfile '{$source}' -> '{$destination}'");
    }
    if (!@\copy($source, $destination)) {
        throw new \Exception("Failed to copy {$source} to {$destination}");
    }
}

function mkdtempImpl(string $prefix, string $encoding): string
{
    $dir = \rtrim($prefix, '/');
    for ($i = 0; $i < 10; $i++) {
        $candidate = $dir . '/' . \substr(\bin2hex(\random_bytes(4)), 0, 6);
        if (!\file_exists($candidate)) {
            if (!@\mkdir($candidate, 0777, true)) {
                throw new \Exception("Failed to create temporary directory: {$candidate}");
            }
            return $candidate;
        }
    }
    throw new \Exception("Failed to create temporary directory for prefix: {$prefix}");
}

function truncateSyncImpl(string $file, int $length): void
{
    $handle = @\fopen($file, 'r+');
    if ($handle === false) {
        throw new \Exception("Failed to open for truncate: {$file}");
    }
    if (!@\ftruncate($handle, $length)) {
        \fclose($handle);
        throw new \Exception("Failed to truncate: {$file}");
    }
    \fclose($handle);
}

function chownSyncImpl(string $file, int $uid, int $gid): void
{
    @\chown($file, $uid);
    @\chgrp($file, $gid);
}

function chmodSyncImpl(string $file, string $mode): void
{
    if (!@\chmod($file, (int) \octdec($mode))) {
        throw new \Exception("Failed to chmod: {$file}");
    }
}

function statSyncImpl(string $file): array
{
    $stats = @\stat($file);
    if ($stats === false) {
        throw new \Exception("ENOENT: no such file or directory, stat '{$file}'");
    }
    return $stats;
}

function lstatSyncImpl(string $file): array
{
    $stats = @\lstat($file);
    if ($stats === false) {
        throw new \Exception("ENOENT: no such file or directory, lstat '{$file}'");
    }
    return $stats;
}

function linkSyncImpl(string $oldPath, string $newPath): void
{
    if (!@\link($oldPath, $newPath)) {
        throw new \Exception("Failed to link {$oldPath} to {$newPath}");
    }
}

function symlinkSyncImpl(string $target, string $linkpath, string $symlinkType): void
{
    if (!@\symlink($target, $linkpath)) {
        throw new \Exception("Failed to symlink {$target} to {$linkpath}");
    }
}

function readlinkSyncImpl(string $file): string
{
    $result = @\readlink($file);
    if ($result === false) {
        throw new \Exception("EINVAL: invalid argument, readlink '{$file}'");
    }
    return $result;
}

function realpathSyncImpl(string $path, object $cache): string
{
    $result = @\realpath($path);
    if ($result === false) {
        throw new \Exception("ENOENT: no such file or directory, realpath '{$path}'");
    }
    return $result;
}

function rmdirSyncImpl(string $path, object $options): void
{
    if (!@\rmdir($path)) {
        throw new \Exception("Failed to remove directory: {$path}");
    }
}

function rmSyncImpl(string $path, object $options): void
{
    removeRecursive($path);
}

function utimesSyncImpl(string $file, int $atime, int $mtime): void
{
    @\touch($file, $mtime, $atime);
}

function existsSyncImpl(string $file): bool
{
    return \file_exists($file);
}

function openSyncImpl(string $file, string $flags, mixed $mode): mixed
{
    $handle = @\fopen($file, $flags);
    if ($handle === false) {
        throw new \Exception("ENOENT: no such file or directory, open '{$file}'");
    }
    return $handle;
}

function readSyncImpl(mixed $handle, mixed $buffer, int $offset, int $length, mixed $position): int
{
    if ($position !== null) {
        $positionValue = \is_object($position) ? (int) ($position->value0 ?? 0) : (int) $position;
        @\fseek($handle, $positionValue);
    }
    if ($length <= 0) {
        return 0;
    }
    $data = @\fread($handle, $length);
    if ($data === false) {
        throw new \Exception('Failed to read from file descriptor');
    }
    if (\is_object($buffer) && \method_exists($buffer, 'writeBytesAt')) {
        $buffer->writeBytesAt($offset, $data);
    }
    return \strlen($data);
}

function writeSyncImpl(mixed $handle, mixed $buffer, int $offset, int $length, mixed $position): int
{
    if ($position !== null) {
        $positionValue = \is_object($position) ? (int) ($position->value0 ?? 0) : (int) $position;
        @\fseek($handle, $positionValue);
    }
    $data = \substr((string) $buffer, $offset, $length);
    $written = @\fwrite($handle, $data);
    if ($written === false) {
        throw new \Exception('Failed to write to file descriptor');
    }
    return $written;
}

function fsyncSyncImpl(mixed $handle): void
{
    @\fflush($handle);
    if (\function_exists('fsync')) {
        @\fsync($handle);
    }
}

function closeSyncImpl(mixed $handle): void
{
    @\fclose($handle);
}
