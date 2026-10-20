<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RunSchoolBackup extends Command
{
    protected $signature = 'school:backup';

    protected $description = 'Create an encrypted backup of the school database and files';

    public function handle(): int
    {
        if (blank(config('backup.backup.password'))) {
            $this->error('Configure BACKUP_ARCHIVE_PASSWORD antes de gerar backups.');

            return self::FAILURE;
        }

        return $this->call('backup:run', ['--disable-notifications' => true]);
    }
}