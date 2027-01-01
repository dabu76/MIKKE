<?php

namespace Tests\Support;

/** テスト用の PNG を作る（GD がない環境でも動くよう、自前で組み立てる）。 */
final class TestImage
{
    public static function png(int $width = 300, int $height = 200): string
    {
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $row = "\0".str_repeat("\xC0\x80\x40", $width);
        $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IDAT', gzcompress(str_repeat($row, $height))).$chunk('IEND', '');
    }
}
