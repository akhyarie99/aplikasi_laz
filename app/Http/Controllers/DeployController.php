<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\HadithSeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DeployController extends Controller
{
    /**
     * Serve files from storage/app/public when shared hosting cannot create the public/storage symlink.
     */
    public function storageFallback(string $path): BinaryFileResponse
    {
        $baseDir = realpath(storage_path('app/public'));
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($path, '/\\'));
        $candidate = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $normalized) : false;

        if (! $baseDir || ! $candidate || ! str_starts_with($candidate, $baseDir . DIRECTORY_SEPARATOR) || ! is_file($candidate)) {
            abort(404);
        }

        return response()->file($candidate, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Browser-based one-click installer for shared hosting without SSH/terminal access.
     */
    public function setup(Request $request): Response
    {
        $expectedKey = (string) config('app.deploy_key', '');
        $providedKey = (string) $request->query('key', '');

        if ($expectedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            abort(404);
        }

        @set_time_limit(180);
        $steps = [];
        $hasError = false;

        // 1. Ensure writable runtime directories exist
        foreach ([
            storage_path('app/public'),
            storage_path('app/private'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
        ] as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
        }
        $steps[] = ['OK', 'Direktori storage & cache siap digunakan.'];

        // 2. Ensure SQLite database file exists if using sqlite
        if (config('database.default') === 'sqlite') {
            $sqlitePath = (string) config('database.connections.sqlite.database');
            if ($sqlitePath !== '' && $sqlitePath !== ':memory:' && ! file_exists($sqlitePath)) {
                @mkdir(dirname($sqlitePath), 0775, true);
                @touch($sqlitePath);
            }
        }

        // 3. Test DB connection & run migrations
        try {
            DB::connection()->getPdo();
            Artisan::call('migrate', ['--force' => true]);
            $steps[] = ['OK', 'Migrasi database berhasil dijalankan (' . trim(Artisan::output()) . ').'];
        } catch (Throwable $e) {
            $hasError = true;
            $steps[] = ['ERROR', 'Gagal koneksi / migrasi database: ' . $e->getMessage()];
        }

        // 4. Seed initial data if users table is still empty
        if (! $hasError) {
            try {
                if (User::count() === 0) {
                    Artisan::call('db:seed', ['--class' => UserSeeder::class, '--force' => true]);
                    Artisan::call('db:seed', ['--class' => FundCategorySeeder::class, '--force' => true]);
                    Artisan::call('db:seed', ['--class' => ProgramSeeder::class, '--force' => true]);
                    Artisan::call('db:seed', ['--class' => HadithSeeder::class, '--force' => true]);
                    $steps[] = ['OK', 'Data awal (Admin, Kategori, 6 Program, dan Hadits Harian) berhasil diisi.'];
                } else {
                    $steps[] = ['OK', 'Data user sudah tersedia (seeder dilewati agar data tidak tertimpa).'];
                }
            } catch (Throwable $e) {
                $hasError = true;
                $steps[] = ['ERROR', 'Seeder gagal: ' . $e->getMessage()];
            }
        }

        // 5. Try symlink public/storage (fallback route still works even if symlink() is disabled)
        try {
            $link = public_path('storage');
            $target = storage_path('app/public');
            if (! file_exists($link) && function_exists('symlink')) {
                @symlink($target, $link);
            }
            $steps[] = ['OK', file_exists($link) ? 'Symlink public/storage aktif.' : 'Symlink dinonaktifkan host, fallback route /storage aktif otomatis.'];
        } catch (Throwable) {
            $steps[] = ['OK', 'Fallback route /storage aktif otomatis.'];
        }

        // 6. Clear stale bootstrap caches
        try {
            Artisan::call('optimize:clear');
            $steps[] = ['OK', 'Cache konfigurasi & route berhasil disegarkan.'];
        } catch (Throwable) {
            // Non-fatal
        }

        $rowsHtml = '';
        foreach ($steps as [$status, $msg]) {
            $badgeColor = $status === 'OK' ? '#16a34a' : '#dc2626';
            $escaped = e($msg);
            $rowsHtml .= "<li style='margin:8px 0;'><strong style='color:{$badgeColor};'>[{$status}]</strong> {$escaped}</li>";
        }

        $securityNote = $hasError
            ? "<p style='color:#b91c1c;font-weight:bold;'>Periksa konfigurasi database di file <code>.env</code> Anda lalu muat ulang halaman ini.</p>"
            : "<div style='margin-top:16px;padding:12px 16px;background:#fef3c7;border:1px solid #f59e0b;border-radius:8px;font-size:13px;'>"
                . "<strong>PENTING (Keamanan):</strong> Setelah setup selesai, login ke <a href='/login'>/login</a> "
                . "(<code>admin@lazalazharcilacap.org</code> / <code>password123</code>), lalu segera <strong>ganti password</strong> dan hapus nilai <code>DEPLOY_KEY=</code> di file <code>.env</code> agar halaman setup ini tertutup."
                . "</div>";

        $html = "<!DOCTYPE html><html lang='id'><head><meta charset='utf-8'><title>Setup Hosting LAZ Al Azhar</title></head>"
            . "<body style='font-family:system-ui,sans-serif;max-width:720px;margin:40px auto;padding:24px;line-height:1.6;color:#0f172a;background:#f8fafc;'>"
            . "<div style='background:#fff;padding:28px;border-radius:16px;border:1px solid #e2e8f0;box-shadow:0 4px 20px rgba(0,0,0,0.05);'>"
            . "<h1 style='margin-top:0;color:#1d4ed8;font-size:22px;'>Setup Hosting Aplikasi LAZ Al Azhar</h1>"
            . "<ul style='padding-left:20px;'>{$rowsHtml}</ul>"
            . $securityNote
            . "<p style='margin-top:20px;'><a href='/' style='display:inline-block;padding:10px 18px;background:#2563eb;color:#fff;text-decoration:none;border-radius:10px;font-weight:bold;'>Buka Beranda Aplikasi →</a></p>"
            . "</div></body></html>";

        return response($html, $hasError ? 500 : 200)->header('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * Web Cron endpoint for shared hosting Cron Jobs (runs scheduler + drains queued jobs).
     */
    public function cron(Request $request): JsonResponse
    {
        $expectedKey = (string) config('app.cron_key', '');
        $providedKey = (string) $request->query('key', '');

        if ($expectedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            abort(404);
        }

        $lock = Cache::lock('web_cron_tick', 50);
        if (! $lock->get()) {
            return response()->json(['status' => 'busy']);
        }

        try {
            @set_time_limit(120);

            if ($request->boolean('clear_cache')) {
                Artisan::call('optimize:clear');

                $link = public_path('storage');
                $target = storage_path('app/public');
                if (! file_exists($link) && function_exists('symlink')) {
                    @symlink($target, $link);
                }

                return response()->json([
                    'status' => 'ok',
                    'cache_cleared' => true,
                    'storage_symlink_exists' => file_exists($link),
                    'filesystems_local_serve' => (bool) config('filesystems.disks.local.serve', false),
                    'ran_at' => now('Asia/Jakarta')->toIso8601String(),
                ]);
            }

            Artisan::call('schedule:run');
            $scheduleOutput = trim(Artisan::output());

            if (config('queue.default') !== 'sync') {
                Artisan::call('queue:work', [
                    '--stop-when-empty' => true,
                    '--tries' => 3,
                    '--max-time' => 45,
                ]);
            }

            return response()->json([
                'status' => 'ok',
                'ran_at' => now('Asia/Jakarta')->toIso8601String(),
                'schedule' => $scheduleOutput,
            ]);
        } finally {
            $lock->release();
        }
    }
}
