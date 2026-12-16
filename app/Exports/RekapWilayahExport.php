<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapWilayahExport implements
    FromArray,
    WithHeadings,
    ShouldAutoSize,
    WithStyles,
    WithEvents,
    WithStrictNullComparison
{
    protected Collection $wilayahRows;
    protected Collection $komoditasList;
    protected array $provinsiRowIndexes = [];
    protected string $lastColumn;

    public function __construct(Collection $wilayahRows, Collection $komoditasList)
    {
        $this->wilayahRows = $wilayahRows;
        $this->komoditasList = $komoditasList;

        $totalCols = 1 + ($this->komoditasList->count() * 3);
        $this->lastColumn = Coordinate::stringFromColumnIndex($totalCols);
    }

    public function headings(): array
    {
        $row1 = ['WILAYAH'];
        $row2 = [''];

        foreach ($this->komoditasList as $kom) {
            $label = strtoupper($kom->nama);
            if (!empty($kom->satuan_nama)) {
                $label .= " ({$kom->satuan_nama})";
            }

            array_push($row1, $label, '', '');
            array_push($row2, 'Target', 'Realisasi', '%');
        }

        return [$row1, $row2];
    }

    public function array(): array
    {
        $rows = [];
        $currentRow = 3;

        foreach ($this->wilayahRows as $prov) {
            $this->provinsiRowIndexes[] = $currentRow;
            $rows[] = $this->formatRow($prov['nama'], $prov['komoditas']);
            $currentRow++;

            foreach ($prov['kabupatens'] as $kab) {
                $rows[] = $this->formatRow('    ' . $kab['nama'], $kab['komoditas']);
                $currentRow++;
            }
        }

        return $rows;
    }

    protected function formatRow(string $wilayahNama, array $komoditasData): array
    {
        $row = [$wilayahNama];

        foreach ($this->komoditasList as $kom) {
            $item = $komoditasData[$kom->id] ?? ['target' => 0, 'realisasi' => 0, 'progress' => 0];
            $target = $item['target'] ?? 0;
            $realisasi = $item['realisasi'] ?? 0;
            $progress = $target > 0 ? round($item['progress'], 2) . '%' : '-';

            $row[] = $target;
            $row[] = $realisasi;
            $row[] = $progress;
        }

        return $row;
    }

    public function styles(Worksheet $sheet): array
    {
        $styles = [
            "A1:{$this->lastColumn}2" => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '15803D'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];

        foreach ($this->provinsiRowIndexes as $rowIndex) {
            $styles["A{$rowIndex}:{$this->lastColumn}{$rowIndex}"] = [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'DCFCE7'],
                ],
            ];
        }

        return $styles;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->mergeCells('A1:A2');

                $colIndex = 2;
                foreach ($this->komoditasList as $kom) {
                    $startCol = Coordinate::stringFromColumnIndex($colIndex);
                    $endCol = Coordinate::stringFromColumnIndex($colIndex + 2);
                    $sheet->mergeCells("{$startCol}1:{$endCol}1");
                    $colIndex += 3;
                }

                $highestRow = $sheet->getHighestRow();

                $sheet->getStyle("A1:{$this->lastColumn}{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D1D5DB'],
                        ],
                    ],
                ]);

                if ($highestRow >= 3) {
                    $colIndex = 2;
                    foreach ($this->komoditasList as $kom) {
                        $targetCol = Coordinate::stringFromColumnIndex($colIndex);
                        $realisasiCol = Coordinate::stringFromColumnIndex($colIndex + 1);
                        $pctCol = Coordinate::stringFromColumnIndex($colIndex + 2);

                        foreach ([$targetCol, $realisasiCol] as $numCol) {
                            $sheet->getStyle("{$numCol}3:{$numCol}{$highestRow}")
                                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                            $sheet->getStyle("{$numCol}3:{$numCol}{$highestRow}")
                                ->getNumberFormat()->setFormatCode('#,##0.##');
                        }

                        $sheet->getStyle("{$pctCol}3:{$pctCol}{$highestRow}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                        $colIndex += 3;
                    }
                }
            },
        ];
    }
}
