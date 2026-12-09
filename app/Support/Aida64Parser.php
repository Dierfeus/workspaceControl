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
        $text = self::decode($raw);
        $all = self::rows($text);
        // Основные поля берем из раздела «Summary» (в шапке отчета ОС указана с номером сборки).
        $rows = self::rows(self::summary($text)) ?: $all;

        $first = function (array $keys) use ($rows) {
            foreach ($rows as $row) {
                if (in_array($row[0], $keys, true)) {
                    return $row[1];
                }
            }

            return null;
        };
        $unique = fn (array $keys): array => array_values(array_unique(array_map(
            fn ($value) => self::squash($value),
            array_column(array_filter($rows, fn ($row) => in_array($row[0], $keys, true)), 1)
        )));

        // Модули памяти: строки «DIMM3: ...» (без повторов), иначе «Module Size» из раздела SPD.
        $modules = [];
        foreach ($all as [$key, $value]) {
            if (preg_match('/^(dimm\s*\d+|модуль памяти\s*\d*)$/u', $key) && self::megabytes($value) !== null) {
                $modules[mb_strtoupper($key)] ??= ['label' => mb_strtoupper($key) . ': ' . self::squash(preg_replace('/\s+\(.*$/u', '', $value)), 'mb' => self::megabytes($value)];
            }
        }
        if ($modules === []) {
            foreach ($all as $i => [$key, $value]) {
                if (in_array($key, ['module size', 'размер модуля'], true) && self::megabytes($value) !== null) {
                    $modules["SPD{$i}"] = ['label' => 'Модуль: ' . self::squash(preg_replace('/\s+\(.*$/u', '', $value)), 'mb' => self::megabytes($value)];
                }
            }
        }
        $moduleMb = array_sum(array_column($modules, 'mb'));

        if ($moduleMb > 0) {
            $ramGb = (int) round($moduleMb / 1024);
        } else {
            $available = self::megabytes((string) $first(['system memory', 'системная память', 'total memory', 'физическая память']));
            $ramGb = $available ? self::roundUp($available / 1024) : null;
        }

        $board = $first(['motherboard name', 'название системной платы', 'системная плата', 'motherboard']);
        $cpu = $first(['cpu type', 'тип цп', 'cpu name', 'название цп']);

        $result = [
            'name' => $first(['computer name', 'имя компьютера', 'имя узла']),
            'manufacturer' => $first(['dmi system manufacturer', 'system manufacturer', 'производитель системы']),
            'model' => $first(['dmi system product', 'system product name', 'system model', 'модель системы']),
            // «MSI B550M Pro-VDH WiFi (MS-7C95)  (2 PCI-E x1, 4 DDR4 DIMM, ...)» → без перечня возможностей платы
            'motherboard' => $board ? self::squash(preg_replace('/\s{2,}\(.*$/u', '', $board)) : null,
            // «HexaCore AMD Ryzen 5 5600G, 4376 MHz (44.5 x 98)» → без текущей частоты и множителя
            'cpu' => $cpu ? self::squash(preg_replace('/,\s*\d+\s*MHz.*$/iu', '', $cpu)) : null,
            'ram_gb' => $ramGb,
            'ram_modules' => implode("\n", array_column($modules, 'label')) ?: null,
            'gpu' => implode('; ', $unique(['video adapter', 'видеоадаптер', 'графический процессор', 'gpu'])) ?: null,
            'storage' => implode("\n", $unique(['disk drive', 'дисковый накопитель', 'накопитель'])) ?: null,
            'os' => $first(['operating system', 'операционная система', 'os name']),
        ];

        return array_filter($result, fn ($value) => $value !== null && $value !== '');
    }

    /** Текст раздела «Summary» / «Сводная информация» (пустая строка, если раздела нет). */
    private static function summary(string $text): string
    {
        return preg_match('/^-+\[ (?:Summary|Сводная информация) \]-+\R(.*?)(?=^-+\[ )/msu', $text, $m) ? $m[1] : '';
    }

    private static function squash(string $value): string
    {
        return trim(preg_replace('/\s{2,}/u', ' ', $value));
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
