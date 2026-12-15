<?php

namespace App\Console\Commands;

use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangImage;
use Illuminate\Console\Command;
use Intervention\Image\Facades\Image;

class WatermarkOldImages extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'watermark-old-images';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retroactively watermarks mustang images.';

    /**
     * Create a new command instance.
     */
    public function __construct() {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        $this->info('************************');
        $this->info('* WATERMARK OLD IMAGES *');
        $this->info('************************'."\n");

        $this->info('This command can take a while to run. It will also overlay the watermark on *every* image, regardless if the watermark has previously been applied.');
        if ($this->confirm('Are you sure you want to continue?')) {
            // check if user wants to run it on all images or just active images
            $this->info('This command will only run on currently visible mustangs.');
            if ($this->confirm('Do you want to watermark all images or just active ones? Yes = All images.')) {
                $this->info('Watermarking all images...');
                $images = MustangImage::all();
            } else {
                $this->info('Watermarking active images...');
                $mustangs = Mustang::geno(0)->visible()->get();
                $images = MustangImage::whereIn('mustang_id', $mustangs->pluck('mustang_image_id'))->get();
            }
            $this->info('Found '.$images->count().' images to watermark.');
            $this->line('Beginning watermarking...');

            $service = new \App\Services\MustangManager;

            foreach ($images as $image) {
                $service->processImage($image);
                $service->makeThumbnail($image);
            }

            $this->info('Watermarking complete.');
        } else {
            $this->line('Bye.');
        }
    }
}
