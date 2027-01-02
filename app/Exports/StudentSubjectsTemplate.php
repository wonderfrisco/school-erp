<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

/**
 * Students × subjects sheet for one class: 1 = takes the subject.
 *   Row 1 — school / class banner
 *   Row 2 — how to fill it in
 *   Row 3 — subject kind (Core / Required / Choice group A …)
 *   Row 4 — headers: S/N | Index No. | Name | subject… (name, then code in brackets)
 *   Row 5+ — students, with their current subjects already marked 1
 */
class StudentSubjectsTemplate implements FromArray, WithEvents
{
    public function __construct(
        private array  $students,   // [['index_number'=>..,'full_name'=>..,'subject_ids'=>[..]], ...]
        private array  $subjects,   // StudentSubjectService::classSubjects() as array
        private string $schoolName,
        private string $className,
    ) {}

    public function array(): array
    {
        $kind = fn ($s) => match ($s['type']) {
            'core'               => 'Core',
            'elective_mandatory' => 'Required',
            default              => 'Choice group ' . $s['group'],
        };

        $rows = [
            [$this->schoolName . ' — ' . $this->className . ' — student subjects'],
            ['Put 1 under each subject a student takes; leave it blank if not. One subject per choice group. Core and required subjects are always kept.'],
            array_merge(['', '', ''], array_map($kind, $this->subjects)),
            array_merge(['S/N', 'Index No.', 'Name'], array_map(
                fn ($s) => $s['code'] ? "{$s['name']} ({$s['code']})" : $s['name'], $this->subjects)),
        ];

        foreach (array_values($this->students) as $i => $st) {
            $row = [$i + 1, (string) $st['index_number'], $st['full_name']];
            foreach ($this->subjects as $s) {
                $row[] = in_array($s['id'], $st['subject_ids'], true) ? 1 : null;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $sheet = $e->sheet->getDelegate();
                $last  = Coordinate::stringFromColumnIndex(3 + count($this->subjects));
                $end   = 4 + count($this->students);

                $sheet->mergeCells("A1:{$last}1");
                $sheet->mergeCells("A2:{$last}2");
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
                $sheet->getStyle("A1:{$last}1")->getFill()->setFillType('solid')->getStartColor()->setRGB('059669');
                $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('6B7280');
                $sheet->getStyle("A3:{$last}3")->getFont()->setSize(8)->getColor()->setRGB('6B7280');
                $sheet->getStyle("A4:{$last}4")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $sheet->getStyle("A4:{$last}4")->getFill()->setFillType('solid')->getStartColor()->setRGB('1F2937');
                $sheet->getStyle("A4:{$last}4")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(4)->setRowHeight(42);
                $sheet->getColumnDimension('A')->setWidth(6);
                $sheet->getColumnDimension('B')->setWidth(18);
                $sheet->getColumnDimension('C')->setWidth(32);
                for ($i = 4; $i <= 3 + count($this->subjects); $i++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(14);
                }
                if ($end >= 5) {
                    $sheet->getStyle("D5:{$last}{$end}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B5:B{$end}")->getNumberFormat()->setFormatCode('@');
                }
                $sheet->freezePane('D5');
            },
        ];
    }
}
