<?php

namespace App\Libraries;

use DomainException;

final class SchoolSpreadsheet
{
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    public static function read(string $path, string $extension): array
    {
        return match (strtolower($extension)) {
            'csv' => self::readCsv($path),
            'xlsx' => self::readXlsx($path),
            default => throw new DomainException('Upload an Excel .xlsx file or a CSV exported from Excel.'),
        };
    }

    public static function template(): string
    {
        $headers = ['Roll Number', 'Student Name', 'Admission Number', 'Class', 'Section', 'Exam', 'Academic Session', 'Subject', 'Marks Obtained', 'Maximum Marks'];
        $cells = [];
        foreach ($headers as $index => $header) {
            $ref = self::columnName($index + 1) . '1';
            $cells[] = '<c r="' . $ref . '" t="inlineStr"><is><t>' . self::xmlEscape($header) . '</t></is></c>';
        }
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . self::MAIN_NS . '"><sheetData><row r="1">' . implode('', $cells) . '</row></sheetData></worksheet>';
        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="' . self::PACKAGE_REL_NS . '"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="' . self::MAIN_NS . '" xmlns:r="' . self::REL_NS . '"><sheets><sheet name="Marksheets" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="' . self::PACKAGE_REL_NS . '"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    private static function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new DomainException('The spreadsheet could not be opened.');
        }
        $rows = [];
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (count($rows) > 10000) {
                fclose($handle);
                throw new DomainException('Upload no more than 10,000 subject rows at a time.');
            }
            if (isset($row[0]) && is_string($row[0])) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
            }
            $rows[] = array_map(static fn ($value) => is_scalar($value) ? trim((string) $value) : '', $row);
        }
        fclose($handle);
        return $rows;
    }

    private static function readXlsx(string $path): array
    {
        $archive = file_get_contents($path);
        if (! is_string($archive) || strlen($archive) < 22) {
            throw new DomainException('The Excel workbook is empty or damaged.');
        }
        $eocd = strrpos($archive, "PK\x05\x06");
        if ($eocd === false || $eocd + 22 > strlen($archive)) {
            throw new DomainException('The Excel workbook is invalid. Save it as .xlsx and try again.');
        }
        $end = unpack('vdisk/vstart/ventriesDisk/ventries/Vsize/Voffset/vcomment', substr($archive, $eocd + 4, 18));
        if (! is_array($end) || $end['disk'] !== 0 || $end['start'] !== 0 || $end['entries'] > 128
            || $end['entries'] !== $end['entriesDisk'] || $end['offset'] + $end['size'] > strlen($archive)) {
            throw new DomainException('The Excel workbook is too large or uses unsupported compression.');
        }
        $entries = [];
        $offset = (int) $end['offset'];
        for ($index = 0; $index < (int) $end['entries']; $index++) {
            if (substr($archive, $offset, 4) !== "PK\x01\x02" || $offset + 46 > strlen($archive)) {
                throw new DomainException('The Excel workbook directory is invalid.');
            }
            $info = unpack('vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vnameLen/vextraLen/vcommentLen/vdisk/vinternal/Vexternal/Vlocal', substr($archive, $offset + 8, 38));
            if (! is_array($info)) {
                throw new DomainException('The Excel workbook directory is invalid.');
            }
            $name = substr($archive, $offset + 46, $info['nameLen']);
            if (($info['flags'] & 1) !== 0 || $info['size'] > 8 * 1024 * 1024 || $info['compressed'] > strlen($archive)) {
                throw new DomainException('The Excel workbook is encrypted or exceeds the supported size.');
            }
            $entries[$name] = $info;
            $offset += 46 + $info['nameLen'] + $info['extraLen'] + $info['commentLen'];
        }
        $readEntry = static function (string $name) use ($archive, $entries): string {
            $info = $entries[$name] ?? null;
            if (! is_array($info)) {
                throw new DomainException('Required Excel worksheet data is missing. Use the provided template.');
            }
            $local = (int) $info['local'];
            if (substr($archive, $local, 4) !== "PK\x03\x04" || $local + 30 > strlen($archive)) {
                throw new DomainException('The Excel worksheet data is invalid.');
            }
            $header = unpack('vnameLen/vextraLen', substr($archive, $local + 26, 4));
            $dataOffset = $local + 30 + $header['nameLen'] + $header['extraLen'];
            $compressed = substr($archive, $dataOffset, $info['compressed']);
            $data = match ((int) $info['method']) {
                0 => $compressed,
                8 => gzinflate($compressed),
                default => false,
            };
            if (! is_string($data) || strlen($data) !== (int) $info['size']) {
                throw new DomainException('The Excel worksheet uses unsupported compression or is damaged.');
            }
            return $data;
        };

        $workbook = self::parseXml($readEntry('xl/workbook.xml'));
        $rels = self::parseXml($readEntry('xl/_rels/workbook.xml.rels'));
        $workbook->registerXPathNamespace('m', self::MAIN_NS);
        $workbook->registerXPathNamespace('r', self::REL_NS);
        $sheetNodes = $workbook->xpath('/m:workbook/m:sheets/m:sheet');
        $sheetNode = $sheetNodes[0] ?? null;
        if (! $sheetNode instanceof \SimpleXMLElement) {
            throw new DomainException('The workbook has no worksheet.');
        }
        $relationId = (string) $sheetNode->attributes(self::REL_NS)['id'];
        $rels->registerXPathNamespace('p', self::PACKAGE_REL_NS);
        $target = '';
        foreach ($rels->xpath('/p:Relationships/p:Relationship') ?: [] as $relation) {
            if ((string) $relation['Id'] === $relationId) {
                $target = (string) $relation['Target'];
                break;
            }
        }
        $worksheet = ltrim($target, '/');
        if (! str_starts_with($worksheet, 'xl/')) {
            $worksheet = 'xl/' . $worksheet;
        }
        if (! preg_match('#^xl/worksheets/[A-Za-z0-9_.-]+\.xml$#D', $worksheet)) {
            throw new DomainException('The first worksheet could not be read.');
        }
        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $shared = self::parseXml($readEntry('xl/sharedStrings.xml'));
            $shared->registerXPathNamespace('m', self::MAIN_NS);
            foreach ($shared->xpath('/m:sst/m:si') ?: [] as $item) {
                $sharedStrings[] = self::textNodes($item, self::MAIN_NS);
            }
        }
        $sheet = self::parseXml($readEntry($worksheet));
        $sheet->registerXPathNamespace('m', self::MAIN_NS);
        $rows = [];
        foreach ($sheet->xpath('/m:worksheet/m:sheetData/m:row') ?: [] as $row) {
            if (count($rows) > 10000) {
                throw new DomainException('Upload no more than 10,000 subject rows at a time.');
            }
            $values = [];
            foreach ($row->children(self::MAIN_NS)->c ?? [] as $cell) {
                $reference = (string) $cell['r'];
                if (! preg_match('/^([A-Z]+)/i', $reference, $matches)) {
                    continue;
                }
                $column = self::columnIndex(strtoupper($matches[1]));
                $type = (string) $cell['t'];
                $cellChildren = $cell->children(self::MAIN_NS);
                $value = '';
                if ($type === 'inlineStr') {
                    $value = self::textNodes($cellChildren->is ?? $cell, self::MAIN_NS);
                } elseif (isset($cellChildren->v)) {
                    $value = trim((string) $cellChildren->v);
                    if ($type === 's') {
                        $value = $sharedStrings[(int) $value] ?? '';
                    } elseif ($type === 'b') {
                        $value = $value === '1' ? 'TRUE' : 'FALSE';
                    }
                }
                $values[$column - 1] = $value;
            }
            if ($values !== []) {
                ksort($values);
                $rows[] = array_map(static fn ($value) => trim((string) $value), array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values));
            } else {
                $rows[] = [];
            }
        }
        return $rows;
    }

    private static function parseXml(string $source): \SimpleXMLElement
    {
        $xml = simplexml_load_string($source, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if (! $xml instanceof \SimpleXMLElement) {
            throw new DomainException('The Excel workbook contains invalid XML.');
        }
        return $xml;
    }

    private static function textNodes(\SimpleXMLElement $node, string $namespace): string
    {
        $text = '';
        foreach ($node->children($namespace) as $name => $child) {
            if ($name === 't') {
                $text .= (string) $child;
            } else {
                $text .= self::textNodes($child, $namespace);
            }
        }
        return trim($text);
    }

    private static function zip(array $files): string
    {
        $local = '';
        $central = '';
        $offset = 0;
        foreach ($files as $name => $content) {
            $compressed = gzdeflate($content, 6);
            if (! is_string($compressed)) {
                throw new DomainException('The Excel template could not be created.');
            }
            $crc = crc32($content);
            $nameLength = strlen($name);
            $localHeader = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 8, 0, 0, $crc, strlen($compressed), strlen($content), $nameLength, 0);
            $local .= $localHeader . $name . $compressed;
            $centralHeader = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, 0, 0, $crc, strlen($compressed), strlen($content), $nameLength, 0, 0, 0, 0, 0, $offset);
            $central .= $centralHeader . $name;
            $offset += strlen($localHeader) + $nameLength + strlen($compressed);
        }
        $count = count($files);
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), strlen($local), 0);
        return $local . $central . $end;
    }

    private static function columnName(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26);
        }
        return $name;
    }

    private static function columnIndex(string $name): int
    {
        $index = 0;
        foreach (str_split($name) as $character) {
            $index = $index * 26 + ord($character) - 64;
        }
        return $index;
    }

    private static function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
