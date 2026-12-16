<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AddSiteSettings extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'add-site-settings';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Adds the default site settings.';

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
        $this->info('*********************');
        $this->info('* ADD SITE SETTINGS *');
        $this->info('*********************'."\n");

        $this->line("Adding site settings...existing entries will be skipped.\n");

        $this->addSiteSetting('is_registration_open', 1, '0: Registration closed, 1: Registration open. When registration is closed, invitation keys can still be used to register.');

        $this->addSiteSetting('transfer_cooldown', 0, 'Number of days to add to the cooldown timer when a mustang is transferred.');

        $this->addSiteSetting('open_transfers_queue', 0, '0: Mustang transfers do not need mod approval, 1: Transfers must be approved by a mod.');

        $this->addSiteSetting('is_missions_open', 1, '0: New mission entries cannot be made (mods can work on the queue still), 1: Missions are submittable.');

        $this->addSiteSetting('is_claims_open', 1, '0: New claims cannot be made (mods can work on the queue still), 1: Claims are submittable.');

        $this->addSiteSetting('is_reports_open', 1, '0: New reports cannot be made (mods can work on the queue still), 1: Reports are submittable.');

        $this->addSiteSetting('is_genos_open', 1, '0: Genos cannot be submitted for design approval, 1: Genos can be submitted for approval.');

        $this->addSiteSetting('facility_gallery_id', 0, 'The gallery whose pieces users link to open a Facility. 0: none chosen, so Facilities can\'t be opened. Set it on Data > Facilities.');

        $this->addSiteSetting('is_design_updates_open', 1, '0: Mustangs cannot be submitted for design update approval, 1: Mustangs can be submitted for design update approval.');

        $this->addSiteSetting('blacklist_privacy', 0, 'Who can view the blacklist? 0: Admin only, 1: Staff only, 2: Members only, 3: Public.');

        $this->addSiteSetting('blacklist_link', 0, '0: No link to the blacklist is displayed anywhere, 1: Link to the blacklist is shown on the user list.');

        $this->addSiteSetting('blacklist_key', 0, 'Optional key to view the blacklist. Enter "0" to not require one.');

        $this->addSiteSetting('admin_user', 1, 'ID of the site\'s admin user.');

        $this->addSiteSetting('gallery_submissions_open', 1, '0: Gallery submissions closed, 1: Gallery submissions open.');

        $this->addSiteSetting('gallery_submissions_require_approval', 1, '0: Gallery submissions do not require approval, 1: Gallery submissions require approval.');

        $this->addSiteSetting('gallery_submissions_reward_currency', 0, '0: Gallery submissions do not reward currency, 1: Gallery submissions reward currency.');

        $this->addSiteSetting('group_currency', 1, 'ID of the group currency to award from gallery submissions (if enabled).');

        $this->addSiteSetting('user_showcase_limit', 1, 'How many showcases each user can make (0: no limit).');

        $this->addSiteSetting('likes_daily', 1, '0: Users can like a mustang or handler once. 1: Users can like again each day.');

        $this->addSiteSetting('likes_leaderboard', 1, '0: Hide the likes leaderboard. 1: Show it.');

        $this->addSiteSetting('birthday_item', 0, 'ID of the item given to users on the first of their birth month (0: off). A box item with a loot table adds variety.');

        $this->addSiteSetting('is_maintenance_mode', 0, '0: Site is normal, 1: Users without the Has Maintenance Access power will be redirected to the home page.');

        $this->addSiteSetting('deactivated_privacy', 0, 'Who can view the deactivated list? 0: Admin only, 1: Staff only, 2: Members only, 3: Public.');

        $this->addSiteSetting('deactivated_link', 0, '0: No link to the deactivated list is displayed anywhere, 1: Link to the deactivated list is shown on the user list.');

        $this->addSiteSetting('deactivated_key', 0, 'Optional key to view the deactivated list. Enter "0" to not require one.');

        $this->addSiteSetting('comment_dislikes_enabled', 0, '0: Dislikes disabled, 1: Dislikes enabled.');

        $this->addSiteSetting('sightings_per_week', 5, 'Number of wild mustangs moved from the pool into the Sightings feed each week. Enter 0 to only release them by hand.');

        $this->addSiteSetting('sighting_pass_chance', 60, 'Chance (out of 100) of passing each choice when chasing a wild mustang.');

        $this->addSiteSetting('sighting_gallery_id', 0, 'The gallery whose pieces users link to claim a caught sighting. 0: none chosen, so sightings can\'t be claimed. Set it on Admin > Sightings.');

        $this->addSiteSetting('sighting_cooldown', 2, 'Number of minutes a player must wait after a failed chase.');

        $this->addSiteSetting('is_characters_open', 1, '0: Players cannot create new human characters, 1: Players can create human characters.');

        $this->addSiteSetting('character_limit', 0, 'Number of human characters each player can have. Enter 0 for no limit.');

        $this->addSiteSetting('apparel_free_slots', 3, 'Number of apparel slots each human character starts with.');

        $this->addSiteSetting('apparel_slot_price', 100, 'Price of the first extra apparel slot. Each one after costs this much more than the last (100, 200, 300...).');

        $this->addSiteSetting('apparel_slot_limit', 50, 'Most apparel slots a human character can have, including the free ones.');

        $this->addSiteSetting('apparel_slot_currency', 1, 'ID of the currency apparel slots are bought with.');

        // World Expansion
        $this->addSiteSetting('WE_change_timelimit', 0, 'How often owners can change a home or faction. 0: No limit. 1: Yearly. 2: Quarterly. 3: Monthly. 4: Weekly. 5: Daily.');

        $this->addSiteSetting('WE_user_locations', 1, '0: Users do not have homes. 1: Users can change their own home. 2: Only staff can change user homes.');

        $this->addSiteSetting('WE_user_factions', 1, '0: Users do not have factions. 1: Users can change their own faction. 2: Only staff can change user factions.');

        $this->addSiteSetting('WE_character_locations', 2, '0: Mustangs do not have homes. 1: A mustang\'s home is its owner\'s. 2: Owners can set their mustangs\' homes. 3: Only staff can set mustang homes.');

        $this->addSiteSetting('WE_character_factions', 2, '0: Mustangs do not have factions. 1: A mustang\'s faction is its owner\'s. 2: Owners can set their mustangs\' factions. 3: Only staff can set mustang factions.');

        $this->addSiteSetting('WE_handler_locations', 2, '0: Handlers do not have homes. 1: A handler\'s home is its owner\'s. 2: Owners can set their handlers\' homes. 3: Only staff can set handler homes.');

        $this->addSiteSetting('WE_handler_factions', 2, '0: Handlers do not have factions. 1: A handler\'s faction is its owner\'s. 2: Owners can set their handlers\' factions. 3: Only staff can set handler factions.');

        $this->addSiteSetting('WE_glossary', 1, '0: The glossary page is hidden. 1: The glossary page is shown.');

        $this->addSiteSetting('WE_faction_currency', 0, 'ID of the currency used as faction standing (for open faction ranks). Enter 0 for none.');

        $this->line("\nSite settings up to date!");
    }

    /**
     * Add a site setting.
     *
     * Example usage:
     * $this->addSiteSetting("site_setting_key", 1, "0: does nothing. 1: does something.");
     *
     * @param string $key
     * @param int    $value
     * @param string $description
     */
    private function addSiteSetting($key, $value, $description) {
        if (!DB::table('site_settings')->where('key', $key)->exists()) {
            DB::table('site_settings')->insert([
                [
                    'key'         => $key,
                    'value'       => $value,
                    'description' => $description,
                ],
            ]);
            $this->info('Added:   '.$key.' / Default: '.$value);
        } else {
            $this->line('Skipped: '.$key);
        }
    }
}
