<?php

namespace App\Services;

use App\Models\Program;
use App\Models\Setting;
use App\Models\Transaction;
use App\Support\RupiahHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

class PrayerVoiceService
{
    public const MODE_HYBRID = 'hybrid';
    public const MODE_FULL_AI = 'full_ai';
    public const MODE_TEMPLATE_ONLY = 'template_only';
    public const MODE_DISABLED = 'disabled';

    /**
     * Pick the primary program configured with an active audio prayer mode.
     */
    public function resolveVoiceProgram(Transaction $transaction): ?Program
    {
        $transaction->loadMissing('items.program');
        $programs = $transaction->items->pluck('program')->filter();

        $configured = $programs->first(function (Program $p) {
            $mode = $p->prayer_voice_mode ?: self::MODE_HYBRID;
            if ($mode === self::MODE_DISABLED) {
                return false;
            }
            if ($mode === self::MODE_FULL_AI) {
                return true;
            }

            return ! empty($p->prayer_voice_path);
        });

        return $configured instanceof Program ? $configured : null;
    }

    /**
     * Resolve the best available audio path without triggering synchronous synthesis.
     */
    public function resolveEffectiveVoicePath(Transaction $transaction): ?string
    {
        $program = $this->resolveVoiceProgram($transaction);
        if (! $program) {
            return null;
        }

        $mode = $program->prayer_voice_mode ?: self::MODE_HYBRID;
        if ($mode === self::MODE_TEMPLATE_ONLY) {
            return $program->prayer_voice_path ?: null;
        }

        if (! empty($transaction->prayer_voice_generated_path)
            && Storage::disk('public')->exists($transaction->prayer_voice_generated_path)
        ) {
            return $transaction->prayer_voice_generated_path;
        }

        return $program->prayer_voice_path ?: null;
    }

