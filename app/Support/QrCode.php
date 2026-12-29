<?php

namespace App\Support;

use InvalidArgumentException;

/** Draws a QR code (ISO 18004, bytes, error correction L) as an SVG picture, for texts up to 520 bytes. */
class QrCode
{
    /** By version: error correction bytes in a block, and the number of blocks. */
    private const BLOCKS = [1 => [7, 1], [10, 1], [15, 1], [20, 1], [26, 1], [18, 2], [20, 2], [24, 2], [30, 2], [18, 4], [20, 4], [24, 4], [26, 4], [30, 4], [22, 6]];

    private const FORMAT_L = 1;

    /** @var list<list<bool>> by row and column; true is dark */
    private array $dark;

    /** @var list<list<bool>> modules that are not data */
    private array $fixed;

    private int $size;

    private function __construct(private int $version)
    {
        $this->size = 17 + 4 * $version;
        $this->dark = $this->fixed = array_fill(0, $this->size, array_fill(0, $this->size, false));
    }

    /** For the src of an image. */
    public static function dataUri(string $text): string
    {
        $path = '';
        $modules = self::modules($text);
        foreach ($modules as $y => $row) {
            foreach (array_keys($row, true, true) as $x) {
                $path .= 'M'.($x + 2).' '.($y + 2).'h1v1h-1z';
            }
        }
        $side = count($modules) + 4;

        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$side.' '.$side.'" width="'.($side * 8).'" height="'.($side * 8).'" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h'.$side.'v'.$side.'H0z"/><path d="'.$path.'"/></svg>');
    }

    /** @return list<list<bool>> */
    public static function modules(string $text): array
    {
        foreach (self::BLOCKS as $version => [$ecc, $blocks]) {
            $capacity = intdiv(self::rawModules($version), 8) - $ecc * $blocks;
            if (strlen($text) + ($version < 10 ? 2 : 3) <= $capacity) {
                $qr = new self($version);
                $qr->drawFixed();
                $qr->drawData(self::withCorrection(self::dataBytes($text, $version, $capacity), $version));

                return $qr->bestMask();
            }
        }
        throw new InvalidArgumentException('This text is too long for a QR code.');
    }

    /** Modules left for data and error correction. */
    private static function rawModules(int $version): int
    {
        $count = (16 * $version + 128) * $version + 64;
        if ($version >= 2) {
            $align = intdiv($version, 7) + 2;
            $count -= (25 * $align - 10) * $align - 55;
            if ($version >= 7) {
                $count -= 36;
            }
        }

        return $count;
    }

    /** @return list<int> */
    private static function dataBytes(string $text, int $version, int $capacity): array
    {
        $bits = '0100'.str_pad(decbin(strlen($text)), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (unpack('C*', $text) ?: [] as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }
        $bytes = array_map(bindec(...), str_split($bits.'0000', 8));
        for ($i = 0; count($bytes) < $capacity; $i++) {
            $bytes[] = $i % 2 ? 0x11 : 0xEC;
        }

        return $bytes;
    }

    /**
     * Splits the data in blocks, adds Reed-Solomon bytes to each and mixes them.
     *
     * @param  list<int>  $data
     * @return list<int>
     */
    private static function withCorrection(array $data, int $version): array
    {
        [$ecc, $count] = self::BLOCKS[$version];
        $short = $count - count($data) % $count;
        $length = intdiv(count($data), $count);

        $divisor = [...array_fill(0, $ecc - 1, 0), 1];
        for ($i = 0, $root = 1; $i < $ecc; $i++, $root = self::multiply($root, 2)) {
            foreach ($divisor as $j => $value) {
                $divisor[$j] = self::multiply($value, $root) ^ ($divisor[$j + 1] ?? 0);
            }
        }

        [$blocks, $corrections] = [[], []];
        for ($i = 0, $from = 0; $i < $count; $i++) {
            $blocks[] = $block = array_slice($data, $from, $length + ($i < $short ? 0 : 1));
            $from += count($block);
            $rest = array_fill(0, $ecc, 0);
            foreach ($block as $byte) {
                $factor = $byte ^ array_shift($rest);
                $rest[] = 0;
                foreach ($divisor as $j => $value) {
                    $rest[$j] ^= self::multiply($value, $factor);
                }
            }
            $corrections[] = $rest;
        }

        $mixed = [];
        foreach ([[$blocks, $length + 1], [$corrections, $ecc]] as [$parts, $longest]) {
            for ($i = 0; $i < $longest; $i++) {
                foreach ($parts as $part) {
                    if (isset($part[$i])) {
                        $mixed[] = $part[$i];
                    }
                }
            }
        }

        return $mixed;
    }

    /** In the field GF(2^8/0x11D). */
    private static function multiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private function set(int $x, int $y, bool $isDark): void
    {
        $this->dark[$y][$x] = $isDark;
        $this->fixed[$y][$x] = true;
    }

    private function drawFixed(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$this->size - 4, 3], [3, $this->size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    [$x, $y, $ring] = [$cx + $dx, $cy + $dy, max(abs($dx), abs($dy))];
                    if ($x >= 0 && $x < $this->size && $y >= 0 && $y < $this->size) {
                        $this->set($x, $y, $ring !== 2 && $ring !== 4);
                    }
                }
            }
        }
        $places = $this->alignments();
        $last = count($places) - 1;
        foreach ($places as $i => $cx) {
            foreach ($places as $j => $cy) {
                if (in_array([$i, $j], [[0, 0], [0, $last], [$last, 0]], true)) {
                    continue; // a finder is there
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->drawFormat(0); // keeps its place free
        if ($this->version >= 7) {
            for ($i = 0, $rest = $this->version; $i < 12; $i++) {
                $rest = ($rest << 1) ^ (($rest >> 11) * 0x1F25);
            }
            $bits = $this->version << 12 | $rest;
            for ($i = 0; $i < 18; $i++) {
                [$a, $b, $bit] = [$this->size - 11 + $i % 3, intdiv($i, 3), (bool) ($bits >> $i & 1)];
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    /** @return list<int> */
    private function alignments(): array
    {
        if ($this->version === 1) {
            return [];
        }
        $count = intdiv($this->version, 7) + 2;
        $step = intdiv($this->version * 4 + $count * 2 + 1, $count * 2 - 2) * 2;
        $places = [6];
        for ($i = $count - 2; $i >= 0; $i--) {
            $places[] = $this->size - 7 - $i * $step;
        }

        return $places;
    }

    private function drawFormat(int $mask): void
    {
        $data = self::FORMAT_L << 3 | $mask;
        for ($i = 0, $rest = $data; $i < 10; $i++) {
            $rest = ($rest << 1) ^ (($rest >> 9) * 0x537);
        }
        $bits = ($data << 10 | $rest) ^ 0x5412;
        $bit = fn (int $i): bool => (bool) ($bits >> $i & 1);
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($this->size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $this->size - 15 + $i, $bit($i));
        }
        $this->set(8, $this->size - 8, true);
    }

    /** @param  list<int>  $bytes in a zigzag from the bottom right */
    private function drawData(array $bytes): void
    {
        $i = 0;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $this->size; $step++) {
                $y = ($right + 1 & 2) === 0 ? $this->size - 1 - $step : $step;
                foreach ([$right, $right - 1] as $x) {
                    if (! $this->fixed[$y][$x] && $i < count($bytes) * 8) {
                        $this->dark[$y][$x] = (bool) ($bytes[$i >> 3] >> (7 - ($i & 7)) & 1);
                        $i++;
                    }
                }
            }
        }
    }

    /** @return list<list<bool>> with the mask that has the fewest long runs and squares, which cameras read best */
    private function bestMask(): array
    {
        [$best, $lowest, $plain] = [[], PHP_INT_MAX, $this->dark];
        for ($mask = 0; $mask < 8; $mask++) {
            $this->dark = $plain;
            foreach ($this->fixed as $y => $row) {
                foreach ($row as $x => $isFixed) {
                    $this->dark[$y][$x] = $this->dark[$y][$x] !== (! $isFixed && self::isFlipped($mask, $x, $y));
                }
            }
            $this->drawFormat($mask);
            $penalty = $this->penalty();
            if ($penalty < $lowest) {
                [$best, $lowest] = [$this->dark, $penalty];
            }
        }

        return $best;
    }

    private static function isFlipped(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => ($x + $y) % 2,
            1 => $y % 2,
            2 => $x % 3,
            3 => ($x + $y) % 3,
            4 => (intdiv($x, 3) + intdiv($y, 2)) % 2,
            5 => $x * $y % 2 + $x * $y % 3,
            6 => ($x * $y % 2 + $x * $y % 3) % 2,
            7 => (($x + $y) % 2 + $x * $y % 3) % 2,
        } === 0;
    }

    private function penalty(): int
    {
        $lines = fn (array $modules) => array_map(fn (array $line) => implode('', array_map(intval(...), $line)), $modules);
        [$rows, $columns] = [$lines($this->dark), $lines(array_map(null, ...$this->dark))];
        $penalty = 0;
        foreach ([...$rows, ...$columns] as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            $penalty += array_sum(array_map(fn (string $run) => strlen($run) - 2, $runs[0]));
            $penalty += 40 * (preg_match_all('/(?=00001011101|10111010000)/', $line)); // looks like a finder
        }
        for ($y = 1; $y < $this->size; $y++) {
            for ($x = 1; $x < $this->size; $x++) {
                $dark = $this->dark[$y][$x];
                $penalty += $dark === $this->dark[$y - 1][$x] && $dark === $this->dark[$y][$x - 1] && $dark === $this->dark[$y - 1][$x - 1] ? 3 : 0;
            }
        }
        $share = substr_count(implode('', $rows), '1') / $this->size ** 2;

        return $penalty + 10 * (int) floor(abs($share - 0.5) * 20);
    }
}
