<?php

namespace App\Services;

use App\Models\Alumni;
use App\Support\PhoneNumber;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Excel/CSV import of alumni who left before the school used the system.
 * Imported people can log in to the portal straight away with their index
 * number and an SMS code sent to the phone on the sheet.
 */
class AlumniImportService
{
    public const MAX_ROWS = 2000;

    /** Column header => field. The first three are required. */
    public const COLUMNS = [
        'Full name'       => 'full_name',
        'Index number'    => 'index_number',
        'Graduation year' => 'graduation_year',
        'Programme'       => 'program',
        'Phone'           => 'phone_number',
        'Email'           => 'email',
        'Job title'       => 'job_title',
        'Employer'        => 'employer',
        'Town / city'     => 'current_location',
    ];

    public function template(): Spreadsheet
    {
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Alumni');
        $sheet->fromArray(array_keys(self::COLUMNS), null, 'A1');
        $sheet->fromArray(['Kofi Mensah', '0012345678', '2009', 'General Science', '0244123456', 'kofi@example.com', 'Accountant', 'GCB Bank', 'Kumasi'], null, 'A2');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        // Keep index numbers and phones as text so leading zeros survive.
        $sheet->getStyle('B:B')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('E:E')->getNumberFormat()->setFormatCode('@');

        return $book;
    }

    /**
     * @return array{created: int, skipped: array<int, string>, errors: array<int, string>}
     */
    public function import(UploadedFile $file, int $schoolId): array
    {
        $rows = IOFactory::load($file->getRealPath())->getActiveSheet()->toArray(null, true, true, false);

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $map = [];
        foreach (self::COLUMNS as $label => $field) {
            $index = array_search(strtolower($label), $header, true);
            if ($index !== false) {
                $map[$field] = $index;
            }
        }

        foreach (['full_name', 'index_number', 'graduation_year'] as $required) {
            if (! isset($map[$required])) {
                return ['created' => 0, 'skipped' => [], 'errors' => ['The sheet is missing the "'.array_search($required, self::COLUMNS, true).'" column. Download the template and use its headings.']];
            }
        }

        $rows = array_values(array_filter($rows, fn ($r) => trim(implode('', array_map('strval', $r))) !== ''));
        if (count($rows) > self::MAX_ROWS) {
            return ['created' => 0, 'skipped' => [], 'errors' => ['The sheet has '.count($rows).' rows. Import at most '.self::MAX_ROWS.' at a time.']];
        }

        $existing = Alumni::pluck('index_number')->map(fn ($i) => strtoupper((string) $i))->flip();
        $seen     = [];
        $created  = 0;
        $skipped  = [];
        $errors   = [];
        $thisYear = (int) date('Y');

        foreach ($rows as $i => $row) {
            $line = $i + 2;   // spreadsheet row number
            $get  = fn (string $field) => isset($map[$field]) ? trim((string) ($row[$map[$field]] ?? '')) : '';

            $name  = $get('full_name');
            $index = strtoupper($get('index_number'));
            $year  = $get('graduation_year');
            $phone = $get('phone_number');
            $email = $get('email');

            $problems = [];
            if ($name === '' || mb_strlen($name) > 255) $problems[] = 'name is missing';
            if ($index === '' || mb_strlen($index) > 50) $problems[] = 'index number is missing';
            if (! preg_match('/^\d{4}$/', $year) || (int) $year < 1900 || (int) $year > $thisYear) $problems[] = "graduation year \"{$year}\" is not valid";
            if ($phone !== '' && ! PhoneNumber::normalizeGhana($phone)) $problems[] = "phone \"{$phone}\" is not a Ghana number";
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) $problems[] = "email \"{$email}\" is not valid";

            if ($problems) {
                $errors[$line] = "Row {$line}: ".implode(', ', $problems).'.';
                continue;
            }
            if (isset($existing[$index]) || isset($seen[$index])) {
                $skipped[$line] = "Row {$line}: {$name} ({$index}) is already on record.";
                continue;
            }
            $seen[$index] = true;

            Alumni::create([
                'school_id'        => $schoolId,
                'full_name'        => $name,
                'index_number'     => $index,
                'graduation_year'  => $year,
                'program'          => $get('program') ?: null,
                'phone_number'     => $phone ?: null,
                'email'            => $email ?: null,
                'job_title'        => $get('job_title') ?: null,
                'current_occupation' => $get('job_title') ?: null,
                'employer'         => $get('employer') ?: null,
                'current_location' => $get('current_location') ?: null,
                'status'           => Alumni::STATUS_ACTIVE,
                'signup_source'    => Alumni::SOURCE_IMPORT,
            ]);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped, 'errors' => $errors];
    }
}
