<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Self-contained QR code encoder (byte mode, EC level M, versions 1-15).
 *
 * No external services, no third-party libraries, no host dependencies.
 * Produces an SVG image, which renders crisply at any size and needs no GD.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2026 LMS Hosting Services
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_lmslabs2fa;

/**
 * Minimal, dependency-free QR code generator.
 */
class qrencoder {
    /** @var array Error-correction level M block structure: [ecperblock, g1blocks, g1data, g2blocks, g2data]. */
    private static $ecblocks = [
        1  => [10, 1, 16, 0, 0],
        2  => [16, 1, 28, 0, 0],
        3  => [26, 1, 44, 0, 0],
        4  => [18, 2, 32, 0, 0],
        5  => [24, 2, 43, 0, 0],
        6  => [16, 4, 27, 0, 0],
        7  => [18, 4, 31, 0, 0],
        8  => [22, 2, 38, 2, 39],
        9  => [22, 3, 36, 2, 37],
        10 => [26, 4, 43, 1, 44],
        11 => [30, 1, 50, 4, 51],
        12 => [22, 6, 36, 2, 37],
        13 => [22, 8, 37, 1, 38],
        14 => [24, 4, 40, 5, 41],
        15 => [24, 5, 41, 5, 42],
    ];

    /** @var array Alignment pattern centre coordinates per version. */
    private static $alignment = [
        1  => [],
        2  => [6, 18],
        3  => [6, 22],
        4  => [6, 26],
        5  => [6, 30],
        6  => [6, 34],
        7  => [6, 22, 38],
        8  => [6, 24, 42],
        9  => [6, 26, 46],
        10 => [6, 28, 50],
        11 => [6, 30, 54],
        12 => [6, 32, 58],
        13 => [6, 34, 62],
        14 => [6, 26, 46, 66],
        15 => [6, 26, 48, 70],
    ];

    /** @var array|null GF(256) exponent table. */
    private static $gfexp = null;

    /** @var array|null GF(256) log table. */
    private static $gflog = null;

