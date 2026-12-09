<?php

namespace App\Support;

/**
 * Разбор текстового (или CSV) отчета AIDA64 в поля компьютера.
 * Формат отчетов у разных версий отличается, поэтому разбор «мягкий»:
 * результат показывается на странице предпросмотра, где его можно поправить.
 */
class Aida64Parser
{
    /** Стандартные объемы ОЗУ, ГБ: «доступные» 7100 МБ округляются до физических 8 ГБ. */
    private const RAM_SIZES = [1, 2, 3, 4, 6, 8, 12, 16, 24, 32, 48, 64, 96, 128, 192, 256, 512, 1024];

    public static function parse(string $raw): array
    {
        $rows = self::rows(self::decode($raw));

        $first = function (array $keys) use ($rows) {
            foreach ($rows as $row) {
                if (in_array($row[0], $keys, true)) {
                    return $row[1];
                }
            }

            return null;
        };
        $all = fn (array $keys): array => array_values(array_unique(array_column(
            array_filter($rows, fn ($row) => in_array($row[0], $keys, true)), 1
        )));

        $modules = array_values(array_filter($rows, fn ($row) => preg_match('/^(dimm\s*\d*|модуль памяти|memory module|слот dimm)/u', $row[0])
            && self::megabytes($row[1]) !== null));
        $moduleMb = array_sum(array_map(fn ($row) => self::megabytes($row[1]), $modules));

        if ($moduleMb > 0) {
            $ramGb = (int) round($moduleMb / 1024);
        } else {
            $available = self::megabytes((string) $first(['системная память', 'total memory', 'физическая память']));
            $ramGb = $available ? self::roundUp($available / 1024) : null;
        }

        $result = [
            'name' => $first(['имя компьютера', 'computer name', 'имя узла']),
            'manufacturer' => $first(['производитель системы', 'system manufacturer', 'производитель']),
            'model' => $first(['модель системы', 'system product name', 'system model', 'модель']),
            'motherboard' => $first(['системная плата', 'motherboard', 'название системной платы', 'motherboard name']),
            'cpu' => $first(['тип цп', 'cpu type', 'название цп', 'cpu name']),
            'ram_gb' => $ramGb,
            'ram_modules' => implode("\n", array_map(fn ($row) => mb_strtoupper($row[0]) . ": {$row[1]}", $modules)) ?: null,
            'gpu' => implode('; ', $all(['видеоадаптер', 'video adapter', 'графический процессор', 'gpu'])) ?: null,
            'storage' => implode("\n", $all(['дисковый накопитель', 'disk drive', 'накопитель'])) ?: null,
            'os' => $first(['операционная система', 'operating system', 'os name']),
        ];

        return array_filter($result, fn ($value) => $value !== null && $value !== '');
    }

    /** Определяет кодировку: UTF-16 (BOM), UTF-8 или Windows-1251. */
    private static function decode(string $raw): string
    {
        if (str_starts_with($raw, "\xFF\xFE")) {
            return mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        }
        if (str_starts_with($raw, "\xFE\xFF")) {
            return mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        }
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        return mb_check_encoding($raw, 'UTF-8') ? $raw : mb_convert_encoding($raw, 'UTF-8', 'Windows-1251');
    }

    /** Строки «ключ — значение»; ключ приводится к нижнему регистру. */
    private static function rows(string $text): array
    {
        $rows = [];

        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim(str_replace("\t", '  ', $line));
            if ($line === '' || mb_strlen($line) > 400) {
                continue;
            }

            if (preg_match('/^"?([^;"]{2,60})"?;"?(.+?)"?$/u', $line, $m) && ! preg_match('/\s{2,}/u', $line)) {
                $key = $m[1];
                $value = $m[2];
            } elseif (preg_match('/^(.{2,60}?)\s*(?:\.{2,}|\s{2,}|:\s)\s*(\S.*)$/u', $line, $m)) {
                $key = $m[1];
                $value = $m[2];
            } else {
                continue;
            }

            $key = mb_strtolower(trim($key, " \t:.-+*"));
            $value = trim($value, " \t\"");

            if ($key !== '' && $value !== '') {
                $rows[] = [$key, $value];
            }
        }

        return $rows;
    }

    /** Размер из строки вида «8 ГБ», «8192 MB» в мегабайтах. */
    private static function megabytes(string $text): ?float
    {
        if (! preg_match('/(\d+(?:[.,]\d+)?)\s*(ТБ|TB|ГБ|GB|МБ|MB)\b/iu', $text, $m)) {
            return null;
        }

        $number = (float) str_replace(',', '.', $m[1]);

        return match (mb_strtoupper($m[2])) {
            'ТБ', 'TB' => $number * 1024 * 1024,
            'ГБ', 'GB' => $number * 1024,
            default => $number,
        };
    }

    private static function roundUp(float $gb): int
    {
        foreach (self::RAM_SIZES as $size) {
            if ($size >= $gb - 0.01) {
                return $size;
            }
        }

        return (int) ceil($gb);
    }
}