    /**
     * Generate (or retrieve cached) personalized prayer audio according to program voice mode.
     */
    public function ensurePersonalizedVoice(Transaction $transaction): ?string
    {
        $transaction->loadMissing(['donor', 'items.program']);

        $program = $this->resolveVoiceProgram($transaction);
        if (! $program) {
            return null;
        }

        $mode = $program->prayer_voice_mode ?: self::MODE_HYBRID;
        $templatePath = $program->prayer_voice_path;

        if ($mode === self::MODE_DISABLED) {
            return null;
        }

        if ($mode === self::MODE_TEMPLATE_ONLY) {
            return $templatePath ?: null;
        }

        if (! config('services.prayer_voice.enabled', true)) {
            return $templatePath ?: null;
        }

        if ($mode === self::MODE_HYBRID && $transaction->is_anonymous) {
            return $templatePath ?: null;
        }

        if (! empty($transaction->prayer_voice_generated_path)
            && Storage::disk('public')->exists($transaction->prayer_voice_generated_path)
        ) {
            return $transaction->prayer_voice_generated_path;
        }

        if ($mode === self::MODE_HYBRID && (! $templatePath || ! Storage::disk('public')->exists($templatePath))) {
            return $templatePath ?: null;
        }

        $lock = Cache::lock("prayer_voice_tx_{$transaction->id}", 60);
        if (! $lock->get()) {
            return $this->resolveEffectiveVoicePath($transaction);
        }

        $tmpFiles = [];

        try {
            $freshPath = $transaction->fresh()?->prayer_voice_generated_path;
            if ($freshPath && Storage::disk('public')->exists($freshPath)) {
                return $freshPath;
            }

            $relativeOutput = 'prayers/generated/' . $transaction->invoice_number . '.mp3';
            Storage::disk('public')->makeDirectory('prayers/generated');

            $tmpDir = storage_path('app/private/tmp-voice');
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }

            $outputAbsolute = Storage::disk('public')->path($relativeOutput);
            $gender = $program->prayer_voice_gender ?: 'male';
            $defaultLang = $program->prayer_voice_language ?: 'id';

            if ($mode === self::MODE_FULL_AI) {
                $script = $this->buildFullAiScript(
                    program: $program,
                    donorName: $transaction->donor?->name,
                    donorGender: $transaction->donor?->gender,
                    amount: (int) $transaction->gross_amount,
                    isAnonymous: (bool) $transaction->is_anonymous
                );

                $segments = $this->splitMultilingualSegments($script, $defaultLang);
                if (empty($segments)) {
                    return $templatePath ?: null;
                }

                $ok = $this->synthesizeMultilingualAudio($segments, $gender, $outputAbsolute, $tmpDir, $tmpFiles);
                if (! $ok || ! file_exists($outputAbsolute) || filesize($outputAbsolute) < 1024) {
                    @unlink($outputAbsolute);

                    return $templatePath ?: null;
                }

                $transaction->update(['prayer_voice_generated_path' => $relativeOutput]);

                return $relativeOutput;
            }

            // MODE_HYBRID: synthesize donor intro in preferred language + concat with template audio
            $tmpIntroPath = $tmpDir . DIRECTORY_SEPARATOR . 'intro-' . $transaction->invoice_number . '-' . Str::random(6) . '.mp3';
            $tmpFiles[] = $tmpIntroPath;

            $introText = $this->buildIntroText($transaction, $program);
            $introVoice = $this->resolveVoiceId($defaultLang, $gender);
            [$rate, $pitch] = $this->resolveProsody($defaultLang, $gender);

            if (! $this->synthesizeSegment($introText, $introVoice, $tmpIntroPath, $rate, $pitch)) {
                return $templatePath;
            }

            $templateAbsolute = Storage::disk('public')->path((string) $templatePath);
            if (! $this->mergeAudioFiles([$tmpIntroPath, $templateAbsolute], $outputAbsolute, 0.45, false)) {
                @unlink($outputAbsolute);

                return $templatePath;
            }

            if (! file_exists($outputAbsolute) || filesize($outputAbsolute) < 1024) {
                @unlink($outputAbsolute);

                return $templatePath;
            }

            $transaction->update(['prayer_voice_generated_path' => $relativeOutput]);

            return $relativeOutput;
        } catch (Throwable $e) {
            Log::warning('Gagal membuat voice doa AI.', [
                'invoice' => $transaction->invoice_number,
                'error' => $e->getMessage(),
            ]);

            return $templatePath ?: null;
        } finally {
            foreach ($tmpFiles as $tmp) {
                if ($tmp && file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
            $lock->release();
        }
    }

    /**
     * Generate a short-lived admin preview MP3 in storage/app/public/prayers/previews.
     */
    public function generatePreview(
        Program $program,
        string $donorName = 'Akhyar',
        int $amount = 100000,
        ?string $overrideScript = null,
        ?string $overrideLang = null,
        ?string $overrideGender = null
    ): ?string {
        $tmpFiles = [];

        try {
            Storage::disk('public')->makeDirectory('prayers/previews');
            $relativeOutput = 'prayers/previews/preview-' . $program->id . '-' . Str::random(8) . '.mp3';
            $outputAbsolute = Storage::disk('public')->path($relativeOutput);

            $tmpDir = storage_path('app/private/tmp-voice');
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }

            $lang = in_array($overrideLang, ['id', 'ar', 'en'], true)
                ? $overrideLang
                : ($program->prayer_voice_language ?: 'id');
            $gender = in_array($overrideGender, ['male', 'female'], true)
                ? $overrideGender
                : ($program->prayer_voice_gender ?: 'male');

            $script = $this->buildFullAiScript(
                program: $program,
                donorName: $donorName,
                donorGender: 'L',
                amount: $amount,
                isAnonymous: false,
                scriptOverride: $overrideScript
            );

            $segments = $this->splitMultilingualSegments($script, $lang);
            if (empty($segments)) {
                return null;
            }

            $ok = $this->synthesizeMultilingualAudio($segments, $gender, $outputAbsolute, $tmpDir, $tmpFiles);
            if (! $ok || ! file_exists($outputAbsolute) || filesize($outputAbsolute) < 512) {
                @unlink($outputAbsolute);

                return null;
            }

            return $relativeOutput;
        } finally {
            foreach ($tmpFiles as $tmp) {
                if ($tmp && file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    public function buildIntroText(Transaction $transaction, Program $program): string
    {
        $cleanName = $this->sanitizeName((string) ($transaction->donor?->name ?? ''));
        $addressedId = $this->addressIndonesian($cleanName, $transaction->donor?->gender, (bool) $transaction->is_anonymous);
        $addressedEn = $this->addressEnglish($cleanName, $transaction->donor?->gender, (bool) $transaction->is_anonymous);

        $programTitle = $this->sanitizePlainText((string) $program->title) ?: 'Program Kebaikan';
        $institution = trim((string) Setting::getValue('institution_name', 'LAZ Al Azhar Cilacap'));
        $lang = $program->prayer_voice_language ?: 'id';

        if ($lang === 'en') {
            return "Assalamu alaikum warahmatullahi wabarakatuh, {$addressedEn}. "
                . "May Allah reward you abundantly for your donation to {$programTitle} through {$institution}. "
                . 'Please listen to this special prayer for you and your family.';
        }

        if ($lang === 'ar') {
            return "السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللَّهِ وَبَرَكَاتُهُ، {$cleanName}. جَزَاكُمُ اللَّهُ خَيْرًا عَلَى تَبَرُّعِكُمْ لِبَرْنَامَجِ {$programTitle}.";
        }

        return "Assalamu alaikum warahmatullahi wabarakatuh, {$addressedId}. "
            . "Jazakumullahu khairan katsiran atas donasi {$programTitle} melalui {$institution}. "
            . 'Semoga Allah menerima amal kebaikan dan melimpahkan keberkahan untuk Anda beserta keluarga.';
    }

    public function buildFullAiScript(
        Program $program,
        ?string $donorName,
        ?string $donorGender,
        int $amount,
        bool $isAnonymous = false,
        ?string $scriptOverride = null
    ): string {
        $cleanName = $isAnonymous ? 'Hamba Allah' : ($this->sanitizeName((string) $donorName) ?: 'Sahabat Dermawan');
        $addressedId = $this->addressIndonesian($cleanName, $donorGender, $isAnonymous);
        $addressedEn = $this->addressEnglish($cleanName, $donorGender, $isAnonymous);

        $programTitle = $this->sanitizePlainText((string) $program->title) ?: 'Program Kebaikan';
        $institution = trim((string) Setting::getValue('institution_name', 'LAZ Al Azhar Cilacap'));
        $spokenAmountId = strtolower(RupiahHelper::terbilang($amount));
        $spokenAmountEn = number_format($amount) . ' Indonesian Rupiah';
        $lang = $program->prayer_voice_language ?: 'id';

        $template = trim((string) ($scriptOverride ?? $program->prayer_voice_script ?? ''));
        if ($template === '') {
            $template = trim((string) $program->prayer_text_template);
        }

        if ($template === '') {
            $template = match ($lang) {
                'en' => "[ar]بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ، آَجَرَكَ اللَّهُ فِيمَا أَعْطَيْتَ وَبَارَكَ لَكَ فِيمَا أَبْقَيْتَ وَجَعَلَهُ لَكَ طَهُورًا.[/ar] "
                    . "[en]Dear {nama_en}, thank you for your generous donation of {nominal_en} to {program} via {lembaga}. "
                    . "O Allah, accept this charity, multiply its reward, bless their wealth and family, and protect them in this world and the hereafter. Ameen.[/en] "
                    . "[ar]رَبَّنَا تَقَبَّلْ مِنَّا إِنَّكَ أَنْتَ السَّمِيعُ الْعَلِيمُ، وَالْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ.[/ar]",
                'ar' => "[ar]بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ، السَّلَامُ عَلَيْكُمْ وَرَحْمَةُ اللَّهِ وَبَرَكَاتُهُ {nama}. "
                    . "آَجَرَكَ اللَّهُ فِيمَا أَعْطَيْتَ وَبَارَكَ لَكَ فِيمَا أَبْقَيْتَ وَجَعَلَهُ لَكَ طَهُورًا. "
                    . "اللَّهُمَّ بَارِكْ لَهُمْ فِي أَمْوَالِهِمْ وَأَعْمَارِهِمْ وَأَهْلِهِمْ عَلَى تَبَرُّعِهِمْ فِي بَرْنَامَجِ {program}. "
                    . "رَبَّنَا تَقَبَّلْ مِنَّا إِنَّكَ أَنْتَ السَّمِيعُ الْعَلِيمُ، وَالْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ.[/ar]",
                default => "[ar]بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ، آَجَرَكَ اللَّهُ فِيمَا أَعْطَيْتَ وَبَارَكَ لَكَ فِيمَا أَبْقَيْتَ وَجَعَلَهُ لَكَ طَهُورًا.[/ar] "
                    . "Ya Allah Ya Rahman Ya Rahim, limpahkanlah pahala dan keberkahan kepada keluarga {nama_sapaan} "
                    . "atas donasi pada program {program} sebesar {nominal_terbilang} yang disalurkan melalui {lembaga}. "
                    . "Berkahkanlah umurnya, sehatkanlah keluarganya, lancarkanlah rezekinya, dan jadikanlah harta yang tersisa penuh keberkahan dunia dan akhirat. "
                    . "[ar]رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ، وَالْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ.[/ar]",
            };
        }

        // Convert plain nominal differently inside explicit [en]...[/en] tags if admin used {nominal} there
        $rendered = preg_replace_callback('/\[en\](.*?)\[\/en\]/isu', function ($m) use ($spokenAmountEn) {
            return '[en]' . str_replace('{nominal}', $spokenAmountEn, $m[1]) . '[/en]';
        }, $template) ?? $template;

        return str_replace(
            ['{nama}', '{nama_sapaan}', '{nama_en}', '{program}', '{nominal}', '{nominal_terbilang}', '{nominal_en}', '{lembaga}'],
            [$cleanName, $addressedId, $addressedEn, $programTitle, $spokenAmountId, $spokenAmountId, $spokenAmountEn, $institution],
            $rendered
        );
    }

    /**
     * Split multilingual script into ordered TTS segments:
     * - [ar]...[/ar], [id]...[/id], [en]...[/en] force that language
     * - Any Arabic Unicode script outside tags automatically selects 'ar'
     * - Adjacent identical languages are merged cleanly
     *
     * @return array<int, array{lang: string, text: string}>
     */
    public function splitMultilingualSegments(string $text, string $defaultLang = 'id'): array
    {
        $defaultLang = in_array($defaultLang, ['id', 'ar', 'en'], true) ? $defaultLang : 'id';
        $blocks = preg_split('/(\[(?:ar|id|en)\].*?\[\/(?:ar|id|en)\])/isu', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [$text];

        $rawSegments = [];

        foreach ($blocks as $block) {
            if (preg_match('/^\[(ar|id|en)\](.*?)\[\/\1\]$/isu', trim($block), $m)) {
                $lang = strtolower($m[1]);
                $clean = $this->cleanSpokenText($m[2]);
                if ($clean !== '') {
                    $rawSegments[] = ['lang' => $lang, 'text' => $clean];
                }

                continue;
            }

            // Automatically detect contiguous Arabic script runs inside untagged text
            $parts = preg_split(
                '/([\p{Arabic}\p{Mn}\x{064B}-\x{065F}\x{0670}\x{060C}\x{061B}\x{061F}\s]*\p{Arabic}[\p{Arabic}\p{Mn}\x{064B}-\x{065F}\x{0670}\x{060C}\x{061B}\x{061F}\s]*)/u',
                $block,
                -1,
                PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
            ) ?: [$block];

            foreach ($parts as $part) {
                $clean = $this->cleanSpokenText($part);
                if ($clean === '') {
                    continue;
                }
                $lang = preg_match('/\p{Arabic}/u', $clean) ? 'ar' : $defaultLang;
                $rawSegments[] = ['lang' => $lang, 'text' => $clean];
            }
        }

        // Merge consecutive segments sharing the same language
        $merged = [];
        foreach ($rawSegments as $seg) {
            $lastIndex = count($merged) - 1;
            if ($lastIndex >= 0 && $merged[$lastIndex]['lang'] === $seg['lang']) {
                $merged[$lastIndex]['text'] = trim($merged[$lastIndex]['text'] . ' ' . $seg['text']);
            } else {
                $merged[] = $seg;
            }
        }

        return array_slice($merged, 0, 12);
    }

    public function resolveVoiceId(string $lang, string $gender = 'male'): string
    {
        if ($gender === 'female') {
            return match ($lang) {
                'ar' => 'ar-SA-ZariyahNeural',
                'en' => 'en-US-JennyNeural',
                default => 'id-ID-GadisNeural',
            };
        }

        return match ($lang) {
            'ar' => 'ar-SA-HamedNeural',
            'en' => 'en-US-AndrewNeural',
            default => 'id-ID-ArdiNeural',
        };
    }

    /**
     * Gentle, unhurried "khusyu" rate & matched pitch per language and gender.
     *
     * @return array{0: string, 1: string}
     */
    public function resolveProsody(string $lang, string $gender = 'male'): array
    {
        if ($gender === 'female') {
            return match ($lang) {
                'ar' => ['-14%', '-3Hz'],
                'en' => ['-11%', '-2Hz'],
                default => ['-11%', '-2Hz'],
            };
        }

        return match ($lang) {
            'ar' => ['-15%', '-5Hz'],
            'en' => ['-11%', '-3Hz'],
            default => ['-11%', '-3Hz'],
        };
    }

    /**
     * Synthesize all multilingual segments and concatenate into one MP3.
     *
     * @param array<int, array{lang: string, text: string}> $segments
     * @param array<int, string> $tmpFiles
     */
    protected function synthesizeMultilingualAudio(
        array $segments,
        string $gender,
        string $outputAbsolute,
        string $tmpDir,
        array &$tmpFiles
    ): bool {
        $segmentPaths = [];

        foreach ($segments as $idx => $seg) {
            $segPath = $tmpDir . DIRECTORY_SEPARATOR . 'seg-' . $idx . '-' . Str::random(8) . '.mp3';
            $tmpFiles[] = $segPath;
            $voice = $this->resolveVoiceId($seg['lang'], $gender);
            [$rate, $pitch] = $this->resolveProsody($seg['lang'], $gender);

            if (! $this->synthesizeSegment($seg['text'], $voice, $segPath, $rate, $pitch)) {
                return false;
            }

            $segmentPaths[] = $segPath;
        }

        return $this->mergeAudioFiles($segmentPaths, $outputAbsolute, 0.45, true);
    }

    protected function synthesizeSegment(
        string $text,
        string $voice,
        string $outputPath,
        ?string $rate = null,
        ?string $pitch = null
    ): bool {
        $rateArg = $rate ?? (string) config('services.prayer_voice.tts_rate', '-11%');
        $pitchArg = $pitch ?? '-3Hz';

        // 1. Primary: pure-PHP Edge-TTS WebSocket client (works on shared hosting without Python/proc_open)
        $edgeClient = app(EdgeTtsClient::class);
        if ($edgeClient->synthesize($text, $voice, $outputPath, $rateArg, $pitchArg)) {
            return true;
        }

        // If Microsoft's Indonesian voice drops transiently, retry with matching multilingual neural fallback
        $fallbackVoice = match ($voice) {
            'id-ID-ArdiNeural' => 'en-US-AndrewMultilingualNeural',
            'id-ID-GadisNeural' => 'en-US-AvaMultilingualNeural',
            default => null,
        };
        if ($fallbackVoice && $edgeClient->synthesize($text, $fallbackVoice, $outputPath, $rateArg, $pitchArg)) {
            return true;
        }

        // 2. Fallback: local Python edge-tts binary if installed
        $python = $this->findPython();
        if (! $python) {
            Log::warning('Sintesis voice doa gagal lewat EdgeTtsClient dan Python binary tidak tersedia.', [
                'voice' => $voice,
            ]);

            return false;
        }

        $process = new Process([
            $python,
            '-m',
            'edge_tts',
            '--voice',
            $voice,
            '--rate=' . $rateArg,
            '--pitch=' . $pitchArg,
            '--text',
            $text,
            '--write-media',
            $outputPath,
        ], null, $this->buildSubprocessEnv());
        $process->setTimeout(25);
        $process->run();

        if (! $process->isSuccessful() || ! file_exists($outputPath) || filesize($outputPath) < 512) {
            Log::warning('TTS voice segmen gagal dieksekusi.', [
                'voice' => $voice,
                'exit' => $process->getExitCode(),
                'stderr' => Str::limit($process->getErrorOutput(), 1500),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Merge 1..N audio files with matched loudness, breathing pauses, and optional soft warmth mastering.
     * Falls back cleanly to pure-PHP MP3 frame concatenation on shared hosting without FFmpeg.
     *
     * @param array<int, string> $inputPaths
     */
    protected function mergeAudioFiles(
        array $inputPaths,
        string $outputPath,
        float $gapSeconds = 0.45,
        bool $applyWarmMaster = true
    ): bool {
        $inputPaths = array_values(array_filter($inputPaths, fn ($p) => file_exists($p)));
        if (empty($inputPaths)) {
            return false;
        }

        $ffmpeg = $this->findFfmpeg();
        if (! $ffmpeg) {
            return $this->mergeMp3PurePhp($inputPaths, $outputPath, $gapSeconds);
        }

        $args = [$ffmpeg, '-y'];
        foreach ($inputPaths as $path) {
            $args[] = '-i';
            $args[] = $path;
        }

        $filters = [];
        $concatInputs = [];
        $gapFormatted = number_format($gapSeconds, 2, '.', '');

        foreach ($inputPaths as $i => $_path) {
            $filters[] = "[{$i}:a]aresample=44100,aformat=sample_fmts=fltp:channel_layouts=mono,dynaudnorm=f=150:g=11[a{$i}]";
            $concatInputs[] = "[a{$i}]";

            if ($i < count($inputPaths) - 1 && $gapSeconds > 0) {
                $filters[] = "anullsrc=r=44100:cl=mono:d={$gapFormatted}[sil{$i}]";
                $concatInputs[] = "[sil{$i}]";
            }
        }

        $concatCount = count($concatInputs);
        $masterChain = $applyWarmMaster
            ? ',lowpass=f=6800,bass=g=2.0:f=180,treble=g=-2.5:f=4200,aecho=0.8:0.88:32:0.08'
            : '';

        $filters[] = implode('', $concatInputs) . "concat=n={$concatCount}:v=0:a=1{$masterChain}[out]";

        $args[] = '-filter_complex';
        $args[] = implode(';', $filters);
        $args[] = '-map';
        $args[] = '[out]';
        $args[] = '-c:a';
        $args[] = 'libmp3lame';
        $args[] = '-b:a';
        $args[] = '64k';
        $args[] = $outputPath;

        $process = new Process($args, null, $this->buildSubprocessEnv());
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            Log::warning('FFmpeg gagal menggabungkan audio doa.', [
                'exit' => $process->getExitCode(),
                'stderr' => Str::limit($process->getErrorOutput(), 1500),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Pure-PHP MP3 frame concatenation fallback for shared hosting without FFmpeg.
     *
     * @param array<int, string> $inputPaths
     */
    protected function mergeMp3PurePhp(array $inputPaths, string $outputPath, float $gapSeconds = 0.45): bool
    {
        foreach ($inputPaths as $path) {
            if (! str_ends_with(strtolower($path), '.mp3')) {
                Log::info('Pure-PHP merge hanya mendukung format MP3 saat FFmpeg tidak tersedia.', ['file' => basename($path)]);

                return false;
            }
        }

        if (count($inputPaths) === 1) {
            return @copy($inputPaths[0], $outputPath);
        }

        $strippedClips = [];
        $allEdge24k48k = true;

        foreach ($inputPaths as $path) {
            $raw = @file_get_contents($path);
            if ($raw === false || strlen($raw) < 128) {
                return false;
            }
            $frames = $this->stripMp3MetadataTags($raw);
            if (strlen($frames) < 128) {
                return false;
            }
            if (substr($frames, 0, 3) !== "\xFF\xF3\x64") {
                $allEdge24k48k = false;
            }
            $strippedClips[] = $frames;
        }

        // Insert brief 24kHz 48kbps mono MPEG-2 Layer 3 silence frames (24ms / 144B each) only when streams match
        $silenceChunk = '';
        if ($allEdge24k48k && $gapSeconds > 0) {
            $frameCount = max(1, min(30, (int) round($gapSeconds / 0.024)));
            $silentFrame = "\xFF\xF3\x64\xC4" . str_repeat("\x00", 140);
            $silenceChunk = str_repeat($silentFrame, $frameCount);
        }

        $combined = implode($silenceChunk, $strippedClips);
        $dir = dirname($outputPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $written = @file_put_contents($outputPath, $combined);

        return $written !== false && $written >= 512;
    }

    protected function stripMp3MetadataTags(string $data): string
    {
        if (strlen($data) >= 10 && str_starts_with($data, 'ID3')) {
            $flags = ord($data[5]);
            $tagSize = ((ord($data[6]) & 0x7F) << 21)
                | ((ord($data[7]) & 0x7F) << 14)
                | ((ord($data[8]) & 0x7F) << 7)
                | (ord($data[9]) & 0x7F);
            $headerLen = 10 + $tagSize + (($flags & 0x10) !== 0 ? 10 : 0);
            if ($headerLen < strlen($data)) {
                $data = substr($data, $headerLen);
            }
        }

        if (strlen($data) > 128 && substr($data, -128, 3) === 'TAG') {
            $data = substr($data, 0, -128);
        }

        $len = strlen($data);
        for ($i = 0; $i < $len - 1; $i++) {
            if (ord($data[$i]) === 0xFF && (ord($data[$i + 1]) & 0xE0) === 0xE0) {
                return $i > 0 ? substr($data, $i) : $data;
            }
        }

        return $data;
    }

    /**
     * Preserve essential OS & UTF-8 environment variables when spawned from `php artisan serve`.
     *
     * @return array<string, string>
     */
    protected function buildSubprocessEnv(): array
    {
        $keys = [
            'PATH', 'Path', 'SYSTEMROOT', 'SystemRoot', 'WINDIR', 'windir',
            'TEMP', 'TMP', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA',
            'HOMEDRIVE', 'HOMEPATH', 'HOME', 'SSL_CERT_FILE', 'SSL_CERT_DIR',
        ];

        $env = [
            'PYTHONUTF8' => '1',
            'PYTHONIOENCODING' => 'utf-8',
        ];

        foreach ($keys as $k) {
            $val = getenv($k);
            if (is_string($val) && $val !== '') {
                $env[$k] = $val;
            } elseif (isset($_SERVER[$k]) && is_string($_SERVER[$k]) && $_SERVER[$k] !== '') {
                $env[$k] = $_SERVER[$k];
            }
        }

        return $env;
    }

    protected function sanitizeName(string $name): string
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s\.\'\-]+/u', ' ', strip_tags($name)) ?? '';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');

        return Str::limit($clean, 60, '');
    }

    protected function sanitizePlainText(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
    }

    protected function cleanSpokenText(string $text): string
    {
        $clean = preg_replace('/[\*\_\#\`~]+/u', '', strip_tags($text)) ?? '';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');

        return preg_match('/[\p{L}\p{N}]/u', $clean) ? $clean : '';
    }

    protected function addressIndonesian(string $cleanName, ?string $gender, bool $isAnonymous): string
    {
        if ($isAnonymous || $cleanName === '') {
            return 'Sahabat Dermawan, Hamba Allah';
        }

        return match ($gender) {
            'L' => "Bapak {$cleanName}",
            'P' => "Ibu {$cleanName}",
            default => "Bapak atau Ibu {$cleanName}",
        };
    }

    protected function addressEnglish(string $cleanName, ?string $gender, bool $isAnonymous): string
    {
        if ($isAnonymous || $cleanName === '') {
            return 'generous donor';
        }

        return match ($gender) {
            'L' => "Mr. {$cleanName}",
            'P' => "Ms. {$cleanName}",
            default => $cleanName,
        };
    }

    public function findPython(): ?string
    {
        $configured = config('services.prayer_voice.python_bin');
        if (is_string($configured) && $configured !== '' && is_executable($configured)) {
            return $configured;
        }

        $finder = new ExecutableFinder();
        $found = $finder->find('python') ?: $finder->find('python3');
        if ($found) {
            return $found;
        }

        foreach (['C:\\Python312\\python.exe', 'C:\\Python311\\python.exe', '/usr/bin/python3'] as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function findFfmpeg(): ?string
    {
        $configured = config('services.prayer_voice.ffmpeg_bin');
        if (is_string($configured) && $configured !== '' && file_exists($configured)) {
            return $configured;
        }

        $finder = new ExecutableFinder();
        $found = $finder->find('ffmpeg');
        if ($found) {
            return $found;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $localAppData = getenv('LOCALAPPDATA') ?: 'C:\\Users\\hp 440 G7\\AppData\\Local';
            $matches = glob($localAppData . '\\Microsoft\\WinGet\\Packages\\Gyan.FFmpeg*\\*\\bin\\ffmpeg.exe') ?: [];
            if (! empty($matches) && file_exists($matches[0])) {
                return $matches[0];
            }
        }

        foreach (['C:\\ffmpeg\\bin\\ffmpeg.exe', '/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg'] as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
