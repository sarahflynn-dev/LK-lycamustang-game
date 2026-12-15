<?php

namespace App\Console\Commands;

use App\Models\Mustang\MustangImage;
use App\Services\MustangManager;
use Illuminate\Console\Command;

class RebuildMustangThumbnails extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mustangs:rebuild-thumbnails';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remakes every mustang and Geno thumbnail from the whole of its image.';

    /**
     * Execute the console command.
     */
    public function handle() {
        $service = new MustangManager;
        $done = 0;
        $missing = 0;
        foreach (MustangImage::orderBy('id')->cursor() as $image) {
            if (!file_exists($image->imagePath.'/'.$image->imageFileName)) {
                $this->warn('Image #'.$image->id.' has no file, so it was skipped.');
                $missing++;
                continue;
            }
            $service->makeThumbnail($image);
            $done++;
        }
        $this->info('Remade '.$done.' thumbnail'.($done == 1 ? '' : 's').($missing ? ', skipped '.$missing : '').'.');

        return 0;
    }
}
