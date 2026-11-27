<?php

namespace Tests\Support;

final class Png
{
    public static function make(int $width, int $height): string
    {
        $row = "\x00".str_repeat("\x00\x00\x00", $width);
        $raw = str_repeat($row, $height);
        $compressed = gzcompress($raw, 9);

        return "\x89PNG\r\n\x1a\n"
            .self::chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .self::chunk('IDAT', $compressed)
            .self::chunk('IEND', '');
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
