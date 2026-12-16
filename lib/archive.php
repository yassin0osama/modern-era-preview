<?php
declare(strict_types=1);

function archive_dos_time(int $timestamp): array
{
    $d = getdate($timestamp > 0 ? $timestamp : time());
    $year = max(1980, (int)$d['year']);
    $dosTime = (($d['hours'] & 0x1f) << 11) | (($d['minutes'] & 0x3f) << 5) | ((int)($d['seconds'] / 2) & 0x1f);
    $dosDate = ((($year - 1980) & 0x7f) << 9) | (($d['mon'] & 0x0f) << 5) | ($d['mday'] & 0x1f);
    return [$dosTime, $dosDate];
}

function archive_collect_files(string $root, array $excludePrefixes = []): array
{
    $root = rtrim($root, DIRECTORY_SEPARATOR);
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($iterator as $info) {
        if (!$info->isFile() || $info->isLink()) continue;
        $abs = $info->getPathname();
        $rel = ltrim(str_replace('\\', '/', substr($abs, strlen($root))), '/');
        $skip = false;
        foreach ($excludePrefixes as $prefix) {
            $prefix = trim(str_replace('\\', '/', $prefix), '/');
            if ($prefix !== '' && ($rel === $prefix || str_starts_with($rel, $prefix . '/'))) { $skip = true; break; }
        }
        if (!$skip) $files[] = ['abs'=>$abs,'rel'=>$rel,'mtime'=>(int)$info->getMTime()];
    }
    return $files;
}

/** Create a standards-compatible ZIP using STORE mode, avoiding a ZipArchive dependency. */
function archive_create_zip(string $root, array $excludePrefixes = []): string
{
    $files = archive_collect_files($root, $excludePrefixes);
    $tmp = tempnam(sys_get_temp_dir(), 'nasaq_zip_');
    if ($tmp === false) throw new RuntimeException('تعذر إنشاء ملف ZIP مؤقت.');
    $fh = fopen($tmp, 'w+b');
    if (!$fh) { @unlink($tmp); throw new RuntimeException('تعذر فتح ملف ZIP المؤقت.'); }

    $central = [];
    try {
        foreach ($files as $file) {
            $data = file_get_contents($file['abs']);
            if ($data === false) throw new RuntimeException('تعذر قراءة أحد ملفات الموقع أثناء إنشاء ZIP.');
            $name = str_replace('\\', '/', $file['rel']);
            $nameBytes = $name;
            $crc = crc32($data);
            $size = strlen($data);
            [$dosTime, $dosDate] = archive_dos_time((int)$file['mtime']);
            $offset = ftell($fh);
            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($nameBytes), 0);
            fwrite($fh, $local . $nameBytes . $data);
            $central[] = compact('nameBytes','crc','size','dosTime','dosDate','offset');
        }
        $centralOffset = ftell($fh);
        foreach ($central as $entry) {
            $header = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $entry['dosTime'], $entry['dosDate'], $entry['crc'], $entry['size'], $entry['size'], strlen($entry['nameBytes']), 0, 0, 0, 0, 0, $entry['offset']);
            fwrite($fh, $header . $entry['nameBytes']);
        }
        $centralSize = ftell($fh) - $centralOffset;
        $count = count($central);
        fwrite($fh, pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $centralSize, $centralOffset, 0));
    } finally {
        fclose($fh);
    }
    return $tmp;
}
