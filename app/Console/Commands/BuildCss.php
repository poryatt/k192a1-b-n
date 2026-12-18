<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BuildCss extends Command
{
    protected $signature = 'assets:css {--check : Fail if public/css/app.css is not up to date}';

    protected $description = 'Concatenate resources/css/*.css (filename order) into public/css/app.css';

    public function handle(): int
    {
        $files = glob(resource_path('css/*.css')) ?: [];
        sort($files, SORT_STRING);

        if ($files === []) {
            $this->error('No CSS sources found in resources/css.');

            return self::FAILURE;
        }

        $built = '';
        foreach ($files as $file) {
            $built .= file_get_contents($file);
        }

        $target = public_path('css/app.css');

        if ($this->option('check')) {
            $current = is_file($target) ? file_get_contents($target) : '';
            if ($current !== $built) {
                $this->error('public/css/app.css is stale. Run: php artisan assets:css');

                return self::FAILURE;
            }
            $this->info('public/css/app.css is up to date.');

            return self::SUCCESS;
        }

        file_put_contents($target, $built);
        $this->info('Built '.count($files).' files into public/css/app.css');

        return self::SUCCESS;
    }
}
