<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pure-PHP Microsoft Edge Read-Aloud TTS client (no Python or FFmpeg binary required).
 */
class EdgeTtsClient
{
    private const BASE_HOST = 'speech.platform.bing.com';
    private const BASE_PATH = '/consumer/speech/synthesize/readaloud/edge/v1';
    private const TRUSTED_CLIENT_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F4';
    private const CHROMIUM_FULL_VERSION = '143.0.3650.75';
    private const CHROMIUM_MAJOR = '143';
    private const SEC_MS_GEC_VERSION = '2-143.0.3650.75';

    private const WIN_EPOCH = 11644473600;
    private const U32_MASK = 0xFFFFFFFF;

    private const SHA256_INITIAL = [
        0x6A09E667, 0xBB67AE85, 0x3C6EF372, 0xA54FF53A,
        0x510E527F, 0x9B05688C, 0x1F83D9AB, 0x5BE0CD19,
    ];

    private const SHA256_STATE = [
        0xFD9FBEA2, 0x91243CE7, 0xBE499094, 0xCD2E1E0A,
        0x6C006F49, 0x04BD35AB, 0xFEB0A7E4, 0x03EFFBD2,
    ];

    private const SHA256_SCHEDULE = [
        0xEB24BF9E, 0x1558691F, 0xA0C09EE2, 0x0CFA32BA,
        0xA622EE8C, 0xD1DD9491, 0xC0DD25A0, 0xF9E70AB6,
        0xF0C31573, 0x7058CE4E, 0x7188E606, 0x00E5AB33,
        0xD258B060, 0x72766564,
    ];

    private const SHA256_ROUND_CONSTANTS = [
        0x428A2F98, 0x71374491, 0xB5C0FBCF, 0xE9B5DBA5,
        0x3956C25B, 0x59F111F1, 0x923F82A4, 0xAB1C5ED5,
        0xD807AA98, 0x12835B01, 0x243185BE, 0x550C7DC3,
        0x72BE5D74, 0x80DEB1FE, 0x9BDC06A7, 0xC19BF174,
        0xE49B69C1, 0xEFBE4786, 0x0FC19DC6, 0x240CA1CC,
        0x2DE92C6F, 0x4A7484AA, 0x5CB0A9DC, 0x76F988DA,
        0x983E5152, 0xA831C66D, 0xB00327C8, 0xBF597FC7,
        0xC6E00BF3, 0xD5A79147, 0x06CA6351, 0x14292967,
        0x27B70A85, 0x2E1B2138, 0x4D2C6DFC, 0x53380D13,
        0x650A7354, 0x766A0ABB, 0x81C2C92E, 0x92722C85,
        0xA2BFE8A1, 0xA81A664B, 0xC24B8B70, 0xC76C51A3,
        0xD192E819, 0xD6990624, 0xF40E3585, 0x106AA070,
        0x19A4C116, 0x1E376C08, 0x2748774C, 0x34B0BCB5,
        0x391C0CB3, 0x4ED8AA4A, 0x5B9CCA4F, 0x682E6FF3,
        0x748F82EE, 0x78A5636F, 0x84C87814, 0x8CC70208,
        0x90BEFFFA, 0xA4506CEB, 0xBEF9A3F7, 0xC67178F2,
    ];

    private const SHA256_ADJUSTMENT = 0xC9DC06A7;
    private const SHA256_SIGMA0_ADJUSTMENT = 0x059C0B80;
    private const SHA256_SIGMA1_ADJUSTMENT = 0x000B92C0;

    private const CS64_COEFFICIENTS = [
        [0xE82E91B1, 0xB32700D0],
        [0x44DE24C6, 0x88DFF51D],
        [0x3BEB65BC, 0x29514038],
        [0xC89C5933, 0xB328CBDF],
        [0x8D1EC211, 0xD405B4D5],
        [0x314EF5D5, 0x26E55F3C],
        [0xE92491B1, 0x607801C6],
        [0xF0A5B9D5, 0x82B2C1FB],
        [0x06064CF3, 0xFA51A3DA],
        [0xDA79FA60, 0x207CC464],
        [0xBED20560, 0x3C3C74F3],
        [0x89F9C9F8, 0xD2D14B61],
        [0x35FA38C6, 0xBB04A2C1],
        [0xCB49E3C6, 0xC5626167],
    ];

