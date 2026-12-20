<?php

namespace App\Support;

use InvalidArgumentException;

/** WGS84（SRID 4326）の1点。PostGISの並び（経度, 緯度）との取り違えを防ぐための値オブジェクト。 */
final readonly class GeoPoint
{
    public function __construct(public float $latitude, public float $longitude)
    {
        if (abs($latitude) > 90 || abs($longitude) > 180) {
            throw new InvalidArgumentException('Coordinates are out of range.');
        }
    }

    public function toEwkt(): string
    {
        return sprintf('SRID=4326;POINT(%.8F %.8F)', $this->longitude, $this->latitude);
    }

    /** PostGISが返す16進EWKB、または保存直後のモデルが持つEWKTを読む。 */
    public static function parse(string $value): self
    {
        if (preg_match('/^SRID=4326;POINT\((\S+) (\S+)\)$/', $value, $m)) {
            return new self((float) $m[2], (float) $m[1]);
        }

        $binary = ctype_xdigit($value) && strlen($value) === 50 ? hex2bin($value) : false;

        if ($binary === false) {
            throw new InvalidArgumentException('Unsupported geography value.');
        }

        $little = ord($binary[0]) === 1;
        $header = unpack($little ? 'Vtype/Vsrid' : 'Ntype/Nsrid', $binary, 1);

        if ($header['type'] !== 0x20000001 || $header['srid'] !== 4326) {
            throw new InvalidArgumentException('Only SRID 4326 points are supported.');
        }

        $xy = unpack($little ? 'ex/ey' : 'Ex/Ey', $binary, 9);

        return new self($xy['y'], $xy['x']);
    }
}
