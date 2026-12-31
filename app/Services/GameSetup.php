<?php

namespace App\Services;

use App\Facades\Settings;
use App\Models\Currency\Currency;
use App\Models\Facility\FacilityLevel;
use App\Models\Gallery\Gallery;
use App\Models\Item\ItemTag;
use App\Models\Loot\LootTable;
use App\Models\Mission\Mission;
use App\Models\Mustang\GenoPreset;
use App\Models\Mustang\Mustang;
use App\Models\Patrol\Patrol;
use App\Models\Patrol\PatrolEvent;
use App\Models\Shop\ShopStock;
use App\Models\Sighting\Sighting;
use App\Models\SitePage;
use App\Models\Story\StoryEnding;
use App\Models\Story\StoryPage;
use App\Models\Story\StoryStoryline;
use Illuminate\Support\Facades\Cache;

class GameSetup {
    /**
     * Runs every check.
     *
     * @return \Illuminate\Support\Collection group => checks, each with a title, whether it's done, what it's for and where to fix it
     */
    public static function checks() {
        $checks = collect();
        $add = fn ($group, $title, $isDone, $text, $url = null) => $checks->push(['group' => $group, 'title' => $title, 'done' => (bool) $isDone, 'text' => $text, 'url' => $url]);
        $tagged = ItemTag::active()->whereIn('tag', ['care', 'group-horse-single', 'group-horse-pair', 'patrol'])->get()->toBase();

        // Running the site
        $add('Running the Site', 'Email is sent', self::sendsEmail(), 'New accounts have to confirm their email address before they can play. This is set in the server\'s .env file.');
        $ranAt = (int) Cache::get(self::SCHEDULE_KEY);
        $add('Running the Site', 'Scheduled jobs run', $ranAt > now()->subMinutes(10)->getTimestamp(), 'Weekly sightings, the 7-day return, approval alerts and dailies need the server\'s cron job. '.($ranAt ? 'It last ran '.\Carbon\Carbon::createFromTimestamp($ranAt)->diffForHumans().'.' : 'It hasn\'t run yet.'));
        $add('Running the Site', 'Geno submissions are open', Settings::get('is_genos_open'), 'While this is off, players can\'t turn Genos into mustangs.', 'admin/settings');

        $add('Running the Site', 'A gallery players can post in', Settings::get('gallery_submissions_open') && Gallery::where('submissions_open', 1)->exists(), 'Missions, story art and XP all need art. Open a gallery\'s submissions on its edit page, and keep gallery submissions on in Site Settings.', 'admin/data/galleries');

        // Horses
        $sexes = Mustang::groupHorse()->where('is_visible', 1)->pluck('sex');
        $add('Horses', 'Group Horses', $sexes->contains('Stallion') && $sexes->contains('Mare'), 'New players need at least one stallion and one mare to use.', 'admin/masterlist/create-mustang');
        $actions = $tagged->where('tag', 'care')->map(fn ($tag) => $tag->data['action'] ?? null);
        $missing = collect(HorseManager::CARE)->reject(fn ($care, $action) => $actions->contains($action))->pluck('name');
        $add('Horses', 'Care items', $missing->isEmpty(), $missing->isEmpty() ? 'There\'s an item for each kind of care.' : 'No item has the Horse Care tag for: '.$missing->join(', ').'.', 'admin/data/items');
        $add('Horses', 'Items for breeding Group Horses', $tagged->contains('tag', 'group-horse-single') && $tagged->contains('tag', 'group-horse-pair'), 'Two items: one with the Group Horse (Single) tag, and one with Group Horse (Pair).', 'admin/data/items');

        // Facilities
        $add('Facilities', 'Facilities gallery', self::isGalleryOpen('facility_gallery_id'), 'Players link art from it to open a Facility. It has to be chosen, and open for submissions.', 'admin/data/facilities');
        $levels = FacilityLevel::all();
        $add('Facilities', 'Facility levels with rewards', $levels->contains(fn ($level) => (bool) $level->rewards), 'What players get as their mustangs earn XP.', 'admin/data/facility-levels');
        $certificate = ImportService::certificate();
        $add('Facilities', 'Certificate item', $certificate, 'Imports are closed until you choose it.', 'admin/data/facilities');
        $add('Facilities', 'A way to earn Certificates', $certificate && $levels->contains(fn ($level) => collect($level->rewards)->contains(fn ($reward) => $reward['type'] == 'Item' && $reward['id'] == $certificate->id)), 'Add your Certificate item as a reward for some of the Facility levels.', 'admin/data/facility-levels');

        // Things to do
        $add('Things to Do', 'Sightings gallery', self::isGalleryOpen('sighting_gallery_id'), 'Players link art from it to claim the mustangs they catch. It has to be chosen, and open for submissions.', 'admin/sightings');
        $add('Things to Do', 'Wild mustangs', Sighting::feed()->exists() || Sighting::where('status', 'pool')->exists(), 'Mustangs in Sightings, or waiting to be released.', 'admin/sightings');
        $add('Things to Do', 'A published story', StoryStoryline::where('is_published', 1)->exists(), 'Story Mode is where new players start.', 'admin/story/storylines');
        $add('Things to Do', 'A story that gives a Geno', self::storyGivesGeno(), 'A player\'s first Geno comes from the story. Add a Random Geno to a page or an ending.', 'admin/story/storylines');
        $add('Things to Do', 'Random Genos', GenoPreset::exists(), 'The limits for Genos given as rewards.', 'admin/data/random-genos');
        $add('Things to Do', 'Trail Patrols', Patrol::active()->whereNotNull('rewards')->exists(), 'At least one active patrol with rewards.', 'admin/data/patrols');
        $add('Things to Do', 'Patrol events', PatrolEvent::where('is_active', 1)->exists(), 'Optional, but patrols are more fun when something happens.', 'admin/data/patrols');
        $add('Things to Do', 'Missions', Mission::where('is_active', 1)->exists(), 'At least one active mission.', 'admin/data/missions');

        // Economy
        $add('Items & Money', 'Money', Currency::where('is_user_owned', 1)->exists(), 'A currency that players can hold.', 'admin/data/currencies');
        $stock = ShopStock::whereHas('shop', fn ($query) => $query->where('is_active', 1))->pluck('item_id');
        $add('Items & Money', 'Shops with stock', $stock->isNotEmpty(), 'At least one open shop that sells something.', 'admin/data/shops');
        $sold = $tagged->where('tag', 'care')->filter(fn ($tag) => $stock->contains($tag->item_id))->map(fn ($tag) => $tag->data['action'] ?? null)->unique();
        $add('Items & Money', 'Care items for sale', $sold->intersect(array_keys(HorseManager::CARE))->count() == count(HorseManager::CARE), 'Horses use up to four care items a day, so players need a steady supply of each kind.', 'admin/data/shops');
        $add('Items & Money', 'Loot tables', LootTable::exists(), 'For random rewards from patrols, missions and dailies.', 'admin/data/loot-tables');

        // Guides
        foreach (SitePage::orderBy('title')->get()->filter(fn ($page) => self::isPlaceholder($page->text)) as $page) {
            $add('Guides', $page->title, false, 'This page still has placeholder text.', 'admin/pages/edit/'.$page->id);
        }
        if (!$checks->contains('group', 'Guides')) {
            $add('Guides', 'Every page is written', true, 'No page has placeholder text.', 'admin/pages');
        }

        return $checks->groupBy('group');
    }

