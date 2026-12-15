<?php

namespace App\Console\Commands;

use App\Models\Item\Item;
use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangImageCreator;
use App\Models\Mustang\MustangLog;
use App\Models\User\User;
use App\Models\User\UserAlias;
use App\Models\User\UserMustangLog;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateAliases extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate-aliases {--drop-columns : Whether the alias columns should be dropped after moving data from them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrates alias information associated with users, mustangs, and mustang image creators to the new storage system.';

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
        $this->info('*****************************');
        $this->info('* MIGRATE ALIAS INFORMATION *');
        $this->info('*****************************'."\n");

        $this->line("Migrating aliases...\n");

        /* MOVE USER ALIASES */
        if (Schema::hasColumn('users', 'alias')) {
            // Get users with a set alias
            $aliasUsers = User::whereNotNull('alias')->get();

            if ($aliasUsers->count()) {
                foreach ($aliasUsers as $user) {
                    if (!DB::table('user_aliases')->where('user_id', $user->id)->where('site', 'deviantart')->where('alias', $user->alias)->exists()) {
                        // Create a new row for the user's current dA alias
                        DB::table('user_aliases')->insert([
                            [
                                'user_id'          => $user->id,
                                'site'             => 'deviantart',
                                'alias'            => $user->alias,
                                'is_visible'       => 1,
                                'is_primary_alias' => 1,
                            ],
                        ]);

                        // Clear the user's alias in the users table and set the has_alias bool in its place
                        $user->update([
                            'alias'     => null,
                            'has_alias' => 1,
                        ]);
                    }
                }
                $this->info('Migrated: User aliases');
            } else {
                $this->line('Skipped: User aliases (nothing to migrate)');
            }
        } else {
            $this->line('Skipped: User aliases (column no longer exists)');
        }

        $daAliases = UserAlias::where('site', 'dA')->get();
        if ($daAliases->count()) {
            $this->line('Updating '.$daAliases->count().' deviantArt aliases...');
            foreach ($daAliases as $alias) {
                $alias->site = 'deviantart';
                $alias->save();
            }
            $this->info('deviantArt aliases updated!');
        } else {
            $this->line('No deviantArt aliases to update!');
        }

        /* MOVE MUSTANG OWNER ALIASES */
        if (Schema::hasColumn('mustangs', 'owner_alias')) {
            // This and the following section operate on the assumption that all aliases to this point have been dA accounts

            // Get mustangs with an owner identified by alias
            $aliasMustangs = Mustang::whereNotNull('owner_alias')->get();

            if ($aliasMustangs->count()) {
                foreach ($aliasMustangs as $mustang) {
                    // Just in case, check to update mustang ownership
                    $userAlias = UserAlias::where('site', 'deviantart')->where('alias', $mustang->owner_alias)->first();
                    if ($userAlias) {
                        $mustang->update(['owner_alias' => null, 'user_id' => $userAlias->user_id]);
                    } elseif (!$userAlias) {
                        $alias = $mustang->owner_alias;
                        $mustang->update(['owner_alias' => null, 'owner_url' => 'https://deviantart.com/'.$alias]);
                    }
                }

                $this->info('Migrated: Mustang owner aliases');

                $nullMustangs = Mustang::where('owner_url', 'https://deviantart.com/null')->get();
                if ($nullMustangs->count()) {
                    $this->info('Fixing mustang owner URLs...');

                    foreach ($nullMustangs as $mustang) {
                        $logs = UserMustangLog::where('mustang_id', $mustang->id)->where('recipient_url', '!=', null)->orderBy('id', 'DESC')->first();
                        if ($logs) {
                            $mustang->owner_url = $logs->recipient_url;
                            $mustang->save();
                        }
                    }
                    $this->info('Fixed: Mustang owner URLs');
                } else {
                    $this->line('Skipped: Mustang owner URL fixes (nothing to fix)');
                }
            } else {
                $this->line('Skipped: Mustang owner aliases (nothing to migrate)');
            }
        } else {
            $this->line('Skipped: Mustang owner aliases (column no longer exists)');
        }

        if (Schema::hasColumn('mustang_image_creators', 'alias')) {
            /** MOVE MUSTANG IMAGE CREATOR ALIASES */

            // Get mustang image creators with a set alias
            $aliasImageCreators = MustangImageCreator::whereNotNull('alias')->get();

            if ($aliasImageCreators->count()) {
                foreach ($aliasImageCreators as $creator) {
                    $userAlias = UserAlias::where('site', 'deviantart')->where('alias', $creator->alias)->first();
                    if ($userAlias) {
                        $creator->update(['alias' => null, 'user_id' => $userAlias->user_id]);
                    } elseif (!$userAlias) {
                        $alias = $creator->alias;
                        $creator->update(['alias' => null, 'url' => 'https://deviantart.com/'.$alias]);
                    }
                }

                $this->info('Migrated: Mustang image creator aliases');
            } else {
                $this->line('Skipped: Mustang image creator aliases (nothing to migrate)');
            }
        } else {
            $this->line('Skipped: Mustang image creator aliases (column no longer exists)');
        }

        /* MOVE MUSTANG LOG ALIASES */

        if (Schema::hasColumn('mustang_log', 'recipient_alias') || Schema::hasColumn('mustang_log', 'sender_alias')) {
            // Get mustang logs with a set recipient alias
            $aliasMustangLogs = MustangLog::whereNotNull('recipient_alias')->get();
            $aliasMustangLogsSender = MustangLog::whereNotNull('sender_alias')->get();

            if ($aliasMustangLogs->count()) {
                foreach ($aliasMustangLogs as $mustangLog) {
                    $userAlias = UserAlias::where('site', 'deviantart')->where('alias', $mustangLog->recipient_alias)->first();
                    if ($userAlias) {
                        $mustangLog->update(['recipient_alias' => null, 'recipient_id' => $userAlias->user_id]);
                    } elseif (!$userAlias) {
                        $alias = $mustangLog->recipient_alias;
                        $mustangLog->update(['recipient_alias' => null, 'recipient_url' => 'https://deviantart.com/'.$alias]);
                    }
                }

                foreach ($aliasMustangLogsSender as $mustangLog) {
                    $userAlias = UserAlias::where('site', 'deviantart')->where('alias', $mustangLog->sender_alias)->first();
                    if ($userAlias) {
                        $mustangLog->update(['sender_alias' => null, 'sender_id' => $userAlias->user_id]);
                    } elseif (!$userAlias) {
                        $alias = $mustangLog->sender_alias;
                        $mustangLog->update(['sender_alias' => null, 'sender_url' => 'https://deviantart.com/'.$alias]);
                    }
                }

                $this->info('Migrated: Mustang log aliases');
            } else {
                $this->line('Skipped: Mustang log aliases (nothing to migrate)');
            }
        } else {
            $this->line('Skipped: Mustang log aliases (column no longer exists)');
        }

        if (Schema::hasColumn('user_mustang_log', 'recipient_alias') || Schema::hasColumn('user_mustang_log', 'sender_alias')) {
            // Get mustang logs with a set recipient alias
            $aliasUserMustangLogs = UserMustangLog::whereNotNull('recipient_alias')->get();
            $aliasUserMustangLogsSender = UserMustangLog::whereNotNull('sender_alias')->get();

            if ($aliasUserMustangLogs->count() || $aliasUserMustangLogsSender->count()) {
                foreach ($aliasUserMustangLogs as $mustangLog) {
                    $userAlias = UserAlias::where('site', 'deviantart')->where('alias', $mustangLog->recipient_alias)->first();
                    if ($userAlias) {
                        $mustangLog->update(['recipient_alias' => null, 'recipient_id' => $userAlias->user_id]);
                    } elseif (!$userAlias) {
                        $alias = $mustangLog->recipient_alias;
                        $mustangLog->update(['recipient_alias' => null, 'recipient_url' => 'https://deviantart.com/'.$alias]);
                    }
                }

                foreach ($aliasUserMustangLogsSender as $mustangLog) {
                    $userAlias = UserAlias::where('site', 'deviantart')->where('alias', $mustangLog->sender_alias)->first();
                    if ($userAlias) {
                        $mustangLog->update(['sender_alias' => null, 'sender_id' => $userAlias->user_id]);
                    } elseif (!$userAlias) {
                        $alias = $mustangLog->sender_alias;
                        $mustangLog->update(['sender_alias' => null, 'sender_url' => 'https://deviantart.com/'.$alias]);
                    }
                }

                $this->info('Migrated: User mustang log aliases');
            } else {
                $this->line('Skipped: User mustang log aliases (nothing to migrate)');
            }
        } else {
            $this->line('Skipped: User mustang log aliases (column no longer exists)');
        }

        if (Schema::hasColumn('items', 'artist_alias')) {
            // Get mustang logs with a set recipient alias
            $aliasItemArtists = Item::whereNotNull('artist_alias')->get();

            if ($aliasItemArtists->count()) {
                foreach ($aliasItemArtists as $itemArtist) {
                    $userAlias = UserAlias::where('site', 'deviantart')->where('alias', $itemArtist->artist_alias)->first();
                    if ($userAlias) {
                        $itemArtist->update(['artist_alias' => null, 'artist_id' => $userAlias->user_id]);
                    } elseif (!$userAlias) {
                        $alias = $itemArtist->artist_alias;
                        $itemArtist->update(['artist_alias' => null, 'artist_url' => 'https://deviantart.com/'.$alias]);
                    }
                }

                $this->info('Migrated: Item artist aliases');
            } else {
                $this->line('Skipped: Item artist aliases (nothing to migrate)');
            }
        } else {
            $this->line('Skipped: Item artist aliases (column no longer exists)');
        }

        if ($this->option('drop-columns')) {
            // Drop alias columns from the impacted tables.
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('alias');
            });
            Schema::table('mustangs', function (Blueprint $table) {
                $table->dropColumn('owner_alias');
            });
            Schema::table('mustang_image_creators', function (Blueprint $table) {
                $table->dropColumn('alias');
            });
            Schema::table('mustang_log', function (Blueprint $table) {
                //
                $table->dropColumn('sender_alias');
                $table->dropColumn('recipient_alias');
            });
            Schema::table('user_mustang_log', function (Blueprint $table) {
                //
                $table->dropColumn('sender_alias');
                $table->dropColumn('recipient_alias');
            });
            Schema::table('items', function (Blueprint $table) {
                //
                $table->dropColumn('artist_alias');
            });
            $this->info('Dropped alias columns');
        } else {
            $this->line('Skipped: Dropping alias columns');
        }

        $this->line("\nAlias information migrated!");
        if (!$this->option('drop-columns')) {
            $this->line("After checking that all data has been moved from them,\nrun again with --drop-columns to drop alias columns if desired.");
        }
    }
}
