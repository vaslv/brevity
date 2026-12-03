<?php

namespace App\Services\Links\Geo;

use GeoIp2\Database\Reader;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PharData;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Downloads and atomically installs the MaxMind GeoLite2-City database
 * (a .tar.gz that unpacks to a dated directory holding the .mmdb). Shared by
 * the geo:download-db command and the traffic-triggered auto-update, so it owns
 * the lock: any caller is serialized and never collides on the temp files or
 * the target. A running Octane worker keeps its already-open Reader until it
 * restarts (rename leaves the old inode readable) — acceptable, geo data moves
 * slowly.
 */
class GeoDatabaseDownloader
{
    // Well under LOCK_SECONDS so a slow download cannot outlive the lock, and
    // matched by the queue timeout chain (UpdateGeoDatabaseJob timeout 100 >
    // this plus extraction; see config/horizon.php supervisor-geo).
    private const DOWNLOAD_TIMEOUT_SECONDS = 75;

    private const LOCK_KEY = 'geo:download';

    private const LOCK_SECONDS = 1800;

    public function download(): GeoDownloadResult
    {
        if (! $this->isConfigured()) {
            return GeoDownloadResult::notConfigured();
        }

        try {
            $lock = Cache::lock(self::LOCK_KEY, self::LOCK_SECONDS);

            if (! $lock->get()) {
                return GeoDownloadResult::skipped('Another geo database download is in progress.');
            }

            try {
                return $this->run();
            } finally {
                $lock->release();
            }
        } catch (\Throwable $e) {
            // A cache-backend failure (e.g. redis down) around the lock must not
            // crash the command or the queued job — turn it into a Failed result
            // like any other download failure. run() already fails safe itself.
            report($e);

            return GeoDownloadResult::failed('Geo database download failed (lock): '.$this->redactLicenseKey($e->getMessage()));
        }
    }

    public function isConfigured(): bool
    {
        return config()->string('geo.license_key') !== '';
    }

    /**
     * Path (a phar:// URL) of the first .mmdb entry inside the archive, or null.
     */
    private function findDatabaseEntry(string $tarPath): ?string
    {
        foreach (new RecursiveIteratorIterator(new PharData($tarPath)) as $file) {
            if ($file instanceof SplFileInfo && strtolower($file->getExtension()) === 'mmdb') {
                return $file->getPathname();
            }
        }

        return null;
    }

    private function redactLicenseKey(string $message): string
    {
        $key = config()->string('geo.license_key');

        return $key === '' ? $message : str_replace($key, '********', $message);
    }

    private function run(): GeoDownloadResult
    {
        // PharData loads the ~60 MB GeoLite2-City .mmdb into memory to locate and
        // copy it out of the archive, peaking above the default 128M memory_limit.
        // In production (display_errors=Off) the resulting "allowed memory size
        // exhausted" fatal is silent AND aborts before the finally that releases
        // the download lock, wedging every later download on "already in
        // progress". Give the extraction room; the rare job runs alone on the
        // dedicated supervisor-geo worker, which recycles right after.
        ini_set('memory_limit', '512M');

        $targetPath = config()->string('geo.database_path');
        $dir = dirname($targetPath);
        File::ensureDirectoryExists($dir);

        // Temp paths live beside the target so the final move is a same-filesystem
        // rename (atomic). A unique suffix per run keeps a worker that downloads
        // more than once from reusing a phar-cached manifest of a deleted tar.
        $stem = $dir.'/.geoip-download-'.getmypid().'-'.uniqid();
        $tarPath = $stem.'.tar.gz';
        $tmpDbPath = $stem.'.mmdb';

        try {
            // sink streams the ~50 MB archive straight to disk instead of
            // buffering the whole body in the worker's memory (which, on top of
            // Guzzle's own buffer, risked an OOM that would leave the download
            // lock wedged).
            $response = Http::timeout(self::DOWNLOAD_TIMEOUT_SECONDS)->sink($tarPath)->get(config()->string('geo.download_url'), [
                'edition_id' => config()->string('geo.edition'),
                'license_key' => config()->string('geo.license_key'),
                'suffix' => 'tar.gz',
            ]);

            if ($response->failed()) {
                return GeoDownloadResult::failed('Download failed: HTTP '.$response->status().'.');
            }

            // Extract ONLY the .mmdb by streaming its archive entry to our own
            // temp path — other (attacker-controlled) entry paths are never
            // written to disk, so a crafted archive cannot traverse out of the
            // target directory. A corrupt archive throws and is handled below.
            $entry = $this->findDatabaseEntry($tarPath);

            if ($entry === null) {
                return GeoDownloadResult::failed('No .mmdb file was found in the archive.');
            }

            File::copy($entry, $tmpDbPath);

            // A well-formed tar can still hold a truncated or corrupt .mmdb.
            // Open it before installing so a bad download becomes a Failed result
            // (the existing database stays in place, the backoff engages) instead
            // of overwriting a good database with one that then throws on every
            // click. Throws on a corrupt file — handled by the catch below.
            (new Reader($tmpDbPath))->metadata();

            File::move($tmpDbPath, $targetPath);

            return GeoDownloadResult::success('Geo database installed at '.$targetPath.'.');
        } catch (\Throwable $e) {
            // Transport error, write failure, corrupt archive: never crash the
            // command/job, and leave the existing database untouched. The license
            // key rides in the request URL and Guzzle embeds the full effective
            // URL in transport-error messages, so redact it before it can reach
            // logs or the command output, and report a fresh exception so the
            // original's message and trace cannot leak it either.
            $message = $this->redactLicenseKey($e->getMessage());
            report(new RuntimeException('Geo database download failed ('.$e::class.'): '.$message));

            return GeoDownloadResult::failed('Geo database download failed: '.$message);
        } finally {
            File::delete([$tarPath, $tmpDbPath]);
        }
    }
}
