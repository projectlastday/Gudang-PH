<?php

namespace App\Services;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Exception\Exception as PhpWordException;

class DocxImportService
{
    /**
     * Parses a DOCX file and extracts data from the first table found.
     *
     * @param string $filePath The full path to the DOCX file.
     * @return array An associative array containing 'headers' and 'rows' of the first table.
     *               Returns ['headers' => [], 'rows' => []] if no table is found or file is empty.
     * @throws \Exception If the file cannot be loaded or processed.
     */
    public function parseDocxTable(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new \Exception("File tidak ditemukan: {$filePath}");
        }

        try {
            $phpWord = IOFactory::load($filePath);
        } catch (PhpWordException $e) {
            throw new \Exception("Gagal memuat file DOCX. Pastikan format file benar. Error: " . $e->getMessage());
        }

        $sections = $phpWord->getSections();
        if (empty($sections)) {
            return ['headers' => [], 'rows' => []];
        }

        foreach ($sections as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof Table) {
                    return $this->extractTableData($element);
                }
            }
        }

        return ['headers' => [], 'rows' => []]; // No table found
    }

    /**
     * Extracts headers and rows from a PhpWord Table element.
     *
     * @param Table $table The PhpWord Table element.
     * @return array An associative array containing 'headers' and 'rows'.
     */
    private function extractTableData(Table $table): array
    {
        $rowsData = [];
        $headers = [];
        $isFirstRow = true;

        foreach ($table->getRows() as $row) {
            $rowData = [];
            $isEmptyRow = true;

            foreach ($row->getCells() as $cell) {
                $cellText = $this->extractTextFromElement($cell);
                $normalizedText = $this->normalizeCellText($cellText);

                $rowData[] = $normalizedText;

                if (!empty($normalizedText)) {
                    $isEmptyRow = false;
                }
            }

            if ($isEmptyRow) {
                continue; // Skip empty rows
            }

            if ($isFirstRow) {
                $headers = $rowData;
                $isFirstRow = false;
            } else {
                // Ensure all data rows have the same number of columns as headers
                // Pad with empty strings if a row has fewer columns than headers
                while (count($rowData) < count($headers)) {
                    $rowData[] = '';
                }
                // Truncate if a row has more columns than headers
                $rowsData[] = array_slice($rowData, 0, count($headers));
            }
        }

        return [
            'headers' => $headers,
            'rows' => $rowsData,
        ];
    }

    /**
     * Extracts text content from various PhpWord elements.
     *
     * @param mixed $element The PhpWord element (e.g., Cell, TextRun, Text).
     * @return string The extracted and concatenated text.
     */
    private function extractTextFromElement(mixed $element): string
    {
        $text = '';
        if (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $childElement) {
                $text .= $this->extractTextFromElement($childElement);
            }
        } elseif ($element instanceof TextRun) {
            foreach ($element->getElements() as $childElement) {
                if ($childElement instanceof Text) {
                    $text .= $childElement->getText();
                }
            }
        } elseif ($element instanceof Text) {
            $text .= $element->getText();
        }
        return $text;
    }

    /**
     * Normalizes cell text by trimming whitespace and collapsing multiple spaces/newlines.
     *
     * @param string $text The raw text from a cell.
     * @return string The normalized text.
     */
    private function normalizeCellText(string $text): string
    {
        // Replace multiple whitespace characters (including newlines) with a single space, then trim.
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}