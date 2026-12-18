<?php

namespace App\Support;

class SimplePdf
{
    /**
     * @param  list<string>  $metadata
     * @param  list<array{label: string, width: int}>  $columns
     * @param  list<array<int, string|int|null>>  $rows
     */
    public function generateTable(string $title, string $subtitle, array $metadata, array $columns, array $rows): string
    {
        $pageWidth = 595;
        $pageHeight = 842;
        $margin = 40;
        $tableWidth = array_sum(array_column($columns, 'width'));
        $tableTop = 628;
        $headerHeight = 30;
        $bodyTop = $tableTop - $headerHeight;
        $bodyBottom = 56;
        $lineHeight = 10;
        $maxLinesPerPage = 47;
        $pages = [[]];
        $pageIndex = 0;
        $cursorY = $bodyTop;

        foreach ($rows as $rowIndex => $row) {
            $wrappedCells = [];
            foreach ($columns as $columnIndex => $column) {
                $cellValue = (string) ($row[$columnIndex] ?? '');
                $characterLimit = max(6, (int) floor(($column['width'] - 12) / 4.2));
                $wrappedCells[] = $this->wrapText($cellValue, $characterLimit);
            }

            $lineCount = max(array_map('count', $wrappedCells));
            if ($lineCount > $maxLinesPerPage) {
                if ($pages[$pageIndex] !== []) {
                    $pages[] = [];
                    $pageIndex++;
                    $cursorY = $bodyTop;
                }

                for ($lineOffset = 0; $lineOffset < $lineCount; $lineOffset += $maxLinesPerPage) {
                    $cellLines = array_map(
                        fn (array $lines): array => array_slice($lines, $lineOffset, $maxLinesPerPage) ?: [''],
                        $wrappedCells,
                    );
                    $segmentLineCount = min($maxLinesPerPage, $lineCount - $lineOffset);
                    $rowHeight = max(28, ($segmentLineCount * $lineHeight) + 12);
                    $pages[$pageIndex][] = [
                        'cells' => $cellLines,
                        'height' => $rowHeight,
                        'index' => $rowIndex,
                    ];
                    $cursorY -= $rowHeight;

                    if ($lineOffset + $maxLinesPerPage < $lineCount) {
                        $pages[] = [];
                        $pageIndex++;
                        $cursorY = $bodyTop;
                    }
                }

                continue;
            }

            $rowHeight = max(28, ($lineCount * $lineHeight) + 12);
            if ($pages[$pageIndex] !== [] && $cursorY - $rowHeight < $bodyBottom) {
                $pages[] = [];
                $pageIndex++;
                $cursorY = $bodyTop;
            }

            $pages[$pageIndex][] = [
                'cells' => $wrappedCells,
                'height' => $rowHeight,
                'index' => $rowIndex,
            ];
            $cursorY -= $rowHeight;
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageIds = [];
        $contentIds = [];
        foreach (array_keys($pages) as $pageIndex) {
            $contentIds[] = 5 + ($pageIndex * 2);
            $pageIds[] = 6 + ($pageIndex * 2);
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', array_map(
            fn (int $id): string => $id.' 0 R',
            $pageIds,
        )).'] /Count '.count($pages).' >>';

        foreach ($pages as $pageIndex => $pageRows) {
            $content = $this->renderTablePage(
                $title,
                $subtitle,
                $metadata,
                $columns,
                $pageRows,
                $pageIndex,
                count($pages),
                count($rows),
                $tableWidth,
                $tableTop,
                $headerHeight,
                $bodyTop,
                $margin,
                $pageWidth,
                $pageHeight,
            );
            $contentId = $contentIds[$pageIndex];
            $pageId = $pageIds[$pageIndex];
            $objects[$contentId] = sprintf('<< /Length %d >>'."\n".'stream'."\n".'%s'."\n".'endstream', strlen($content), $content);
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$pageWidth.' '.$pageHeight.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentId.' 0 R >>';
        }

        return $this->compile($objects);
    }

