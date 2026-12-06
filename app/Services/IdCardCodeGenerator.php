<?php

namespace App\Services;

class IdCardCodeGenerator
{
    /**
     * Code128B character-to-pattern table (ISO/IEC 15417).
     * Index 0..94 corresponds to ASCII 32..126; 104=Start B, 106=Stop.
     */
    protected const CODE128_PATTERNS = [
        0 => '212222', 1 => '222122', 2 => '222221', 3 => '121223', 4 => '121322',
        5 => '131222', 6 => '122213', 7 => '122312', 8 => '132212', 9 => '221213',
        10 => '221312', 11 => '231212', 12 => '112232', 13 => '122132', 14 => '122231',
        15 => '113222', 16 => '123122', 17 => '123221', 18 => '223211', 19 => '221132',
        20 => '221231', 21 => '213212', 22 => '223112', 23 => '312131', 24 => '311222',
        25 => '321122', 26 => '321221', 27 => '312212', 28 => '322112', 29 => '322211',
        30 => '212123', 31 => '212321', 32 => '232121', 33 => '111323', 34 => '131123',
        35 => '131321', 36 => '112313', 37 => '132113', 38 => '132311', 39 => '211313',
        40 => '231113', 41 => '231311', 42 => '112133', 43 => '112331', 44 => '132131',
        45 => '113123', 46 => '113321', 47 => '133121', 48 => '313121', 49 => '211331',
        50 => '231131', 51 => '213113', 52 => '213311', 53 => '213131', 54 => '311123',
        55 => '311321', 56 => '331121', 57 => '312113', 58 => '312311', 59 => '332111',
        60 => '314111', 61 => '221411', 62 => '431111', 63 => '111224', 64 => '111422',
        65 => '121124', 66 => '121421', 67 => '141122', 68 => '141221', 69 => '112214',
        70 => '112412', 71 => '122114', 72 => '122411', 73 => '142112', 74 => '142211',
        75 => '241211', 76 => '221114', 77 => '413111', 78 => '241112', 79 => '134111',
        80 => '111242', 81 => '121142', 82 => '121241', 83 => '114212', 84 => '124112',
        85 => '124211', 86 => '411212', 87 => '421112', 88 => '421211', 89 => '212141',
        90 => '214121', 91 => '412121', 92 => '111143', 93 => '111341', 94 => '131141',
        95 => '114113', 96 => '114311', 97 => '411113', 98 => '411311', 99 => '113141',
        100 => '114131', 101 => '311141', 102 => '411131', 103 => '211412',
        104 => '211214', // Start B
        105 => '211232',
        106 => '2331112', // Stop
    ];

    /**
     * Generate a Code128B barcode as a pure-HTML/CSS vector table (zero GD/SVG-img dependency).
     */
    public static function barcodeHtml(string $text): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', trim($text)) ?: '0000';

        $codes = [104]; // Start B
        $checksum = 104;
        $len = strlen($text);

        for ($i = 0; $i < $len; $i++) {
            $val = ord($text[$i]) - 32;
            $codes[] = $val;
            $checksum += $val * ($i + 1);
        }

        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop

        $runs = [];
        $totalUnits = 0;
        foreach ($codes as $code) {
            $pattern = self::CODE128_PATTERNS[$code] ?? '';
            $pLen = strlen($pattern);
            for ($j = 0; $j < $pLen; $j++) {
                $w = (int) $pattern[$j];
                if ($w > 0) {
                    $runs[] = ['dark' => ($j % 2 === 0), 'w' => $w];
                    $totalUnits += $w;
                }
            }
        }

        if ($totalUnits <= 0) {
            return '';
        }

        $cells = '';
        foreach ($runs as $run) {
            $pct = round(($run['w'] / $totalUnits) * 100, 3);
            $cls = $run['dark'] ? 'd' : 'w';
            $cells .= '<td class="' . $cls . '" style="width:' . $pct . '%"></td>';
        }