    /**
     * Whether the gallery chosen in a setting exists and players can post in it.
     *
     * @param string $setting
     *
     * @return bool
     */
    private static function isGalleryOpen($setting) {
        return Gallery::where('id', (int) Settings::get($setting))->where('submissions_open', 1)->exists();
    }

    /**
     * Whether a page still has the text it was made with.
     *
     * @param string|null $text
     *
     * @return bool
     */
    private static function isPlaceholder($text) {
        $text = trim(strip_tags((string) $text));

        return $text === '' || preg_match('/placeholder|lorem ipsum|has not been written yet|^This is the terms of usage of your site\.|^This is a page that explains how your site|^This page will contain credits/i', $text) === 1;
    }

    /**
     * Whether real email is sent, as far as the settings show. Test inboxes and log files don't count.
     *
     * @return bool
     */
    private static function sendsEmail() {
        $mailer = config('mail.driver') ?? config('mail.default');
        $host = (string) (config('mail.mailers.'.$mailer.'.host') ?? config('mail.host'));

        return !in_array($mailer, ['log', 'array', null], true) && !($mailer == 'smtp' && ($host === '' || preg_match('/mailtrap|mailhog|mailpit|localhost|127\.0\.0\.1|example/i', $host)));
    }

    /**
     * Whether a published story has a random Geno in it.
     *
     * @return bool
     */
    private static function storyGivesGeno() {
        $published = fn ($query) => $query->where('is_published', 1);

        return StoryPage::where('collect_type', 'Geno')->whereHas('episode.route.chapter.storyline', $published)->exists()
            || StoryEnding::whereHas('storyline', $published)->whereHas('rewards', fn ($query) => $query->where('rewardable_type', 'Geno'))->exists();
    }
    /*
    |--------------------------------------------------------------------------
    | Game Setup
    |--------------------------------------------------------------------------
    |
    | Checks what the game still needs before players can do everything. It only
    | looks: nothing is changed here.
    |
    */

    /**
     * Where the scheduled job notes that it ran. See Console\Kernel.
     */
    public const SCHEDULE_KEY = 'schedule_ran_at';
}
