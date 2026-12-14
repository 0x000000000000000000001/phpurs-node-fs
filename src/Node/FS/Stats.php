<?php
declare(strict_types=1);

namespace Node\FS\Stats;

// Fallback Date-like object for standalone PHP when Data.JSDate is not loaded.
if (!\class_exists(StatsDate::class, false)) {
    final class StatsDate
    {
        public float $ms;

        public function __construct(float|int $seconds)
        {
            $this->ms = ((float) $seconds) * 1000.0;
        }

        public function getTime(): float
        {
            return $this->ms;
        }
    }
}

function makeJsDate(float|int $seconds): object
{
    $ms = ((float) $seconds) * 1000.0;
    if (\function_exists('\Data\JSDate\Ffi\fromTime')) {
        return \Data\JSDate\Ffi\fromTime($ms);
    }
    if (\function_exists('\Data\JSDate\fromTime')) {
        return \Data\JSDate\fromTime($ms);
    }
    return new StatsDate($seconds);
}

function showStatsObj(mixed $s): string
{
    return \json_encode($s) ?: '{}';
}

function isBlockDeviceImpl(array $s): bool
{
    return isset($s['mode']) && (((int) $s['mode']) & 0170000) === 0060000;
}

function isCharacterDeviceImpl(array $s): bool
{
    return isset($s['mode']) && (((int) $s['mode']) & 0170000) === 0020000;
}

function isDirectoryImpl(array $s): bool
{
    return isset($s['mode']) && (((int) $s['mode']) & 0170000) === 0040000;
}

function isFIFOImpl(array $s): bool
{
    return isset($s['mode']) && (((int) $s['mode']) & 0170000) === 0010000;
}

function isFileImpl(array $s): bool
{
    return isset($s['mode']) && (((int) $s['mode']) & 0170000) === 0100000;
}

function isSocketImpl(array $s): bool
{
    return isset($s['mode']) && (((int) $s['mode']) & 0170000) === 0140000;
}

function isSymbolicLinkImpl(array $s): bool
{
    return isset($s['mode']) && (((int) $s['mode']) & 0170000) === 0120000;
}

function devImpl(array $s): float
{
    return (float) ($s['dev'] ?? 0);
}

function inodeImpl(array $s): float
{
    return (float) ($s['ino'] ?? 0);
}

function modeImpl(array $s): float
{
    return (float) ($s['mode'] ?? 0);
}

function nlinkImpl(array $s): float
{
    return (float) ($s['nlink'] ?? 0);
}

function uidImpl(array $s): float
{
    return (float) ($s['uid'] ?? 0);
}

function gidImpl(array $s): float
{
    return (float) ($s['gid'] ?? 0);
}

function rdevImpl(array $s): float
{
    return (float) ($s['rdev'] ?? 0);
}

function sizeImpl(array $s): float
{
    return (float) ($s['size'] ?? 0);
}

function blkSizeImpl(array $s): float
{
    return (float) ($s['blksize'] ?? 0);
}

function blocksImpl(array $s): float
{
    return (float) ($s['blocks'] ?? 0);
}

function accessedTimeMsImpl(array $s): float
{
    return isset($s['atime']) ? ((float) $s['atime']) * 1000.0 : 0.0;
}

function modifiedTimeMsImpl(array $s): float
{
    return isset($s['mtime']) ? ((float) $s['mtime']) * 1000.0 : 0.0;
}

function statusChangedTimeMsImpl(array $s): float
{
    return isset($s['ctime']) ? ((float) $s['ctime']) * 1000.0 : 0.0;
}

function birthtimeMsImpl(array $s): float
{
    return isset($s['ctime']) ? ((float) $s['ctime']) * 1000.0 : 0.0;
}

function accessedTimeImpl(array $s): object
{
    return makeJsDate($s['atime'] ?? 0);
}

function modifiedTimeImpl(array $s): object
{
    return makeJsDate($s['mtime'] ?? 0);
}

function statusChangedTimeImpl(array $s): object
{
    return makeJsDate($s['ctime'] ?? 0);
}

function birthTimeImpl(array $s): object
{
    return makeJsDate($s['ctime'] ?? 0);
}
