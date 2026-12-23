<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * نسخة احتياطية قبل أي رفع: الداتابيز + ملفات الموقع، في فولدر بره public_html
 * (~/khadamaty-backups) عشان ماتتحمّلش من الويب.
 *
 * - الداتابيز: mysqldump (أو نسخة ملف SQLite محلياً). بيانات الدخول بتتقرا من config ومابتتطبعش.
 * - الملفات: zip لـ public_html (بـ ZipArchive) من غير vendor وnode_modules وكاش الإطار والـ zips.
 */
class BackupSite extends Command
{
    protected $signature = 'khadamaty:backup {--db-only : الداتابيز بس} {--files-only : الملفات بس} {--dir= : فولدر الحفظ} {--root= : فولدر الملفات (الافتراضي public_html)}';

    protected $description = 'نسخة احتياطية للداتابيز والملفات قبل الرفع';

    public function handle(): int
    {
        $dir = $this->option('dir') ?: $this->defaultDir();
        if (! is_dir($dir) && ! @mkdir($dir, 0700, true)) {
            $this->error('مقدرتش أعمل فولدر النسخ.');

            return self::FAILURE;
        }

        // قفل: لو نسخة شغّالة (مثلاً cron اتكرر) بنخرج من غير ما نبدأ تانية.
        $lock = fopen("{$dir}/.backup.lock", 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            $this->warn('فيه نسخة احتياطية شغّالة دلوقتي.');

            return self::SUCCESS;
        }

        $stamp = now()->format('Ymd-His');
        $ok = true;

        if (! $this->option('files-only')) {
            $ok = $this->backupDatabase($dir, $stamp);
        }
        if (! $this->option('db-only')) {
            $ok = $this->backupFiles($dir, $stamp) && $ok;
        }

        flock($lock, LOCK_UN);
        fclose($lock);

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /** ~/khadamaty-backups (فوق public_html). */
    protected function defaultDir(): string
    {
        $home = getenv('HOME') ?: dirname(base_path(), 4);

        return rtrim($home, '/\\') . DIRECTORY_SEPARATOR . 'khadamaty-backups';
    }

    protected function backupDatabase(string $dir, string $stamp): bool
    {
        $name = config('database.default');
        $c = config("database.connections.{$name}");

        if (($c['driver'] ?? null) === 'sqlite') {
            $target = "{$dir}/db-{$stamp}.sqlite";
            $ok = @copy($c['database'], $target);

            return $this->report('الداتابيز (SQLite)', $ok ? $target : null);
        }

        if (! in_array($c['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error('نوع الداتابيز مش مدعوم في النسخ.');

            return false;
        }

        $target = "{$dir}/db-{$stamp}.sql.gz";
        $cmd = ['mysqldump', '--single-transaction', '--quick', '--no-tablespaces', '--routines',
            '--default-character-set=utf8mb4',
            '-h', (string) ($c['host'] ?? '127.0.0.1'), '-P', (string) ($c['port'] ?? 3306),
            '-u', (string) $c['username'], (string) $c['database']];

        // الباسورد في متغيّر بيئة للعملية بس (مش في سطر الأوامر ولا في المخرجات).
        $dump = new Process($cmd, null, ['MYSQL_PWD' => (string) ($c['password'] ?? '')], null, 600);
        $out = gzopen($target, 'wb6');
        $dump->run(function ($type, $buffer) use ($out) {
            if ($type === Process::OUT) {
                gzwrite($out, $buffer);
            }
        });
        gzclose($out);

        if (! $dump->isSuccessful()) {
            @unlink($target);
            $this->error('mysqldump فشل: ' . trim(mb_substr($dump->getErrorOutput(), 0, 300)));

            return false;
        }

        return $this->report('الداتابيز', $target);
    }

    protected function backupFiles(string $dir, string $stamp): bool
    {
        $root = rtrim($this->option('root') ?: dirname(base_path()), '/\\'); // public_html على السيرفر
        $target = "{$dir}/files-{$stamp}.zip";

        // ZipArchive (PHP نفسه) — السيرفر مفيهوش tar ولا proc_open.
        if (! class_exists(\ZipArchive::class)) {
            $this->error('ZipArchive مش متاح.');

            return false;
        }

        $skip = ['laravel/vendor/', 'laravel/node_modules/', 'laravel/storage/framework/', 'laravel/storage/logs/'];
        $zip = new \ZipArchive();
        if ($zip->open($target, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            $this->error('مقدرتش أفتح ملف الـ zip.');

            return false;
        }

        $count = 0;
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $file) {
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            if ($file->isLink()) {
                continue;
            }
            foreach ($skip as $s) {
                if (str_starts_with($rel . '/', $s)) {
                    continue 2;
                }
            }
            if ($file->isDir()) {
                $zip->addEmptyDir($rel);
            } elseif (! str_ends_with(strtolower($rel), '.zip')) {
                $zip->addFile($file->getPathname(), $rel);
                $count++;
            }
        }

        if (! $zip->close()) {
            @unlink($target);
            $this->error('فشل حفظ الـ zip.');

            return false;
        }

        $this->line("عدد الملفات: {$count}");

        return $this->report('الملفات', $target);
    }

    protected function report(string $label, ?string $file): bool
    {
        if (! $file || ! is_file($file) || filesize($file) === 0) {
            $this->error("{$label}: النسخة فشلت.");

            return false;
        }

        $this->info("{$label}: " . $file . ' (' . round(filesize($file) / 1024) . ' KB)');

        return true;
    }
}