    public function generate(string $title, array $meta, array $lines): string
    {
        $pages = array_chunk($lines, 42);
        if ($pages === []) {
            $pages = [[]];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        $pageIds = [];
        $contentIds = [];
        for ($i = 0; $i < count($pages); $i++) {
            $contentIds[] = 4 + ($i * 2);
            $pageIds[] = 5 + ($i * 2);
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', array_map(
            fn (int $id): string => $id.' 0 R',
            $pageIds,
        )).'] /Count '.count($pages).' >>';

        foreach ($pages as $pageIndex => $pageLines) {
            $content = "BT\n/F1 10 Tf\n50 790 Td\n";
            $content .= '('.$this->escape($title).') Tj\n';
            $content .= "0 -18 Td\n";
            $content .= '('.$this->escape('ALERTA - '.now()->format('M d, Y h:i A')).') Tj\n';
            $content .= "0 -18 Td\n";

            foreach ($meta as $metaLine) {
                $content .= '('.$this->escape($metaLine).') Tj\n';
                $content .= "0 -14 Td\n";
            }

            $content .= "0 -6 Td\n";
            foreach ($pageLines as $line) {
                $content .= '('.$this->escape($line).') Tj\n';
                $content .= "0 -13 Td\n";
            }

            $content .= "0 -20 Td\n";
            $content .= '('.$this->escape('ALERTA | Page '.($pageIndex + 1).' of '.count($pages)).') Tj\n';
            $content .= "ET";

            $contentId = $contentIds[$pageIndex];
            $pageId = $pageIds[$pageIndex];
            $objects[$contentId] = sprintf('<< /Length %d >>\nstream\n%s\nendstream', strlen($content), $content);
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentId.' 0 R >>';
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxObjectId = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxObjectId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObjectId; $i++) {
            $pdf .= isset($offsets[$i])
                ? sprintf("%010d 00000 n \n", $offsets[$i])
                : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size ".($maxObjectId + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    /**
     * @param  list<string>  $metadata
     * @param  list<array{label: string, width: int}>  $columns
     * @param  list<array{cells: list<list<string>>, height: int, index: int}>  $rows
     */
    private function renderTablePage(
        string $title,
        string $subtitle,
        array $metadata,
        array $columns,
        array $rows,
        int $pageIndex,
        int $pageCount,
        int $recordCount,
        int $tableWidth,
        int $tableTop,
        int $headerHeight,
        int $bodyTop,
        int $margin,
        int $pageWidth,
        int $pageHeight,
    ): string {
        $content = $this->fillRect(0, 746, $pageWidth, 96, '#102A43');
        $content .= $this->drawText('ALERTA', $margin, 805, 20, '#FFFFFF', true);
        $content .= $this->drawText('FLOOD HAZARD REPORTING SYSTEM', $margin, 788, 8, '#CBD5E1');
        $content .= $this->drawText('OPERATIONS REPORT', $pageWidth - 142, 805, 8, '#BFDBFE', true);
        $content .= $this->fillRect(0, 742, $pageWidth, 4, '#1D4ED8');

        $content .= $this->drawText($title, $margin, 716, 15, '#102A43', true);
        $content .= $this->drawText($subtitle, $margin, 699, 9, '#475569');
        $content .= $this->fillRect($margin, 656, $tableWidth, 32, '#EFF6FF');

        $metadataLine = implode(' | ', $metadata);
        $content .= $this->drawText($metadataLine, $margin + 8, 674, 8, '#1E3A8A');
        $content .= $this->drawText('Records in report: '.$recordCount, $margin + 8, 662, 7, '#475569');
        $content .= $this->drawText('REPORT DETAILS', $margin, 642, 8, '#1D4ED8', true);

        $columnX = $margin;
        foreach ($columns as $column) {
            $content .= $this->fillRect($columnX, $tableTop - $headerHeight, $column['width'], $headerHeight, '#102A43');
            $content .= $this->strokeRect($columnX, $tableTop - $headerHeight, $column['width'], $headerHeight, '#1E3A5F');
            $headerLines = $this->wrapText($column['label'], max(6, (int) floor(($column['width'] - 12) / 4.2)));
            foreach ($headerLines as $lineIndex => $line) {
                $content .= $this->drawText($line, $columnX + 6, $tableTop - 13 - ($lineIndex * 9), 7, '#FFFFFF', true);
            }
            $columnX += $column['width'];
        }

        if ($rows === []) {
            $emptyRowY = $bodyTop - 36;
            $content .= $this->fillRect($margin, $emptyRowY, $tableWidth, 36, '#FFFFFF');
            $content .= $this->strokeRect($margin, $emptyRowY, $tableWidth, 36, '#E2E8F0');
            $content .= $this->drawText('No records found.', $margin + 10, $emptyRowY + 14, 8, '#64748B');
        } else {
            $rowY = $bodyTop;
            foreach ($rows as $row) {
                $rowY -= $row['height'];
                $rowColor = $row['index'] % 2 === 0 ? '#FFFFFF' : '#F8FAFC';
                $content .= $this->fillRect($margin, $rowY, $tableWidth, $row['height'], $rowColor);
                $content .= $this->strokeRect($margin, $rowY, $tableWidth, $row['height'], '#E2E8F0');

                $columnX = $margin;
                foreach ($columns as $columnIndex => $column) {
                    $content .= $this->strokeRect($columnX, $rowY, $column['width'], $row['height'], '#E2E8F0');
                    foreach ($row['cells'][$columnIndex] as $lineIndex => $line) {
                        $content .= $this->drawText(
                            $line,
                            $columnX + 6,
                            $bodyTop - 13 - ($lineIndex * 10),
                            8,
                            '#1E293B',
                            $columnIndex < 2,
                        );
                    }
                    $columnX += $column['width'];
                }

                $bodyTop = $rowY;
            }
        }

        $content .= $this->fillRect($margin, 42, $tableWidth, 1, '#CBD5E1');
        $content .= $this->drawText('ALERTA | Calapan City Flood Hazard Reporting System', $margin, 28, 7, '#475569');
        $content .= $this->drawText('Page '.($pageIndex + 1).' of '.$pageCount, $pageWidth - 92, 28, 7, '#475569');

        return $content;
    }

    /**
     * @param  array<int, string>  $objects
     */
    private function compile(array $objects): string
    {
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxObjectId = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxObjectId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObjectId; $i++) {
            $pdf .= isset($offsets[$i])
                ? sprintf("%010d 00000 n \n", $offsets[$i])
                : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size ".($maxObjectId + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    /**
     * @return list<string>
     */
    private function wrapText(string $text, int $characterLimit): array
    {
        $text = $this->plainText($text);
        if ($text === '') {
            return [''];
        }

        return explode("\n", wordwrap($text, $characterLimit, "\n", true));
    }

    private function plainText(string $text): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    private function fillRect(int $x, int $y, int $width, int $height, string $hexColor): string
    {
        $color = $this->rgb($hexColor);

        return sprintf("q\n%s rg\n%d %d %d %d re f\nQ\n", $color, $x, $y, $width, $height);
    }

    private function strokeRect(int $x, int $y, int $width, int $height, string $hexColor): string
    {
        $color = $this->rgb($hexColor);

        return sprintf("q\n%s RG\n0.5 w\n%d %d %d %d re S\nQ\n", $color, $x, $y, $width, $height);
    }

    private function drawText(
        string $text,
        int $x,
        int $y,
        int $fontSize,
        string $hexColor,
        bool $bold = false,
    ): string {
        $color = $this->rgb($hexColor);
        $font = $bold ? 'F2' : 'F1';

        return sprintf(
            "q\n%s rg\nBT\n/%s %d Tf\n%d %d Td\n(%s) Tj\nET\nQ\n",
            $color,
            $font,
            $fontSize,
            $x,
            $y,
            $this->escape($text),
        );
    }

    private function rgb(string $hexColor): string
    {
        $hexColor = ltrim($hexColor, '#');

        return sprintf(
            '%.3F %.3F %.3F',
            hexdec(substr($hexColor, 0, 2)) / 255,
            hexdec(substr($hexColor, 2, 2)) / 255,
            hexdec(substr($hexColor, 4, 2)) / 255,
        );
    }

    private function escape(string $text): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
