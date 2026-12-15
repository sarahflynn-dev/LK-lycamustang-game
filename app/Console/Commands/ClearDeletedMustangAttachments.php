<?php

namespace App\Console\Commands;

use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangCurrency;
use App\Models\Mustang\MustangFeature;
use App\Models\Mustang\MustangImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearDeletedMustangAttachments extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clear-deleted-mustang-attachments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clears any currently remaining mustang attachments (features and currency) so that they can be deleted.';

    /**
     * Create a new command instance.
     */
    public function __construct() {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle() {
        // Get deleted mustang IDs
        $deletedMustangIds = DB::table('mustangs')->whereNotNull('deleted_at')->pluck('id');

        // Delete their held currencies
        MustangCurrency::whereIn('mustang_id', $deletedMustangIds)->delete();

        // Delete their mustang images
        MustangImage::whereIn('mustang_id', $deletedMustangIds)->delete();

        // Get all deleted mustang images
        $deletedImageIds = DB::table('mustang_images')->whereNotNull('deleted_at')->pluck('id');

        // Delete their features
        MustangFeature::whereIn('mustang_image_id', $deletedImageIds)->delete();
    }
}