    /**
     * Encode data as a QR code and return it as an SVG string.
     *
     * @param string $data  The data to encode (UTF-8 / ASCII bytes).
     * @param int    $size  Target image size in pixels.
     * @param int    $quiet Quiet-zone width in modules (4 is the spec minimum).
     * @return string|null SVG markup, or null if the data is too long to encode.
     */
    public static function svg(string $data, int $size = 220, int $quiet = 4): ?string {
        $matrix = self::matrix($data);
        if ($matrix === null) {
            return null;
        }

        $count = count($matrix) + ($quiet * 2);
        $rects = '';
        foreach ($matrix as $y => $row) {
            $runstart = null;
            foreach ($row as $x => $dark) {
                if ($dark && $runstart === null) {
                    $runstart = $x;
                }
                if (!$dark && $runstart !== null) {
                    $rects .= '<rect x="' . ($runstart + $quiet) . '" y="' . ($y + $quiet) .
                        '" width="' . ($x - $runstart) . '" height="1"/>';
                    $runstart = null;
                }
            }
            if ($runstart !== null) {
                $rects .= '<rect x="' . ($runstart + $quiet) . '" y="' . ($y + $quiet) .
                    '" width="' . (count($row) - $runstart) . '" height="1"/>';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size .
            '" viewBox="0 0 ' . $count . ' ' . $count . '" shape-rendering="crispEdges">' .
            '<rect width="' . $count . '" height="' . $count . '" fill="#ffffff"/>' .
            '<g fill="#000000">' . $rects . '</g></svg>';
    }

    /**
     * Encode data and return it as an SVG data URI, ready for an <img src="...">.
     *
     * @param string $data  The data to encode.
     * @param int    $size  Target image size in pixels.
     * @return string|null Data URI, or null if the data is too long to encode.
     */
    public static function data_uri(string $data, int $size = 220): ?string {
        $svg = self::svg($data, $size);
        if ($svg === null) {
            return null;
        }
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Build the QR module matrix for the given data.
     *
     * @param string $data The data to encode.
     * @return array|null Array of rows, each an array of 0/1 ints, or null if too long.
     */
    public static function matrix(string $data): ?array {
        $length = strlen($data);

        // Pick the smallest version that fits, in byte mode at EC level M.
        $version = null;
        foreach (self::$ecblocks as $v => $spec) {
            $datacodewords = ($spec[1] * $spec[2]) + ($spec[3] * $spec[4]);
            $countbits = ($v <= 9) ? 8 : 16;
            // 4 mode bits + character count bits + 8 bits per data byte.
            if ((4 + $countbits + ($length * 8)) <= ($datacodewords * 8)) {
                $version = $v;
                break;
            }
        }
        if ($version === null) {
            return null;
        }

        $codewords = self::encode_codewords($data, $version);
        $final = self::interleave($codewords, $version);
        return self::place($final, $version);
    }

    /**
     * Build the padded data codeword stream for a version.
     *
     * @param string $data    Raw data bytes.
     * @param int    $version QR version.
     * @return array Data codewords (ints 0-255).
     */
    private static function encode_codewords(string $data, int $version): array {
        $spec = self::$ecblocks[$version];
        $totaldata = ($spec[1] * $spec[2]) + ($spec[3] * $spec[4]);
        $countbits = ($version <= 9) ? 8 : 16;

        // Mode indicator 0100 (byte mode), then the character count, then the data.
        $bits = '0100' . str_pad(decbin(strlen($data)), $countbits, '0', STR_PAD_LEFT);
        for ($i = 0; $i < strlen($data); $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        // Terminator: up to four zero bits.
        $capacity = $totaldata * 8;
        $bits .= str_repeat('0', min(4, $capacity - strlen($bits)));

        // Pad to a byte boundary, then alternate pad bytes 0xEC / 0x11.
        if (strlen($bits) % 8 !== 0) {
            $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
        }
        $pads = ['11101100', '00010001'];
        $p = 0;
        while (strlen($bits) < $capacity) {
            $bits .= $pads[$p % 2];
            $p++;
        }

        $codewords = [];
        foreach (str_split($bits, 8) as $byte) {
            $codewords[] = bindec($byte);
        }
        return $codewords;
    }

    /**
     * Split data into blocks, generate error-correction codewords, and interleave.
     *
     * @param array $codewords Data codewords.
     * @param int   $version   QR version.
     * @return array Final codeword sequence.
     */
    private static function interleave(array $codewords, int $version): array {
        [$ecperblock, $g1blocks, $g1data, $g2blocks, $g2data] = self::$ecblocks[$version];

        $datablocks = [];
        $ecblocks = [];
        $offset = 0;

        foreach ([[$g1blocks, $g1data], [$g2blocks, $g2data]] as $group) {
            for ($b = 0; $b < $group[0]; $b++) {
                $block = array_slice($codewords, $offset, $group[1]);
                $offset += $group[1];
                $datablocks[] = $block;
                $ecblocks[] = self::ec_codewords($block, $ecperblock);
            }
        }

        $final = [];
        $maxdata = max($g1data, $g2data);
        for ($i = 0; $i < $maxdata; $i++) {
            foreach ($datablocks as $block) {
                if (isset($block[$i])) {
                    $final[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecperblock; $i++) {
            foreach ($ecblocks as $block) {
                $final[] = $block[$i];
            }
        }
        return $final;
    }

    /**
     * Initialise the GF(256) log/exp tables (generator 0x11d).
     */
    private static function init_gf() {
        if (self::$gfexp !== null) {
            return;
        }
        self::$gfexp = array_fill(0, 512, 0);
        self::$gflog = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$gfexp[$i] = $x;
            self::$gflog[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11d;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            self::$gfexp[$i] = self::$gfexp[$i - 255];
        }
    }

    /**
     * Multiply two values in GF(256).
     *
     * @param int $a First operand.
     * @param int $b Second operand.
     * @return int Product.
     */
    private static function gf_mul(int $a, int $b): int {
        if ($a === 0 || $b === 0) {
            return 0;
        }
        return self::$gfexp[self::$gflog[$a] + self::$gflog[$b]];
    }

    /**
     * Compute Reed-Solomon error-correction codewords for a data block.
     *
     * @param array $block Data codewords.
     * @param int   $count Number of EC codewords to generate.
     * @return array EC codewords.
     */
    private static function ec_codewords(array $block, int $count): array {
        self::init_gf();

        // Build the generator polynomial.
        $gen = [1];
        for ($i = 0; $i < $count; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= self::gf_mul($coef, self::$gfexp[$i]);
            }
            $gen = $next;
        }

        $remainder = array_merge($block, array_fill(0, $count, 0));
        $datalen = count($block);
        for ($i = 0; $i < $datalen; $i++) {
            $factor = $remainder[$i];
            if ($factor === 0) {
                continue;
            }
            foreach ($gen as $j => $coef) {
                $remainder[$i + $j] ^= self::gf_mul($coef, $factor);
            }
        }
        return array_slice($remainder, $datalen, $count);
    }

    /**
     * Place function patterns and data in the matrix, and apply the best mask.
     *
     * @param array $final   Final codeword sequence.
     * @param int   $version QR version.
     * @return array Matrix of 0/1 ints.
     */
    private static function place(array $final, int $version): array {
        $size = 17 + ($version * 4);
        $matrix = array_fill(0, $size, array_fill(0, $size, 0));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // Finder patterns plus separators.
        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as $pos) {
            [$fx, $fy] = $pos;
            for ($y = -1; $y <= 7; $y++) {
                for ($x = -1; $x <= 7; $x++) {
                    $py = $fy + $y;
                    $px = $fx + $x;
                    if ($py < 0 || $py >= $size || $px < 0 || $px >= $size) {
                        continue;
                    }
                    $inring = ($x >= 0 && $x <= 6 && ($y === 0 || $y === 6))
                        || ($y >= 0 && $y <= 6 && ($x === 0 || $x === 6));
                    $incore = ($x >= 2 && $x <= 4 && $y >= 2 && $y <= 4);
                    $matrix[$py][$px] = ($inring || $incore) ? 1 : 0;
                    $reserved[$py][$px] = true;
                }
            }
        }

        // Alignment patterns (skipping those overlapping finder patterns).
        $centres = self::$alignment[$version];
        foreach ($centres as $cy) {
            foreach ($centres as $cx) {
                if (
                    ($cx === 6 && $cy === 6)
                    || ($cx === 6 && $cy === $size - 7)
                    || ($cx === $size - 7 && $cy === 6)
                ) {
                    continue;
                }
                for ($y = -2; $y <= 2; $y++) {
                    for ($x = -2; $x <= 2; $x++) {
                        $dark = (max(abs($x), abs($y)) !== 1) ? 1 : 0;
                        $matrix[$cy + $y][$cx + $x] = $dark;
                        $reserved[$cy + $y][$cx + $x] = true;
                    }
                }
            }
        }

        // Timing patterns.
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            if (!$reserved[6][$i]) {
                $matrix[6][$i] = $bit;
                $reserved[6][$i] = true;
            }
            if (!$reserved[$i][6]) {
                $matrix[$i][6] = $bit;
                $reserved[$i][6] = true;
            }
        }

        // Dark module.
        $matrix[$size - 8][8] = 1;
        $reserved[$size - 8][8] = true;

        // Reserve the format information areas.
        for ($i = 0; $i < 9; $i++) {
            if (!$reserved[8][$i]) {
                $reserved[8][$i] = true;
                $matrix[8][$i] = 0;
            }
            if (!$reserved[$i][8]) {
                $reserved[$i][8] = true;
                $matrix[$i][8] = 0;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }

        // Reserve (and fill) the version information areas for version 7 and above.
        if ($version >= 7) {
            $vbits = self::version_bits($version);
            for ($i = 0; $i < 18; $i++) {
                $bit = ($vbits >> $i) & 1;
                $row = intdiv($i, 3);
                $col = $size - 11 + ($i % 3);
                $matrix[$row][$col] = $bit;
                $reserved[$row][$col] = true;
                $matrix[$col][$row] = $bit;
                $reserved[$col][$row] = true;
            }
        }

        // Lay the codeword bits out in the zig-zag pattern.
        $bits = '';
        foreach ($final as $cw) {
            $bits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }
        $bitindex = 0;
        $bitlen = strlen($bits);
        $up = true;
        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--; // Skip the vertical timing column.
            }
            for ($i = 0; $i < $size; $i++) {
                $row = $up ? ($size - 1 - $i) : $i;
                foreach ([$col, $col - 1] as $c) {
                    if ($reserved[$row][$c]) {
                        continue;
                    }
                    $matrix[$row][$c] = ($bitindex < $bitlen) ? (int)$bits[$bitindex] : 0;
                    $bitindex++;
                }
            }
            $up = !$up;
        }

        // Try every mask and keep the one with the lowest penalty.
        $best = null;
        $bestpenalty = PHP_INT_MAX;
        $bestmask = 0;
        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::apply_mask($matrix, $reserved, $mask, $size);
            self::write_format($candidate, $mask, $size);
            $penalty = self::penalty($candidate, $size);
            if ($penalty < $bestpenalty) {
                $bestpenalty = $penalty;
                $best = $candidate;
                $bestmask = $mask;
            }
        }
        unset($bestmask);

        return $best;
    }

    /**
     * Apply a data mask to the non-reserved modules.
     *
     * @param array $matrix   Source matrix.
     * @param array $reserved Reserved-module map.
     * @param int   $mask     Mask pattern 0-7.
     * @param int   $size     Matrix size.
     * @return array Masked matrix.
     */
    private static function apply_mask(array $matrix, array $reserved, int $mask, int $size): array {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($reserved[$y][$x]) {
                    continue;
                }
                switch ($mask) {
                    case 0:
                        $flip = (($y + $x) % 2 === 0);
                        break;
                    case 1:
                        $flip = ($y % 2 === 0);
                        break;
                    case 2:
                        $flip = ($x % 3 === 0);
                        break;
                    case 3:
                        $flip = (($y + $x) % 3 === 0);
                        break;
                    case 4:
                        $flip = ((intdiv($y, 2) + intdiv($x, 3)) % 2 === 0);
                        break;
                    case 5:
                        $flip = ((($y * $x) % 2) + (($y * $x) % 3) === 0);
                        break;
                    case 6:
                        $flip = (((($y * $x) % 2) + (($y * $x) % 3)) % 2 === 0);
                        break;
                    default:
                        $flip = (((($y + $x) % 2) + (($y * $x) % 3)) % 2 === 0);
                        break;
                }
                if ($flip) {
                    $matrix[$y][$x] ^= 1;
                }
            }
        }
        return $matrix;
    }

