<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

/**
 * Reads a sheet as a plain 2D array with NO heading-row assumption — row 1 is
 * returned like every other row. Used wherever we need to inspect or classify
 * the file's actual structure (banner templates, wrong-import-type detection)
 * before deciding how to parse it. StudentsImport (WithHeadingRow) would
 * consume row 1 before we ever see it, which is exactly the wrong behaviour
 * for a file whose real header lives further down (e.g. behind a banner) or
 * whose row 1 needs to be checked against a different template's shape.
 */
class RawGridImport implements ToArray
{
    public function array(array $array): array
    {
        return $array;
    }
}
