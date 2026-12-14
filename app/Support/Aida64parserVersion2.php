<?php

namespace App\Support;

class Aida64parserVersion2
{
    public static function parse(string $raw): array
    {
        $text = self::toUtf8($raw);

        // Названия строк в русском и английском отчёте AIDA64.
        $keys = [
            'Имя компьютера'           => 'name',
            'Computer Name'            => 'name',
            'Производитель системы'    => 'manufacturer',
            'System Manufacturer'      => 'manufacturer',
            'Модель системы'           => 'model',
            'System Model'             => 'model',
            'Название системной платы' => 'motherboard',
            'Системная плата'          => 'motherboard',
            'Motherboard Name'         => 'motherboard',
            'Тип ЦП'                   => 'cpu',
            'CPU Type'                 => 'cpu',
            'Операционная система'     => 'os',
            'Operating System'         => 'os',
            'Системная память'         => 'ram_gb',
            'System Memory'            => 'ram_gb',
        ];
        $gpuNames  = ['Видеоадаптер', 'Video Adapter'];
        $diskNames = ['Дисковый накопитель', 'Disk Drive'];

        $result = [];
        $modules = [];
        $gpus = [];
        $disks = [];

        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);
            // Пустые строки и заголовки разделов («Компьютер:», «Computer:») пропускаем.
            if ($line === '' || str_ends_with($line, ':')) {
                continue;
            }

            if (preg_match('/^(?:Модуль памяти|Memory Module)\s*\d*\s+(.+)$/u', $line, $m)) {
                $modules[] = trim($m[1]);
                continue;
            }
            foreach ($gpuNames as $name) {
                if (str_starts_with($line, $name)) {
                    $gpus[] = trim(substr($line, strlen($name)));
                    continue 2;
                }
            }
            foreach ($diskNames as $name) {
                if (str_starts_with($line, $name)) {
                    $disks[] = trim(substr($line, strlen($name)));
                    continue 2;
                }
            }

            foreach ($keys as $needle => $field) {
                if (str_starts_with($line, $needle)) {
                    $result[$field] ??= trim(substr($line, strlen($needle)));
                    break;
                }
            }
        }

        if ($modules !== []) {
            $result['ram_modules'] = implode("\n", array_unique($modules));
        }
        if ($gpus !== []) {
            $result['gpu'] = implode('; ', array_unique($gpus));
        }
        if ($disks !== []) {
            $result['storage'] = implode("\n", array_unique($disks));
        }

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