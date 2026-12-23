<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * نسخة احتياطية قبل أي رفع: الداتابيز + ملفات الموقع، في فولدر بره public_html
 * (~/khadamaty-backups) عشان ماتتحمّلش من الويب.
 *
 * - الداتابيز: mysqldump (أو نسخة ملف SQLite محلياً). بيانات الدخول بتتقرا من config ومابتتطبعش.
 * - الملفات: tar.gz لـ public_html من غير vendor وnode_modules وكاش الإطار والـ zips.
 */
class BackupSite extends Command
{
    protected $signature = 'khadamaty:backup {--db-only : الداتابيز بس} {--dir= : فولدر الحفظ}';

    protected $description = 'نسخة احتياطية للداتابيز والملفات قبل الرفع';

    public function handle(): int
    {
        $dir = $this->option('dir') ?: $this->defaultDir();
        if (! is_dir($dir) && ! @mkdir($dir, 0700, true)) {
            $this->error('مقدرتش أعمل فولدر النسخ.');

            return self::FAILURE;
        }

        $stamp = now()->format('Ymd-His');
        $ok = $this->backupDatabase($dir, $stamp);

        if (! $this->option('db-only')) {
            $ok = $this->backupFiles($dir, $stamp) && $ok;
        }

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
        $root = dirname(base_path()); // public_html
        $target = "{$dir}/files-{$stamp}.tar.gz";

        $tar = new Process(['tar', '-czf', $target,
            '--exclude=./laravel/vendor', '--exclude=./laravel/node_modules',
            '--exclude=./laravel/storage/framework', '--exclude=./laravel/storage/logs',
            '--exclude=*.zip', '-C', $root, '.'], null, null, null, 1200);
        $tar->run();

        if (! $tar->isSuccessful()) {
            @unlink($target);
            $this->error('tar فشل: ' . trim(mb_substr($tar->getErrorOutput(), 0, 300)));

            return false;
        }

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
