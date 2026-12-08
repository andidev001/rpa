<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class BackupRestoreController extends Controller
{
    private function isMysql(): bool
    {
        $driver = DB::connection()->getDriverName();

        return in_array($driver, ['mysql', 'mariadb'], true);
    }

    private function backupExt(): string
    {
        return $this->isMysql() ? '.sql' : '.sqlite';
    }

    private function backupDir(): string
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    private function chunkDir(): string
    {
        $dir = storage_path('app/backups/chunks');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    private function sanitizeFilename(string $filename): string
    {
        return basename($filename);
    }

    /**
     * Copy file using low-memory streaming (safe for large databases, no RAM spike).
     */
    private function streamCopy(string $source, string $destination): bool
    {
        $in = @fopen($source, 'rb');
        if (!$in) {
            return false;
        }
        $out = @fopen($destination, 'wb');
        if (!$out) {
            fclose($in);
            return false;
        }

        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        return true;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        return number_format($bytes / 1024, 1) . ' KB';
    }

    private function getActiveDbSizeBytes(): int
    {
        if ($this->isMysql()) {
            try {
                $dbName = DB::connection()->getDatabaseName();
                $row = DB::selectOne(
                    'SELECT COALESCE(SUM(data_length + index_length), 0) AS total_bytes FROM information_schema.TABLES WHERE table_schema = ?',
                    [$dbName]
                );

                return (int) ($row->total_bytes ?? 0);
            } catch (\Throwable $e) {
                return 0;
            }
        }

        $dbPath = config('database.connections.sqlite.database');

        return ($dbPath && file_exists($dbPath)) ? (int) filesize($dbPath) : 0;
    }

    /**
     * Pure-PHP streaming MySQL/MariaDB backup (no exec/mysqldump needed — works on aaPanel/shared hosting).
     */
    private function dumpMysqlToFile(string $targetPath): void
    {
        $fp = @fopen($targetPath, 'wb');
        if (!$fp) {
            throw new \RuntimeException('Tidak dapat membuat file backup di folder storage/app/backups.');
        }

        try {
            $pdo = DB::connection()->getPdo();
            $dbName = DB::connection()->getDatabaseName();

            fwrite($fp, "-- RPA Database Backup (MySQL)\n");
            fwrite($fp, "-- Database: `{$dbName}`\n");
            fwrite($fp, "-- Generated: " . now()->toDateTimeString() . "\n\n");
            fwrite($fp, "SET NAMES utf8mb4;\n");
            fwrite($fp, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($fp, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

            $tables = DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");

            foreach ($tables as $tableRow) {
                $values = array_values((array) $tableRow);
                $table = $values[0];
                $escapedTable = str_replace('`', '``', $table);

                fwrite($fp, "-- ----------------------------\n");
                fwrite($fp, "-- Table structure for `{$escapedTable}`\n");
                fwrite($fp, "-- ----------------------------\n");
                fwrite($fp, "DROP TABLE IF EXISTS `{$escapedTable}`;\n");

                $createRow = (array) DB::selectOne("SHOW CREATE TABLE `{$escapedTable}`");
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';
                fwrite($fp, $createSql . ";\n\n");

                // Stream rows in batches of 100 to keep memory low
                $batch = [];
                $columnsSql = null;

                foreach (DB::table($table)->cursor() as $record) {
                    $rowArr = (array) $record;
                    if ($columnsSql === null) {
                        $cols = array_map(fn ($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($rowArr));
                        $columnsSql = implode(', ', $cols);
                    }

                    $vals = [];
                    foreach ($rowArr as $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } elseif (is_bool($val)) {
                            $vals[] = $val ? '1' : '0';
                        } elseif (is_int($val) || is_float($val)) {
                            $vals[] = (string) $val;
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }

                    $batch[] = '(' . implode(', ', $vals) . ')';

                    if (count($batch) >= 100) {
                        fwrite($fp, "INSERT INTO `{$escapedTable}` ({$columnsSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }

                if (!empty($batch)) {
                    fwrite($fp, "INSERT INTO `{$escapedTable}` ({$columnsSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }

                fwrite($fp, "\n");
            }

            fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } finally {
            fclose($fp);
        }
    }

    /**
     * Pure-PHP streaming MySQL/MariaDB SQL restore (respects quoted strings & semicolons).
     */
    private function restoreMysqlFromFile(string $sourcePath): void
    {
        $fp = @fopen($sourcePath, 'rb');
        if (!$fp) {
            throw new \RuntimeException('File backup SQL tidak dapat dibaca.');
        }

        $pdo = DB::connection()->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        try {
            $statement = '';
            $inSingleQuote = false;
            $inDoubleQuote = false;
            $escaped = false;

            while (($line = fgets($fp)) !== false) {
                $trimmed = ltrim($line);

                // Skip single-line SQL comments when outside quotes
                if (!$inSingleQuote && !$inDoubleQuote) {
                    if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                        continue;
                    }
                }

                $len = strlen($line);
                for ($i = 0; $i < $len; $i++) {
                    $ch = $line[$i];
                    $statement .= $ch;

                    if ($escaped) {
                        $escaped = false;
                        continue;
                    }

                    if ($ch === '\\' && ($inSingleQuote || $inDoubleQuote)) {
                        $escaped = true;
                        continue;
                    }

                    if ($ch === "'" && !$inDoubleQuote) {
                        $inSingleQuote = !$inSingleQuote;
                    } elseif ($ch === '"' && !$inSingleQuote) {
                        $inDoubleQuote = !$inDoubleQuote;
                    } elseif ($ch === ';' && !$inSingleQuote && !$inDoubleQuote) {
                        $sql = trim($statement);
                        if ($sql !== '' && $sql !== ';') {
                            $pdo->exec($sql);
                        }
                        $statement = '';
                    }
                }
            }

            $remaining = trim($statement);
            if ($remaining !== '' && $remaining !== ';') {
                $pdo->exec($remaining);
            }
        } finally {
            fclose($fp);
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            } catch (\Throwable $e) {
                // Ignore cleanup error
            }
        }
    }

    private function validateUploadedBackup(string $filePath): ?string
    {
        if ($this->isMysql()) {
            $sample = (string) @file_get_contents($filePath, false, null, 0, 4096);
            if (trim($sample) === '' || str_starts_with($sample, "SQLite format 3\0")) {
                return 'File tidak valid. Server ini menggunakan MySQL — pastikan file backup berformat .sql yang sah.';
            }
            if (!preg_match('/(CREATE\s+TABLE|INSERT\s+INTO|DROP\s+TABLE|SET\s+FOREIGN_KEY_CHECKS|--\s*RPA)/i', $sample)) {
                return 'Isi file tidak dikenali sebagai backup SQL yang sah.';
            }

            return null;
        }

        $header = @file_get_contents($filePath, false, null, 0, 16);
        if ($header !== "SQLite format 3\0") {
            return 'File tidak valid. Pastikan file adalah backup database SQLite (.sqlite) yang sah.';
        }

        return null;
    }

    public function index()
    {
        $isMysql = $this->isMysql();
        $dbDriverLabel = $isMysql ? 'MySQL / MariaDB' : 'SQLite';
        $backupExt = $this->backupExt();
        $dbSizeLabel = $this->formatBytes($this->getActiveDbSizeBytes());
        $backupCount = count(glob($this->backupDir() . DIRECTORY_SEPARATOR . '*' . $backupExt) ?: []);

        return view('modules.settings.backup', compact('dbSizeLabel', 'backupCount', 'dbDriverLabel', 'backupExt'));
    }

    public function datatable()
    {
        $ext = $this->backupExt();
        $files = glob($this->backupDir() . DIRECTORY_SEPARATOR . '*' . $ext) ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $rows = collect($files)->map(function ($path) {
            $name = basename($path);
            return [
                'filename' => $name,
                'created_at' => date('d M Y, H:i:s', filemtime($path)),
                'size' => $this->formatBytes((int) filesize($path)),
                'timestamp' => filemtime($path),
            ];
        });

        return DataTables::of($rows)
            ->editColumn('filename', fn ($r) => '<span class="font-mono font-semibold text-slate-800">' . e($r['filename']) . '</span>')
            ->addColumn('action', function ($r) {
                $dlUrl = route('settings.backup.download-safe', ['f' => base64_encode($r['filename'])]);
                $restoreUrl = route('settings.backup.restore-file', ['filename' => $r['filename']]);
                $delUrl = route('settings.backup.destroy', ['filename' => $r['filename']]);

                $dlIcon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>';
                $resIcon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>';
                $delIcon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>';

                return '<div class="flex items-center justify-end gap-1.5">'
                    . '<a href="' . e($dlUrl) . '" title="Download Backup" class="icon-btn icon-btn-emerald">' . $dlIcon . '</a>'
                    . '<button type="button" title="Restore Database" onclick="rpaAction(\'' . e($restoreUrl) . '\', \'POST\', \'Restore Database?\', \'Database saat ini akan diganti dengan backup ' . e($r['filename']) . '. Backup pengaman otomatis akan dibuat terlebih dahulu.\', true)" class="icon-btn icon-btn-amber">' . $resIcon . '</button>'
                    . '<button type="button" title="Hapus Backup" onclick="rpaAction(\'' . e($delUrl) . '\', \'DELETE\', \'Hapus File Backup?\', \'File ' . e($r['filename']) . ' akan dihapus permanen.\', true)" class="icon-btn icon-btn-rose">' . $delIcon . '</button>'
                    . '</div>';
            })
            ->rawColumns(['filename', 'action'])
            ->make(true);
    }

    public function create(Request $request)
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        try {
            if ($this->isMysql()) {
                $filename = 'backup_rpa_' . now()->format('Ymd_His') . '.sql';
                $target = $this->backupDir() . DIRECTORY_SEPARATOR . $filename;
                $this->dumpMysqlToFile($target);

                return $this->respondOk($request, 'Backup database MySQL ' . $filename . ' berhasil dibuat.', 'settings.backup');
            }

            $dbPath = config('database.connections.sqlite.database');
            if (!$dbPath || !file_exists($dbPath)) {
                return response()->json(['message' => 'File database SQLite tidak ditemukan.'], 422);
            }

            try {
                DB::statement('PRAGMA wal_checkpoint(TRUNCATE)');
            } catch (\Throwable $e) {
                // Ignore if not in WAL mode
            }

            $filename = 'backup_rpa_' . now()->format('Ymd_His') . '.sqlite';
            $target = $this->backupDir() . DIRECTORY_SEPARATOR . $filename;

            if (!$this->streamCopy($dbPath, $target)) {
                return response()->json(['message' => 'Gagal membuat file backup database.'], 500);
            }

            return $this->respondOk($request, 'Backup database ' . $filename . ' berhasil dibuat.', 'settings.backup');
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Gagal membuat backup: ' . $e->getMessage()], 500);
        }
    }

    public function downloadByQuery(Request $request)
    {
        $encoded = (string) $request->query('f', '');
        $decoded = base64_decode($encoded, true);
        abort_unless($decoded !== false && $decoded !== '', 404);

        return $this->download($decoded);
    }

    public function download(string $filename)
    {
        @set_time_limit(0);
        @ini_set('zlib.output_compression', 'Off');

        $safe = $this->sanitizeFilename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        $validExt = str_ends_with($safe, '.sqlite') || str_ends_with($safe, '.sql');

        abort_unless(file_exists($path) && $validExt, 404);

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        // Bungkus ke .zip agar bebas dari blokir WAF/ModSecurity (.sql) & ERR_HTTP2_PROTOCOL_ERROR di cPanel/LiteSpeed
        if (class_exists(\ZipArchive::class)) {
            $zipName = $safe . '.zip';
            $zipPath = $this->chunkDir() . DIRECTORY_SEPARATOR . 'dl_' . uniqid() . '.zip';
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                $zip->addFile($path, $safe);
                $zip->close();

                return response()->download($zipPath, $zipName, [
                    'Content-Type' => 'application/zip',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                ])->deleteFileAfterSend(true);
            }
        }

        return response()->download($path, $safe, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, no-transform',
        ]);
    }

    /**
     * Jika file upload berbentuk .zip (hasil download backup), otomatis ekstrak file .sql / .sqlite di dalamnya.
     */
    private function extractIfZip(string $filePath): array
    {
        $magic = (string) @file_get_contents($filePath, false, null, 0, 4);
        if ($magic !== "PK\x03\x04" || !class_exists(\ZipArchive::class)) {
            return [$filePath, null];
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [$filePath, null];
        }

        $ext = $this->backupExt();
        $extractedPath = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if ($entryName && str_ends_with(strtolower($entryName), $ext)) {
                $stream = $zip->getStream($entryName);
                if ($stream) {
                    $extractedPath = $this->chunkDir() . DIRECTORY_SEPARATOR . 'unzip_' . uniqid() . $ext;
                    $out = @fopen($extractedPath, 'wb');
                    if ($out) {
                        stream_copy_to_stream($stream, $out);
                        fclose($out);
                    }
                    fclose($stream);
                    break;
                }
            }
        }
        $zip->close();

        return $extractedPath ? [$extractedPath, $extractedPath] : [$filePath, null];
    }

    public function restoreFromFile(Request $request, string $filename)
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $safe = $this->sanitizeFilename($filename);
        $source = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        $ext = $this->backupExt();

        if (!file_exists($source) || !str_ends_with($safe, $ext)) {
            return response()->json(['message' => 'File backup tidak ditemukan atau format tidak sesuai koneksi database aktif (' . $ext . ').'], 404);
        }

        return $this->performRestore($request, $source, $safe);
    }

    /**
     * Chunked Upload Restore (1MB per request) — bypasses Nginx 413 & PHP upload_max_filesize / 504 timeout!
     */
    public function restoreChunk(Request $request)
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $validated = $request->validate([
            'upload_id' => 'required|alpha_dash|max:64',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1',
            'original_name' => 'required|string|max:180',
            'chunk' => 'required|file|max:2048',
        ]);

        try {
            $tempFile = $this->chunkDir() . DIRECTORY_SEPARATOR . $validated['upload_id'] . '.part';
            $chunkIndex = (int) $validated['chunk_index'];
            $totalChunks = (int) $validated['total_chunks'];

            $mode = $chunkIndex === 0 ? 'wb' : 'ab';
            $out = @fopen($tempFile, $mode);
            $in = @fopen($request->file('chunk')->getRealPath(), 'rb');

            if (!$out || !$in) {
                if ($out) fclose($out);
                if ($in) fclose($in);
                return response()->json(['message' => 'Gagal menulis potongan file backup.'], 500);
            }

            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);

            if ($chunkIndex + 1 < $totalChunks) {
                return response()->json([
                    'status' => 'chunk_ok',
                    'chunk_index' => $chunkIndex,
                    'total_chunks' => $totalChunks,
                ]);
            }

            [$restoreSource, $tempExtracted] = $this->extractIfZip($tempFile);

            $validationError = $this->validateUploadedBackup($restoreSource);
            if ($validationError !== null) {
                @unlink($tempFile);
                if ($tempExtracted) @unlink($tempExtracted);
                return response()->json(['message' => $validationError], 422);
            }

            $response = $this->performRestore($request, $restoreSource, $this->sanitizeFilename($validated['original_name']));
            @unlink($tempFile);
            if ($tempExtracted) @unlink($tempExtracted);

            return $response;
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Restore gagal: ' . $e->getMessage()], 500);
        }
    }

    public function restoreFromUpload(Request $request)
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $ext = $this->backupExt();
        $request->validate([
            'backup_file' => 'required|file|max:51200',
        ], [
            'backup_file.required' => 'Pilih file backup (' . $ext . ') terlebih dahulu.',
        ]);

        $file = $request->file('backup_file');
        $tempPath = $file->getRealPath();
        [$restoreSource, $tempExtracted] = $this->extractIfZip($tempPath);

        $validationError = $this->validateUploadedBackup($restoreSource);
        if ($validationError !== null) {
            if ($tempExtracted) @unlink($tempExtracted);
            return response()->json(['message' => $validationError], 422);
        }

        $resp = $this->performRestore($request, $restoreSource, $file->getClientOriginalName());
        if ($tempExtracted) @unlink($tempExtracted);

        return $resp;
    }

    public function destroy(Request $request, string $filename)
    {
        $safe = $this->sanitizeFilename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        $validExt = str_ends_with($safe, '.sqlite') || str_ends_with($safe, '.sql');

        if (file_exists($path) && $validExt) {
            @unlink($path);
        }

        return $this->respondOk($request, 'File backup ' . $safe . ' berhasil dihapus.');
    }

    private function performRestore(Request $request, string $sourcePath, string $label)
    {
        try {
            if ($this->isMysql()) {
                // Buat backup pengaman otomatis sebelum restore
                $safety = $this->backupDir() . DIRECTORY_SEPARATOR . 'pre_restore_' . now()->format('Ymd_His') . '.sql';
                $this->dumpMysqlToFile($safety);

                $this->restoreMysqlFromFile($sourcePath);

                return $this->respondOk($request, 'Database MySQL berhasil di-restore dari ' . $label . '.');
            }

            $dbPath = config('database.connections.sqlite.database');
            if (!$dbPath) {
                return response()->json(['message' => 'Koneksi database SQLite tidak dikonfigurasi.'], 422);
            }

            if (file_exists($dbPath)) {
                $safety = $this->backupDir() . DIRECTORY_SEPARATOR . 'pre_restore_' . now()->format('Ymd_His') . '.sqlite';
                $this->streamCopy($dbPath, $safety);
            }

            DB::disconnect();
            $ok = $this->streamCopy($sourcePath, $dbPath);
            DB::reconnect();

            if (!$ok) {
                return response()->json(['message' => 'Gagal melakukan restore database.'], 500);
            }

            return $this->respondOk($request, 'Database berhasil di-restore dari ' . $label . '.');
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Terjadi kesalahan saat restore: ' . $e->getMessage()], 500);
        }
    }
}