    private const CS64_FACTOR = 0x82893933;
    private const CS64_ADJUSTMENT0 = 0xF2F90B1A;
    private const CS64_ADJUSTMENT1 = 0x0B1A0000;

    private static float $clockSkewSeconds = 0.0;

    /**
     * Synthesize text to an MP3 file using Edge Read-Aloud WebSocket over TLS.
     */
    public function synthesize(
        string $text,
        string $voice,
        string $outputPath,
        string $rate = '-11%',
        string $pitch = '-3Hz'
    ): bool {
        if (PHP_INT_SIZE < 8) {
            return false;
        }

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $result = $this->attemptSynthesize($text, $voice, $outputPath, $rate, $pitch);
            if ($result['ok']) {
                return true;
            }
            if ($attempt === 0) {
                usleep(150000);
            }
        }

        return false;
    }

    /**
     * @return array{ok: bool, retry: bool}
     */
    protected function attemptSynthesize(
        string $text,
        string $voice,
        string $outputPath,
        string $rate,
        string $pitch
    ): array {
        $connectionId = bin2hex(random_bytes(16));
        $gec = self::generateSecMsGec();
        $path = self::BASE_PATH
            . '?TrustedClientToken=' . self::TRUSTED_CLIENT_TOKEN
            . '&ConnectionId=' . $connectionId
            . '&Sec-MS-GEC=' . $gec
            . '&Sec-MS-GEC-Version=' . self::SEC_MS_GEC_VERSION;

        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => self::BASE_HOST,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            'tls://' . self::BASE_HOST . ':443',
            $errno,
            $errstr,
            15,
            STREAM_CLIENT_CONNECT,
            $ctx
        );

        if (! is_resource($socket)) {
            Log::warning('EdgeTtsClient gagal membuka koneksi TLS.', [
                'errno' => $errno,
                'error' => $errstr,
            ]);

            return ['ok' => false, 'retry' => false];
        }

        stream_set_timeout($socket, 25);

        try {
            $wsKey = base64_encode(random_bytes(16));
            $muid = strtoupper(bin2hex(random_bytes(16)));
            $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
                . ' (KHTML, like Gecko) Chrome/' . self::CHROMIUM_MAJOR . '.0.0.0 Safari/537.36'
                . ' Edg/' . self::CHROMIUM_MAJOR . '.0.0.0';

            $upgradeReq = "GET {$path} HTTP/1.1\r\n"
                . 'Host: ' . self::BASE_HOST . "\r\n"
                . "Upgrade: websocket\r\n"
                . "Connection: Upgrade\r\n"
                . "Sec-WebSocket-Key: {$wsKey}\r\n"
                . "Sec-WebSocket-Version: 13\r\n"
                . "Origin: chrome-extension://jdiccldimpdaibmpdkjnbmckianbfold\r\n"
                . "Pragma: no-cache\r\n"
                . "Cache-Control: no-cache\r\n"
                . "User-Agent: {$ua}\r\n"
                . "Accept-Encoding: gzip, deflate, br, zstd\r\n"
                . "Accept-Language: en-US,en;q=0.9\r\n"
                . "Cookie: muid={$muid};\r\n\r\n";

            if (@fwrite($socket, $upgradeReq) === false) {
                return ['ok' => false, 'retry' => false];
            }

            $respHeaders = '';
            while (! str_contains($respHeaders, "\r\n\r\n")) {
                $chunk = fread($socket, 1024);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $respHeaders .= $chunk;
                if (strlen($respHeaders) > 16384) {
                    return ['ok' => false, 'retry' => false];
                }
            }

            $headerEndPos = strpos($respHeaders, "\r\n\r\n");
            $rawHeaders = $headerEndPos !== false ? substr($respHeaders, 0, $headerEndPos) : $respHeaders;
            $leftover = $headerEndPos !== false ? substr($respHeaders, $headerEndPos + 4) : '';

            if (! preg_match('#^HTTP/\S+\s+101\b#i', $rawHeaders)) {
                if (preg_match('/^Date:\s*(.+)$/mi', $rawHeaders, $dateMatch)) {
                    $serverTs = strtotime(trim($dateMatch[1]));
                    if ($serverTs !== false) {
                        self::$clockSkewSeconds += ($serverTs - (microtime(true) + self::$clockSkewSeconds));

                        return ['ok' => false, 'retry' => true];
                    }
                }

                Log::warning('EdgeTtsClient handshake gagal.', [
                    'response' => Str::limit($rawHeaders, 400),
                ]);

                return ['ok' => false, 'retry' => false];
            }

            $timestamp = gmdate('D M d Y H:i:s') . ' GMT+0000 (Coordinated Universal Time)';
            $speechConfigMsg = "X-Timestamp:{$timestamp}\r\n"
                . "Content-Type:application/json; charset=utf-8\r\n"
                . "Path:speech.config\r\n\r\n"
                . '{"context":{"synthesis":{"audio":{"metadataoptions":{'
                . '"sentenceBoundaryEnabled":"true","wordBoundaryEnabled":"false"},'
                . '"outputFormat":"audio-24khz-48kbitrate-mono-mp3"}}}}' . "\r\n";

            $formattedVoice = $this->formatVoiceName($voice);
            $escapedText = htmlspecialchars($this->cleanControlChars($text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $ssml = "<speak version='1.0' xmlns='http://www.w3.org/2001/10/synthesis' xml:lang='en-US'>"
                . "<voice name='{$formattedVoice}'>"
                . "<prosody pitch='{$pitch}' rate='{$rate}' volume='+0%'>{$escapedText}</prosody>"
                . '</voice></speak>';

            $requestId = bin2hex(random_bytes(16));
            $ssmlMsg = "X-RequestId:{$requestId}\r\n"
                . "Content-Type:application/ssml+xml\r\n"
                . "X-Timestamp:{$timestamp}Z\r\n"
                . "Path:ssml\r\n\r\n"
                . $ssml;

            if (! $this->sendWsTextFrame($socket, $speechConfigMsg) || ! $this->sendWsTextFrame($socket, $ssmlMsg)) {
                return ['ok' => false, 'retry' => false];
            }

            $audioData = '';
            $buffer = $leftover;

            while (true) {
                $frame = $this->readWsFrame($socket, $buffer);
                if ($frame === null) {
                    break;
                }

                $opcode = $frame['opcode'];
                $payload = $frame['payload'];

                if ($opcode === 0x8) {
                    break;
                }

                if ($opcode === 0x9) {
                    $this->sendWsFrame($socket, 0xA, $payload);
                    continue;
                }

                if ($opcode === 0x1) {
                    if (preg_match('/^Path:\s*turn\.end\b/mi', $payload)) {
                        break;
                    }
                    continue;
                }

                if ($opcode === 0x2 && strlen($payload) >= 2) {
                    $headerLen = unpack('n', substr($payload, 0, 2))[1];
                    $dataOffset = $headerLen + 2;
                    if ($dataOffset <= strlen($payload)) {
                        $headersPart = substr($payload, 2, $headerLen);
                        if (str_contains($headersPart, 'Path:audio')) {
                            $audioData .= substr($payload, $dataOffset);
                        }
                    }
                }
            }

            if (strlen($audioData) < 512) {
                return ['ok' => false, 'retry' => false];
            }

            $dir = dirname($outputPath);
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }

            $written = @file_put_contents($outputPath, $audioData);

            return ['ok' => $written !== false && $written >= 512, 'retry' => false];
        } finally {
            @fclose($socket);
        }
    }

    /**
     * Generate Edge-TTS v2 Sec-MS-GEC token (bit-for-bit compatible with edge_tts.drm).
     */
    public static function generateSecMsGec(?float $unixTimestamp = null): string
    {
        $ticks = $unixTimestamp ?? (microtime(true) + self::$clockSkewSeconds);
        $ticks += self::WIN_EPOCH;
        $ticks -= fmod($ticks, 300.0);
        $ticks *= 1e7; // S_TO_NS / 100
        $strToHash = sprintf('%.0f%s', $ticks, self::TRUSTED_CLIENT_TOKEN);

        $digest = self::drmSha256($strToHash);
        [$csA, $csB] = self::cs64Digest($strToHash, $digest);
        $cs64Hex = strtoupper(bin2hex(pack('VV', $csA, $csB)));
        $shaHex = strtoupper(bin2hex($digest));

        return $cs64Hex . '-' . $shaHex;
    }

    private static function u32(int $value): int
    {
        return $value & self::U32_MASK;
    }

    /**
     * Exact unsigned 32-bit multiplication modulo 2^32 without 64-bit signed float overflow.
     */
    private static function mul32(int $a, int $b): int
    {
        $ua = $a & self::U32_MASK;
        $ub = $b & self::U32_MASK;
        $low = $ua * ($ub & 0xFFFF);
        $high = (($ua & 0xFFFF) * (($ub >> 16) & 0xFFFF)) << 16;

        return ($low + $high) & self::U32_MASK;
    }

    private static function rotr32(int $value, int $bits): int
    {
        $v = $value & self::U32_MASK;

        return (($v >> $bits) | ($v << (32 - $bits))) & self::U32_MASK;
    }

    private static function rol16(int $value): int
    {
        $v = $value & self::U32_MASK;

        return (($v << 16) | ($v >> 16)) & self::U32_MASK;
    }

    private static function sigma0(int $value): int
    {
        return (self::rotr32($value, 7) ^ self::rotr32($value, 18) ^ (($value & self::U32_MASK) >> 3)) & self::U32_MASK;
    }

    private static function sigma1(int $value): int
    {
        return (self::rotr32($value, 17) ^ self::rotr32($value, 19) ^ (($value & self::U32_MASK) >> 10)) & self::U32_MASK;
    }

    /**
     * @param array<int, int> $words
     */
    private static function expandSha256Schedule(array &$words, int $firstWord = 16): void
    {
        for ($i = $firstWord; $i < 64; $i++) {
            $s1 = self::sigma1($words[$i - 2]);
            $s0 = self::sigma0($words[$i - 15]);
            $words[$i] = ($s1 + $words[$i - 7] + $s0 + $words[$i - 16]) & self::U32_MASK;
        }
    }

    /**
     * @param array<int, int> $state
     * @param array<int, int> $words
     * @return array<int, int>
     */
    private static function sha256Rounds(array $state, array $words, int $firstRound = 0): array
    {
        [$a, $b, $c, $d, $e, $f, $g, $h] = $state;
        $constants = self::SHA256_ROUND_CONSTANTS;
        if ($firstRound === 14) {
            $constants[14] = self::SHA256_ADJUSTMENT;
        }

        for ($i = $firstRound; $i < 64; $i++) {
            $s1 = self::rotr32($e, 6) ^ self::rotr32($e, 11) ^ self::rotr32($e, 25);
            $ch = $g ^ ($e & ($f ^ $g));
            $t1 = ($h + $s1 + $ch + $constants[$i] + $words[$i]) & self::U32_MASK;

            $s0 = self::rotr32($a, 2) ^ self::rotr32($a, 13) ^ self::rotr32($a, 22);
            $maj = ($a & $b) | ($c & ($a | $b));
            $t2 = ($s0 + $maj) & self::U32_MASK;

            $h = $g;
            $g = $f;
            $f = $e;
            $e = ($d + $t1) & self::U32_MASK;
            $d = $c;
            $c = $b;
            $b = $a;
            $a = ($t1 + $t2) & self::U32_MASK;
        }

        return [$a, $b, $c, $d, $e, $f, $g, $h];
    }

    private static function drmSha256(string $data): string
    {
        $first3 = unpack('N', "\x00" . substr($data, 0, 3))[1];
        $next4 = unpack('N', substr($data, 3, 4))[1];

        $words = array_fill(0, 14, 0);
        $words[14] = $first3;
        $words[15] = $next4;

        for ($i = 16; $i < 30; $i++) {
            $val = self::SHA256_SCHEDULE[$i - 16];
            $s1 = self::sigma1($words[$i - 2]);
            $val += ($i === 16) ? ($s1 ^ self::SHA256_SIGMA1_ADJUSTMENT) : $s1;
            $val += $words[$i - 7];
            $s0 = self::sigma0($words[$i - 15]);
            $val += ($i === 29) ? ($s0 ^ self::SHA256_SIGMA0_ADJUSTMENT) : $s0;
            $words[$i] = $val & self::U32_MASK;
        }

        $words[30] = (
            self::sigma1($words[28])
            + $words[23]
            + self::sigma0($words[15])
            + $words[14]
            + self::SHA256_ADJUSTMENT
            - self::SHA256_ROUND_CONSTANTS[14]
        ) & self::U32_MASK;

        self::expandSha256Schedule($words, 31);
        $working = self::sha256Rounds(self::SHA256_STATE, $words, 14);

        $state = [];
        for ($i = 0; $i < 8; $i++) {
            $state[$i] = (self::SHA256_INITIAL[$i] + $working[$i]) & self::U32_MASK;
        }

        $length = 57 + strlen($data);
        $padZeros = (55 - $length) % 64;
        if ($padZeros < 0) {
            $padZeros += 64;
        }
        $padded = substr($data, 7) . "\x80" . str_repeat("\x00", $padZeros) . pack('J', $length * 8);

        $paddedLen = strlen($padded);
        for ($offset = 0; $offset < $paddedLen; $offset += 64) {
            $blockWords = array_values(unpack('N16', substr($padded, $offset, 64)));
            self::expandSha256Schedule($blockWords, 16);
            $working = self::sha256Rounds($state, $blockWords, 0);
            for ($i = 0; $i < 8; $i++) {
                $state[$i] = ($state[$i] + $working[$i]) & self::U32_MASK;
            }
        }

        return pack('N8', ...$state);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function cs64Digest(string $data, string $digest): array
    {
        $keys = unpack('V2', substr($digest, 0, 8));
        $keyA = ($keys[1] | 1) & self::U32_MASK;
        $keyB = ($keys[2] | 1) & self::U32_MASK;

        $factors = [
            self::mul32($keyA, self::CS64_FACTOR),
            self::mul32($keyB, self::CS64_FACTOR),
        ];

        $terms = [];
        $offsets = [];
        foreach (self::CS64_COEFFICIENTS as $i => [$coeff, $off]) {
            $terms[] = self::mul32($coeff, $factors[$i % 2]);
            $offsets[] = $off;
        }

        $bytes = "\x00" . $data;
        $rem = (-strlen($bytes)) % 4;
        if ($rem < 0) {
            $rem += 4;
        }
        if ($rem > 0) {
            $bytes .= str_repeat("\x00", $rem);
        }
        $words = array_values(unpack('V*', $bytes));
        if (count($words) % 2 !== 0) {
            $words[] = 0;
        }

        foreach ($words as $i => $word) {
            $term = self::mul32($word, $i % 2 === 0 ? $keyA : $keyB);
            $offset = self::mul32(self::rol16($word), $i % 2 === 0 ? 0xEF0569FB : 0xC31713DB);
            if ($i === 0) {
                $term = self::u32($term + self::mul32(self::CS64_ADJUSTMENT0, $factors[0]));
                $offset = self::u32($offset + self::CS64_ADJUSTMENT1);
            }
            $terms[] = $term;
            $offsets[] = $offset;
        }

        $swapAcc = 0;
        $swapLast = 0;
        $state = 0;
        $acc = 0;
        $count = count($terms);

        for ($i = 0; $i < $count; $i += 2) {
            $x = $terms[$i];
            $y = $terms[$i + 1];

            $t = self::rol16(self::u32($offsets[$i] + $x));
            $q = self::mul32($t, 0x76F50F34);
            $swapAcc = self::u32($swapAcc + self::u32(self::mul32(self::rol16($q), 0xC3EFEA97) + $q));

            $t = self::rol16(self::u32($offsets[$i + 1] + $y));
            $q = self::mul32($t, 0x1881CE3C);
            $swapLast = self::u32(self::mul32(self::rol16($q), 0x35BD1EC9) + $q);
            $swapAcc = self::u32($swapAcc + $swapLast);

            $state = self::u32(self::mul32($state, $keyA) + $x);
            $state = self::mul32(self::rol16($state), 0xCF98B111);
            $state = self::mul32(self::rol16($state), 0x87085B9F);
            $state = self::mul32(self::rol16($state), 0x12CEB96D);
            $state = self::mul32(self::rol16($state), 0x257E1D83);
            $acc = self::u32($acc + $state);

            $t = self::u32(self::mul32($state, $keyB) + $y);
            $t = self::mul32(self::rol16($t), 0xA27416F5);
            $t = self::mul32(self::rol16($t), 0xD38396FF);
            $state = self::mul32(self::rol16(self::mul32(self::rol16($t), 0x7C932B89)), 0xBFA49F69);
            $acc = self::u32($acc + $state);
        }

        return [($swapLast ^ $state) & self::U32_MASK, ($swapAcc ^ $acc) & self::U32_MASK];
    }

    /**
     * Note: Avoid signed 64-bit overflow in (a * b) & 0xFFFFFFFF by keeping operands 32-bit unsigned.
     */
    private function formatVoiceName(string $voice): string
    {
        if (preg_match('/^([a-z]{2,})-([A-Z]{2,})-(.+Neural)$/', $voice, $m)) {
            $lang = $m[1];
            $region = $m[2];
            $name = $m[3];
            $dashPos = strpos($name, '-');
            if ($dashPos !== false) {
                $region .= '-' . substr($name, 0, $dashPos);
                $name = substr($name, $dashPos + 1);
            }

            return "Microsoft Server Speech Text to Speech Voice ({$lang}-{$region}, {$name})";
        }

        return $voice;
    }

    private function cleanControlChars(string $text): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $text) ?? $text;
    }

    private function sendWsTextFrame($socket, string $payload): bool
    {
        return $this->sendWsFrame($socket, 0x1, $payload);
    }

    private function sendWsFrame($socket, int $opcode, string $payload): bool
    {
        $len = strlen($payload);
        $header = chr(0x80 | ($opcode & 0x0F));

        if ($len <= 125) {
            $header .= chr(0x80 | $len);
        } elseif ($len <= 65535) {
            $header .= chr(0x80 | 126) . pack('n', $len);
        } else {
            $header .= chr(0x80 | 127) . pack('J', $len);
        }

        $mask = random_bytes(4);
        $masked = $payload ^ str_repeat($mask, (int) ceil($len / 4));
        if ($len === 0) {
            $masked = '';
        }

        $frame = $header . $mask . substr($masked, 0, $len);
        $written = @fwrite($socket, $frame);

        return $written !== false && $written === strlen($frame);
    }

    /**
     * @return array{opcode: int, payload: string}|null
     */
    private function readWsFrame($socket, string &$buffer): ?array
    {
        $messageOpcode = null;
        $messagePayload = '';

        while (true) {
            if (! $this->fillBuffer($socket, $buffer, 2)) {
                return null;
            }

            $b1 = ord($buffer[0]);
            $b2 = ord($buffer[1]);
            $fin = ($b1 & 0x80) !== 0;
            $opcode = $b1 & 0x0F;
            $masked = ($b2 & 0x80) !== 0;
            $payloadLen = $b2 & 0x7F;
            $offset = 2;

            if ($payloadLen === 126) {
                if (! $this->fillBuffer($socket, $buffer, $offset + 2)) {
                    return null;
                }
                $payloadLen = unpack('n', substr($buffer, $offset, 2))[1];
                $offset += 2;
            } elseif ($payloadLen === 127) {
                if (! $this->fillBuffer($socket, $buffer, $offset + 8)) {
                    return null;
                }
                $payloadLen = unpack('J', substr($buffer, $offset, 8))[1];
                $offset += 8;
            }

            $maskKey = '';
            if ($masked) {
                if (! $this->fillBuffer($socket, $buffer, $offset + 4)) {
                    return null;
                }
                $maskKey = substr($buffer, $offset, 4);
                $offset += 4;
            }

            if (! $this->fillBuffer($socket, $buffer, $offset + $payloadLen)) {
                return null;
            }

            $chunk = substr($buffer, $offset, $payloadLen);
            $buffer = substr($buffer, $offset + $payloadLen);

            if ($masked && $payloadLen > 0) {
                $chunk ^= substr(str_repeat($maskKey, (int) ceil($payloadLen / 4)), 0, $payloadLen);
            }

            // Control frames (Close/Ping/Pong) can arrive between fragments
            if ($opcode >= 0x8) {
                if ($opcode === 0x9) {
                    $this->sendWsFrame($socket, 0xA, $chunk);
                    continue;
                }

                return ['opcode' => $opcode, 'payload' => $chunk];
            }

            if ($opcode !== 0x0) {
                $messageOpcode = $opcode;
            }
            $messagePayload .= $chunk;

            if ($fin) {
                return ['opcode' => $messageOpcode ?? $opcode, 'payload' => $messagePayload];
            }
        }
    }

    private function fillBuffer($socket, string &$buffer, int $needed): bool
    {
        while (strlen($buffer) < $needed) {
            $read = @fread($socket, max(4096, $needed - strlen($buffer)));
            if ($read === false || $read === '') {
                return false;
            }
            $buffer .= $read;
        }

        return true;
    }
}