    /**
     * Write the 15-bit format information for EC level M and the given mask.
     *
     * @param array $matrix Matrix passed by reference.
     * @param int   $mask   Mask pattern 0-7.
     * @param int   $size   Matrix size.
     */
    private static function write_format(array &$matrix, int $mask, int $size) {
        // EC level M is 0b00; combine with the mask and add BCH(15,5) error correction.
        $data = (0b00 << 3) | $mask;
        $bch = $data << 10;
        for ($i = 4; $i >= 0; $i--) {
            if ($bch & (1 << ($i + 10))) {
                $bch ^= 0x537 << $i;
            }
        }
        $format = ((($data << 10) | $bch) ^ 0x5412) & 0x7fff;

        for ($i = 0; $i < 15; $i++) {
            $bit = ($format >> $i) & 1;

            // Copy 1: around the top-left finder (column 8 downwards, then row 8 leftwards).
            if ($i < 6) {
                $matrix[$i][8] = $bit;
            } else if ($i === 6) {
                $matrix[7][8] = $bit;
            } else if ($i === 7) {
                $matrix[8][8] = $bit;
            } else if ($i === 8) {
                $matrix[8][7] = $bit;
            } else {
                $matrix[8][14 - $i] = $bit;
            }

            // Copy 2: split between the top-right and bottom-left finders.
            if ($i < 8) {
                $matrix[8][$size - 1 - $i] = $bit;
            } else {
                $matrix[$size - 15 + $i][8] = $bit;
            }
        }

        // The dark module is always set.
        $matrix[$size - 8][8] = 1;
    }

