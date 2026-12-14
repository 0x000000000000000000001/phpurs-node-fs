<?php
declare(strict_types=1);

namespace Node\FS\Constants;

const f_OK = 0;
const x_OK = 1;
const w_OK = 2;
const r_OK = 4;
const copyFile_EXCL = 1;
const copyFile_FICLONE = 2;
const copyFile_FICLONE_FORCE = 4;

function appendCopyMode(int $l, int $r): int
{
    return $l | $r;
}
