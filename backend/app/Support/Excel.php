<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Excel
{
    /** @param array<string, list<list<string|int|float|null>>> $sheets nama sheet => baris */
    public static function download(string $filename, array $sheets): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheets) {
            $path = tempnam(sys_get_temp_dir(), 'xlsx');
            $writer = new Writer;
            $writer->openToFile($path);
            $first = true;

            foreach ($sheets as $name => $rows) {
                $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $sheet->setName($name);
                $first = false;

                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues($row));
                }
            }

            $writer->close();
            readfile($path);
            unlink($path);
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