    /**
     * Compute the 18-bit version information for versions 7 and above.
     *
     * @param int $version QR version.
     * @return int Version information bits.
     */
    private static function version_bits(int $version): int {
        $bch = $version << 12;
        for ($i = 5; $i >= 0; $i--) {
            if ($bch & (1 << ($i + 12))) {
                $bch ^= 0x1f25 << $i;
            }
        }
        return ($version << 12) | $bch;
    }

    /**
     * Score a masked matrix using the four standard penalty rules.
     *
     * @param array $m    Matrix.
     * @param int   $size Matrix size.
     * @return int Penalty score.
     */
    private static function penalty(array $m, int $size): int {
        $score = 0;

        // Rule 1: runs of five or more same-coloured modules in a row or column.
        for ($i = 0; $i < $size; $i++) {
            for ($dir = 0; $dir < 2; $dir++) {
                $run = 1;
                for ($j = 1; $j < $size; $j++) {
                    $cur  = $dir ? $m[$j][$i] : $m[$i][$j];
                    $prev = $dir ? $m[$j - 1][$i] : $m[$i][$j - 1];
                    if ($cur === $prev) {
                        $run++;
                    } else {
                        if ($run >= 5) {
                            $score += 3 + ($run - 5);
                        }
                        $run = 1;
                    }
                }
                if ($run >= 5) {
                    $score += 3 + ($run - 5);
                }
            }
        }

        // Rule 2: 2x2 blocks of the same colour.
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $v = $m[$y][$x];
                if ($m[$y][$x + 1] === $v && $m[$y + 1][$x] === $v && $m[$y + 1][$x + 1] === $v) {
                    $score += 3;
                }
            }
        }

        // Rule 3: finder-like patterns.
        $patterns = [
            [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0],
            [0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1],
        ];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                foreach ($patterns as $pattern) {
                    if ($x + 11 <= $size) {
                        $match = true;
                        for ($k = 0; $k < 11; $k++) {
                            if ($m[$y][$x + $k] !== $pattern[$k]) {
                                $match = false;
                                break;
                            }
                        }
                        if ($match) {
                            $score += 40;
                        }
                    }
                    if ($y + 11 <= $size) {
                        $match = true;
                        for ($k = 0; $k < 11; $k++) {
                            if ($m[$y + $k][$x] !== $pattern[$k]) {
                                $match = false;
                                break;
                            }
                        }
                        if ($match) {
                            $score += 40;
                        }
                    }
                }
            }
        }

        // Rule 4: deviation from a 50/50 light/dark balance.
        $dark = 0;
        foreach ($m as $row) {
            $dark += array_sum($row);
        }
        $percent = ($dark * 100) / ($size * $size);
        $score += ((int)(abs($percent - 50) / 5)) * 10;

        return $score;
    }
}
