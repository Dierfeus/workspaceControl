<?php

namespace App\Support;

class Aida64parserVersion2
{
    public static function parse(string $raw): array
    {
        $text = self::toUtf8($raw);

        // Ключ в отчёте => поле Computer::FIELDS
        $keys = [
            'Имя компьютера'           => 'name',
            'Производитель системы'    => 'manufacturer',
            'Модель системы'           => 'model',
            'Название системной платы' => 'motherboard',
            'Тип ЦП'                   => 'cpu',
            'Операционная система'     => 'os',
            'Системная память'         => 'ram_gb',
            'Видеоадаптер'             => 'gpu',
            'Дисковый накопитель'      => 'storage',
            // 'Инвентарный номер' в AIDA64 нет — заполняется вручную
        ];

        $result = [];
        $modules = [];
        $gpus = [];
        $disks = [];

        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // Модули памяти: «Модуль памяти 1 ...», «Модуль памяти 2 ...»
            if (preg_match('/^Модуль памяти\s*\d*\s+(.+)$/u', $line, $m)) {
                $modules[] = trim($m[1]);
                continue;
            }
            // Видеоадаптеры: может быть несколько
            if (str_starts_with($line, 'Видеоадаптер')) {
                $gpus[] = trim(substr($line, strlen('Видеоадаптер')));
                continue;
            }
            // Накопители: может быть несколько
            if (str_starts_with($line, 'Дисковый накопитель')) {
                $disks[] = trim(substr($line, strlen('Дисковый накопитель')));
                continue;
            }

            foreach ($keys as $needle => $field) {
                if (str_starts_with($line, $needle)) {
                    $result[$field] ??= trim(substr($line, strlen($needle)));
                    break;
                }
            }
        }

        // Списки — многострочные / через разделитель, как в сложном классе
        if ($modules !== []) {
            $result['ram_modules'] = implode("\n", array_unique($modules));
        }
        if ($gpus !== []) {
            $result['gpu'] = implode('; ', array_unique($gpus));
        }
        if ($disks !== []) {
            $result['storage'] = implode("\n", array_unique($disks));
        }

        // Постобработка: те же правила, что были в сложном классе
        if (isset($result['motherboard'])) {
            $result['motherboard'] = trim(preg_replace('/\s{2,}\(.*$/u', '', $result['motherboard']));
        }
        if (isset($result['cpu'])) {
            $result['cpu'] = trim(preg_replace('/,\s*\d+\s*MHz.*$/iu', '', $result['cpu']));
        }
        if (isset($result['ram_gb'])) {
            $result['ram_gb'] = self::megabytesToGb($result['ram_gb']);
        }

        return array_filter($result, fn($v) => $v !== null && $v !== '');
    }

    private static function toUtf8(string $s): string
    {
        if (mb_check_encoding($s, 'UTF-8')) {
            return $s;
        }
        return mb_convert_encoding($s, 'UTF-8', 'Windows-1251');
    }

    private static function megabytesToGb(string $text): ?int
    {
        if (!preg_match('/(\d+(?:[.,]\d+)?)\s*(ТБ|TB|ГБ|GB|МБ|MB)/iu', $text, $m)) {
            return null;
        }
        $n = (float) str_replace(',', '.', $m[1]);
        $mb = match (mb_strtoupper($m[2])) {
            'ТБ', 'TB' => $n * 1024 * 1024,
            'ГБ', 'GB' => $n * 1024,
            default    => $n,
        };
        return (int) round($mb / 1024);
    }
}