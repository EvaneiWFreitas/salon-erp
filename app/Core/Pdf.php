<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Gerador de PDF simples (sem dependencias) para relatorios e comprovantes.
 * Utiliza fontes padrao Helvetica com encoding WinAnsi.
 */
class Pdf
{
    private array $pages = [];
    private string $current = '';
    private float $y = 800.0;
    private float $pageWidth = 595.28;
    private float $pageHeight = 841.89;
    private string $title;
    private string $subtitle;
    private int $pageNumber = 0;

    public function __construct(string $title, string $subtitle = '')
    {
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->addPage();
    }

    private function addPage(): void
    {
        if ($this->pageNumber > 0) {
            $this->pages[] = $this->current;
        }
        $this->pageNumber++;
        $this->current = '';
        $this->y = 790.0;

        $this->putText((string) setting('salon_nome', config('app.name', 'Salao')), 16, true, 40, $this->y, [0.09, 0.08, 0.11]);
        $this->y -= 22;
        $this->putText($this->title, 12, true, 40, $this->y, [0.44, 0.16, 0.85]);
        $this->y -= 16;
        if ($this->subtitle !== '') {
            $this->putText($this->subtitle, 9, false, 40, $this->y, [0.35, 0.35, 0.4]);
            $this->y -= 14;
        }
        $this->putText('Gerado em ' . date('d/m/Y H:i'), 8, false, 40, $this->y, [0.45, 0.45, 0.5]);
        $this->y -= 10;
        $this->line(40, $this->y, 555, $this->y, [0.82, 0.82, 0.86]);
        $this->y -= 18;
    }

    private function putText(string $text, float $size, bool $bold, float $x, float $y, array $color = [0, 0, 0]): void
    {
        $font = $bold ? 'F2' : 'F1';
        $text = $this->encode($text);
        $this->current .= sprintf(
            "BT\n%.3F %.3F %.3F rg\n/%s %.2F Tf\n1 0 0 1 %.2F %.2F Tm\n(%s) Tj\nET\n",
            $color[0],
            $color[1],
            $color[2],
            $font,
            $size,
            $x,
            $y,
            $text
        );
    }

    private function line(float $x1, float $y1, float $x2, float $y2, array $color = [0.8, 0.8, 0.8]): void
    {
        $this->current .= sprintf(
            "%.3F %.3F %.3F RG\n%.2F w\n%.2F %.2F m\n%.2F %.2F l\nS\n",
            $color[0],
            $color[1],
            $color[2],
            0.6,
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    private function rect(float $x, float $y, float $w, float $h, array $color): void
    {
        $this->current .= sprintf(
            "%.3F %.3F %.3F rg\n%.2F %.2F %.2F %.2F re f\n",
            $color[0],
            $color[1],
            $color[2],
            $x,
            $y,
            $w,
            $h
        );
    }

    private function encode(string $text): string
    {
        $text = str_replace(["\r", "\n"], ' ', $text);
        $converted = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = $text;
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }

    private function charWidth(float $size): float
    {
        return $size * 0.52;
    }

    private function truncate(string $text, float $width, float $size): string
    {
        $maxChars = max(3, (int) floor($width / $this->charWidth($size)));
        if (mb_strlen($text) <= $maxChars) {
            return $text;
        }
        return mb_substr($text, 0, $maxChars - 2) . '..';
    }

    public function heading(string $text): static
    {
        if ($this->y < 80) {
            $this->addPage();
        }
        $this->y -= 8;
        $this->putText($text, 11, true, 40, $this->y, [0.12, 0.1, 0.16]);
        $this->y -= 16;
        return $this;
    }

    public function paragraph(string $text): static
    {
        if ($this->y < 60) {
            $this->addPage();
        }
        $this->putText($this->truncate($text, 505, 9), 9, false, 40, $this->y, [0.2, 0.2, 0.24]);
        $this->y -= 14;
        return $this;
    }

    /**
     * Adiciona uma tabela paginada.
     * $widths em pontos; $aligns: 'L' ou 'R' por coluna.
     */
    public function table(array $headers, array $rows, array $widths, array $aligns = []): static
    {
        if ($rows === []) {
            $this->paragraph('Nenhum registro encontrado.');
            return $this;
        }

        $this->drawTableHeader($headers, $widths, $aligns);

        foreach ($rows as $row) {
            if ($this->y < 58) {
                $this->pages[] = $this->current;
                $this->current = '';
                $this->pageNumber++;
                $this->y = 790.0;
                $this->putText($this->title . ' (continuacao)', 12, true, 40, $this->y, [0.44, 0.16, 0.85]);
                $this->y -= 18;
                $this->drawTableHeader($headers, $widths, $aligns);
            }

            $x = 40.0;
            $rowHeight = 16.0;
            foreach ($row as $index => $value) {
                $width = $widths[$index] ?? 60;
                $align = $aligns[$index] ?? 'L';
                $text = $this->truncate((string) $value, $width - 6, 8.5);
                $textWidth = mb_strlen($text) * $this->charWidth(8.5);
                $textX = $align === 'R' ? ($x + $width - 4 - $textWidth) : ($x + 2);
                $this->putText($text, 8.5, false, $textX, $this->y - 11, [0.15, 0.15, 0.2]);
                $x += $width;
            }
            $this->y -= $rowHeight;
            $this->line(40, $this->y + 3, 555, $this->y + 3, [0.9, 0.9, 0.92]);
        }

        $this->y -= 6;
        return $this;
    }

    private function drawTableHeader(array $headers, array $widths, array $aligns): void
    {
        $this->rect(40, $this->y - 16, 515, 16, [0.91, 0.9, 0.95]);
        $x = 40.0;
        foreach ($headers as $index => $header) {
            $width = $widths[$index] ?? 60;
            $align = $aligns[$index] ?? 'L';
            $text = $this->truncate((string) $header, $width - 6, 8.5);
            $textWidth = mb_strlen($text) * $this->charWidth(8.5);
            $textX = $align === 'R' ? ($x + $width - 4 - $textWidth) : ($x + 2);
            $this->putText($text, 8.5, true, $textX, $this->y - 11, [0.2, 0.12, 0.35]);
            $x += $width;
        }
        $this->y -= 18;
        $this->line(40, $this->y + 2, 555, $this->y + 2, [0.75, 0.72, 0.82]);
    }

    public function output(string $filename = 'relatorio.pdf', bool $download = true): never
    {
        $this->pages[] = $this->current;

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = [];
        foreach ($this->pages as $index => $content) {
            $pageObj = 5 + ($index * 2);
            $contentObj = $pageObj + 1;
            $kids[] = $pageObj . ' 0 R';
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentObj . ' 0 R >>';
            $objects[$contentObj] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($this->pages) . ' >>';
        ksort($objects);

        $max = max(array_keys($objects));
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $offset = $offsets[$i] ?? 0;
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer' . "\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPosition . "\n%%EOF";

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'relatorio.pdf';

        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($pdf));
            header('Cache-Control: private, max-age=0, must-revalidate');
        }

        echo $pdf;
        exit;
    }
}