        return '<table class="bc-tbl" cellpadding="0" cellspacing="0"><tr>' . $cells . '</tr></table>';
    }

    /**
     * Generate a QR code as a run-length-encoded HTML table (minimal DOM & CSS overhead).
     */
    public static function qrHtml(string $payload): string
    {
        $grid = self::buildQrMatrix($payload);
        $n = count($grid);
        if ($n <= 0) {
            return '';
        }

        $rows = '';
        for ($r = 0; $r < $n; $r++) {
            $rows .= '<tr>';
            $c = 0;
            while ($c < $n) {
                $val = $grid[$r][$c];
                $span = 1;
                while (($c + $span) < $n && $grid[$r][$c + $span] === $val) {
                    $span++;
                }
                $cls = ($val === 1) ? 'd' : 'w';
                $rows .= '<td class="' . $cls . '"' . ($span > 1 ? ' colspan="' . $span . '"' : '') . '></td>';
                $c += $span;
            }
            $rows .= '</tr>';
        }

        return '<table class="qr-tbl" cellpadding="0" cellspacing="0">'
            . str_repeat('<col>', $n)
            . $rows
            . '</table>';
    }

    /**
     * Generate a Code128B barcode PNG data URI (DomPDF getimagesize compatible).
     */
    public static function barcodeDataUri(string $text, int $height = 36): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', trim($text)) ?: '0000';

        if (class_exists(\Picqer\Barcode\BarcodeGeneratorPNG::class)) {
            $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
            $png = $generator->getBarcode($text, $generator::TYPE_CODE_128, 2, $height, [15, 23, 42]);
            return 'data:image/png;base64,' . base64_encode($png);
        }

        $codes = [104]; // Start B
        $checksum = 104;
        $len = strlen($text);

        for ($i = 0; $i < $len; $i++) {
            $val = ord($text[$i]) - 32;
            $codes[] = $val;
            $checksum += $val * ($i + 1);
        }

        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop

        $bars = [];
        foreach ($codes as $code) {
            $pattern = self::CODE128_PATTERNS[$code] ?? '';
            $pLen = strlen($pattern);
            for ($j = 0; $j < $pLen; $j++) {
                $w = (int) $pattern[$j];
                $isDark = ($j % 2 === 0);
                for ($k = 0; $k < $w; $k++) {
                    $bars[] = $isDark ? 1 : 0;
                }
            }
        }

        $scale = 2;
        $width = count($bars) * $scale;
        $matrix = [];
        $row = [];
        foreach ($bars as $b) {
            for ($s = 0; $s < $scale; $s++) {
                $row[] = $b;
            }
        }
        for ($y = 0; $y < $height; $y++) {
            $matrix[] = $row;
        }

        return self::matrixToPngDataUri($matrix, $width, $height);
    }

    /**
     * Generate a QR code PNG data URI for the given payload (DomPDF getimagesize compatible).
     */
    public static function qrDataUri(string $payload, int $size = 120): string
    {
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            $png = (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('png')
                ->size($size)
                ->margin(1)
                ->errorCorrection('M')
                ->generate($payload);
            return 'data:image/png;base64,' . base64_encode($png);
        }

        $grid = self::buildQrMatrix($payload);
        $n = count($grid);
        $quiet = 2;
        $totalModules = $n + $quiet * 2;
        $scale = max(2, (int) floor($size / $totalModules));
        $imgSize = $totalModules * $scale;

        $matrix = array_fill(0, $imgSize, array_fill(0, $imgSize, 0));
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($grid[$r][$c] === 1) {
                    $y0 = ($r + $quiet) * $scale;
                    $x0 = ($c + $quiet) * $scale;
                    for ($dy = 0; $dy < $scale; $dy++) {
                        for ($dx = 0; $dx < $scale; $dx++) {
                            $matrix[$y0 + $dy][$x0 + $dx] = 1;
                        }
                    }
                }
            }
        }

        return self::matrixToPngDataUri($matrix, $imgSize, $imgSize);
    }

    /**
     * Encode a 2D binary matrix (0=white, 1=dark) as a PNG data URI.
     * Uses GD when available, otherwise falls back to pure-PHP zlib PNG encoding.
     */
    protected static function matrixToPngDataUri(array $matrix, int $width, int $height): string
    {
        if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            $im = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($im, 255, 255, 255);
            $dark = imagecolorallocate($im, 15, 23, 42);
            imagefill($im, 0, 0, $white);

            for ($y = 0; $y < $height; $y++) {
                $row = $matrix[$y];
                for ($x = 0; $x < $width; $x++) {
                    if (!empty($row[$x])) {
                        imagesetpixel($im, $x, $y, $dark);
                    }
                }
            }

            ob_start();
            imagepng($im);
            $png = (string) ob_get_clean();
            imagedestroy($im);

            return 'data:image/png;base64,' . base64_encode($png);
        }

        // Pure-PHP 8-bit grayscale PNG fallback (requires zlib only)
        $raw = '';
        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00";
            $row = $matrix[$y];
            for ($x = 0; $x < $width; $x++) {
                $raw .= !empty($row[$x]) ? "\x0F" : "\xFF";
            }
        }

        $ihdr = pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0);
        $idat = gzcompress($raw, 6);

        $png = "\x89PNG\r\n\x1a\n"
            . self::pngChunk('IHDR', $ihdr)
            . self::pngChunk('IDAT', $idat)
            . self::pngChunk('IEND', '');

        return 'data:image/png;base64,' . base64_encode($png);
    }

    protected static function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    /**
     * Pure-PHP Version 3-L (29x29, max 53 bytes) Byte-mode QR code matrix builder.
     */
    protected static function buildQrMatrix(string $payload): array
    {
        $bytes = array_values(unpack('C*', substr($payload, 0, 53)) ?: []);
        $count = count($bytes);

        $bits = '0100' . str_pad(decbin($count), 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = 55 * 8;
        $bits .= str_repeat('0', min(4, $maxBits - strlen($bits)));
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        $padBytes = ['11101100', '00010001'];
        $pIdx = 0;
        while (strlen($bits) < $maxBits) {
            $bits .= $padBytes[$pIdx % 2];
            $pIdx++;
        }

        $data = [];
        for ($i = 0; $i < 55; $i++) {
            $data[] = bindec(substr($bits, $i * 8, 8));
        }

        $ec = self::rsEncode($data, 15);
        $codewords = array_merge($data, $ec);

        $n = 29;
        $grid = array_fill(0, $n, array_fill(0, $n, null));
        $reserved = array_fill(0, $n, array_fill(0, $n, false));

        self::placeFinder($grid, $reserved, 0, 0);
        self::placeFinder($grid, $reserved, $n - 7, 0);
        self::placeFinder($grid, $reserved, 0, $n - 7);
        self::placeAlignment($grid, $reserved, 22, 22);

        for ($i = 8; $i < $n - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            $grid[6][$i] = $bit;
            $reserved[6][$i] = true;
            $grid[$i][6] = $bit;
            $reserved[$i][6] = true;
        }

        $grid[4 * 3 + 9][8] = 1;
        $reserved[4 * 3 + 9][8] = true;
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = $n - 8; $i < $n; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }

        $bitStream = '';
        foreach ($codewords as $cw) {
            $bitStream .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }
        $bitStream .= str_repeat('0', 7);

        $bitIdx = 0;
        $up = true;
        for ($col = $n - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $n; $step++) {
                $row = $up ? ($n - 1 - $step) : $step;
                for ($c = 0; $c < 2; $c++) {
                    $cc = $col - $c;
                    if (!$reserved[$row][$cc]) {
                        $b = isset($bitStream[$bitIdx]) ? (int) $bitStream[$bitIdx] : 0;
                        $bitIdx++;
                        $grid[$row][$cc] = (($row + $cc) % 2 === 0) ? ($b ^ 1) : $b;
                    }
                }
            }
            $up = !$up;
        }

        $fmt = '111011111000100';
        for ($i = 0; $i < 6; $i++) {
            $grid[8][$i] = (int) $fmt[$i];
            $grid[$n - 1 - $i][8] = (int) $fmt[$i];
        }
        $grid[8][7] = (int) $fmt[6];
        $grid[8][8] = (int) $fmt[7];
        $grid[7][8] = (int) $fmt[8];
        $grid[$n - 7][8] = (int) $fmt[6];
        $grid[8][$n - 8] = (int) $fmt[7];
        for ($i = 9; $i < 15; $i++) {
            $grid[14 - $i][8] = (int) $fmt[$i];
            $grid[8][$n - 15 + $i] = (int) $fmt[$i];
        }

        return $grid;
    }

    protected static function placeFinder(array &$grid, array &$reserved, int $r0, int $c0): void
    {
        $n = count($grid);
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $r0 + $r;
                $cc = $c0 + $c;
                if ($rr < 0 || $rr >= $n || $cc < 0 || $cc >= $n) {
                    continue;
                }
                $in = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6);
                $dark = $in && (
                    $r === 0 || $r === 6 || $c === 0 || $c === 6
                    || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)
                );
                $grid[$rr][$cc] = $dark ? 1 : 0;
                $reserved[$rr][$cc] = true;
            }
        }
    }

    protected static function placeAlignment(array &$grid, array &$reserved, int $rc, int $cc): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $dark = (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0));
                $grid[$rc + $r][$cc + $c] = $dark ? 1 : 0;
                $reserved[$rc + $r][$cc + $c] = true;
            }
        }
    }

    protected static function rsEncode(array $data, int $ecCount): array
    {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                if ($coef !== 0) {
                    $next[$j + 1] ^= $exp[$log[$coef] + $log[$factor]];
                }
            }
            $gen = $next;
        }

        $res = array_merge($data, array_fill(0, $ecCount, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $res[$i];
            if ($coef !== 0) {
                for ($j = 0; $j < count($gen); $j++) {
                    if ($gen[$j] !== 0) {
                        $res[$i + $j] ^= $exp[$log[$coef] + $log[$gen[$j]]];
                    }
                }
            }
        }

        return array_slice($res, $dataLen);
    }

    /**
     * Convert a local public raster image path/URL to a base64 data URI for DomPDF.
     * Validates with getimagesize() so DomPDF never receives an unreadable/SVG file.
     */
    public static function imageToDataUri(?string $pathOrUrl): ?string
    {
        if (!$pathOrUrl) {
            return null;
        }

        $gdAvailable = function_exists('imagecreatefrompng');

        if (str_starts_with($pathOrUrl, 'data:image/') && !str_starts_with($pathOrUrl, 'data:image/svg')) {
            if (!$gdAvailable && str_starts_with($pathOrUrl, 'data:image/png')) {
                return null;
            }
            return $pathOrUrl;
        }

        $cleanPath = parse_url($pathOrUrl, PHP_URL_PATH) ?: $pathOrUrl;
        $candidates = [
            public_path(ltrim($cleanPath, '/')),
            public_path('global_assets/images/user.png'),
        ];

        foreach ($candidates as $file) {
            if (is_file($file) && is_readable($file)) {
                $info = @getimagesize($file);
                if (!is_array($info) || empty($info['mime'])) {
                    continue;
                }
                if (!$gdAvailable && $info['mime'] === 'image/png') {
                    continue;
                }
                return 'data:' . $info['mime'] . ';base64,' . base64_encode((string) file_get_contents($file));
            }
        }

        return null;
    }
}
