<?php

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Routes for users with powers.
|
*/

Route::get('/', 'HomeController@getIndex');

// Shows only the kinds of approval each staff member can answer
Route::get('queue', 'ApprovalController@getQueue');
Route::group(['prefix' => 'art-requests', 'middleware' => 'power:manage_submissions'], function () {
    Route::get('/', 'ApprovalController@getArtRequests');
    Route::get('{id}', 'ApprovalController@getArtRequest')->whereNumber('id');
    Route::post('{id}/{action}', 'ApprovalController@postArtRequest')->whereNumber('id')->where('action', 'approve|reject');
});
Route::get('game-setup', 'GameSettingController@getSetup')->middleware('power:edit_site_settings');
Route::get('game-settings', 'GameSettingController@getIndex')->middleware('power:edit_site_settings');
Route::post('game-settings', 'GameSettingController@postIndex')->middleware('power:edit_site_settings');

Route::get('logs', 'HomeController@getLogs');
Route::group(['middleware' => 'admin'], function () {
    // Rank Rewards extension
    Route::get('rank-rewards', 'RankRewardController@getIndex');
    Route::get('rank-rewards/create', 'RankRewardController@getCreateRankReward');
    Route::post('rank-rewards/create', 'RankRewardController@postCreateEditRankReward');
    Route::get('rank-rewards/edit/{id}', 'RankRewardController@getEditRankReward')->whereNumber('id');
    Route::post('rank-rewards/edit/{id}', 'RankRewardController@postCreateEditRankReward')->whereNumber('id');
    Route::get('rank-rewards/delete/{id}', 'RankRewardController@getDeleteRankReward')->whereNumber('id');
    Route::post('rank-rewards/delete/{id}', 'RankRewardController@postDeleteRankReward')->whereNumber('id');

    Route::get('staff-reward-settings', 'HomeController@getStaffRewardSettings');
    Route::post('staff-reward-settings/{key}', 'HomeController@postEditStaffRewardSetting');
});

Route::group(['prefix' => 'users', 'namespace' => 'Users'], function () {
    // USER LIST
    Route::group(['middleware' => 'power:edit_user_info'], function () {
        Route::get('/', 'UserController@getIndex');
        Route::post('cooldowns/reset', 'UserController@postResetCooldowns');
        Route::post('{name}/cooldowns/reset', 'UserController@postResetCooldowns');
        Route::post('breeding-slots/reset', 'UserController@postResetBreedingSlots');
        Route::post('{name}/breeding-slots/reset', 'UserController@postResetBreedingSlots');

        Route::get('{name}/edit', 'UserController@getUser');
        Route::post('{name}/basic', 'UserController@postUserBasicInfo');
        Route::post('{name}/world', 'UserController@postUserWorld');
        Route::post('{name}/alias/{id}', 'UserController@postUserAlias');
        Route::post('{name}/account', 'UserController@postUserAccount');
        Route::post('{name}/birthday', 'UserController@postUserBirthday');
        Route::get('{name}/updates', 'UserController@getUserUpdates');

        Route::get('{name}/ban', 'UserController@getBan');
        Route::get('{name}/ban-confirm', 'UserController@getBanConfirmation');
        Route::post('{name}/ban', 'UserController@postBan');
        Route::get('{name}/unban-confirm', 'UserController@getUnbanConfirmation');
        Route::post('{name}/unban', 'UserController@postUnban');

        Route::get('{name}/deactivate', 'UserController@getDeactivate');
        Route::get('{name}/deactivate-confirm', 'UserController@getDeactivateConfirmation');
        Route::post('{name}/deactivate', 'UserController@postDeactivate');
        Route::get('{name}/reactivate-confirm', 'UserController@getReactivateConfirmation');
        Route::post('{name}/reactivate', 'UserController@postReactivate');
    });

    // RANKS
    Route::group(['middleware' => 'admin'], function () {
        Route::get('ranks', 'RankController@getIndex');
        Route::get('ranks/create', 'RankController@getCreateRank');
        Route::get('ranks/edit/{id}', 'RankController@getEditRank');
        Route::get('ranks/delete/{id}', 'RankController@getDeleteRank');
        Route::post('ranks/create', 'RankController@postCreateEditRank');
        Route::post('ranks/edit/{id?}', 'RankController@postCreateEditRank');
        Route::post('ranks/delete/{id}', 'RankController@postDeleteRank');
        Route::post('ranks/sort', 'RankController@postSortRanks');
    });
});

// SETTINGS
Route::group(['prefix' => 'invitations', 'middleware' => 'power:edit_site_settings'], function () {
    Route::get('/', 'InvitationController@getIndex');

    Route::post('create', 'InvitationController@postGenerateKey');
    Route::post('delete/{id}', 'InvitationController@postDeleteKey');
});

// FILE MANAGER
Route::group(['prefix' => 'files', 'middleware' => 'power:edit_site_settings'], function () {
    Route::get('/{folder?}', 'FileController@getIndex');

    Route::post('upload', 'FileController@postUploadFile');
    Route::post('move', 'FileController@postMoveFile');
    Route::post('rename', 'FileController@postRenameFile');
    Route::post('delete', 'FileController@postDeleteFile');
    Route::post('folder/create', 'FileController@postCreateFolder');
    Route::post('folder/delete', 'FileController@postDeleteFolder');
    Route::post('folder/rename', 'FileController@postRenameFolder');
});

// SITE IMAGES
Route::group(['prefix' => 'images', 'middleware' => 'power:edit_site_settings'], function () {
    Route::get('/', 'FileController@getSiteImages');

    Route::post('background', 'FileController@postBackground');
    Route::post('banner/{key}', 'FileController@postBanner')->whereIn('key', ['home', 'admin', 'default']);
    Route::post('upload/css', 'FileController@postUploadCss');
    Route::post('upload', 'FileController@postUploadImage');
    Route::post('reset', 'FileController@postResetFile');
});

// DATA
Route::group(['prefix' => 'data', 'namespace' => 'Data', 'middleware' => 'power:edit_data'], function () {
    // FACILITIES
    Route::get('facilities', 'FacilityController@getIndex');
    Route::post('facilities/gallery', 'FacilityController@postGallery');
    Route::post('facilities/imports', 'FacilityController@postImports');

    // GALLERIES
    Route::get('galleries', 'GalleryController@getIndex');
    Route::get('galleries/create', 'GalleryController@getCreateGallery');
    Route::get('galleries/edit/{id}', 'GalleryController@getEditGallery');
    Route::get('galleries/delete/{id}', 'GalleryController@getDeleteGallery');
    Route::post('galleries/create', 'GalleryController@postCreateEditGallery');
    Route::post('galleries/edit/{id?}', 'GalleryController@postCreateEditGallery');
    Route::post('galleries/delete/{id}', 'GalleryController@postDeleteGallery');
    Route::post('galleries/sort', 'GalleryController@postSortGallery');

    // CURRENCIES
    Route::get('currencies', 'CurrencyController@getIndex');
    Route::get('currencies/sort', 'CurrencyController@getSort');
    Route::get('currencies/create', 'CurrencyController@getCreateCurrency');
    Route::get('currencies/edit/{id}', 'CurrencyController@getEditCurrency');
    Route::get('currencies/delete/{id}', 'CurrencyController@getDeleteCurrency');
    Route::post('currencies/create', 'CurrencyController@postCreateEditCurrency');
    Route::post('currencies/edit/{id?}', 'CurrencyController@postCreateEditCurrency');
    Route::post('currencies/delete/{id}', 'CurrencyController@postDeleteCurrency');
    Route::post('currencies/sort/{type}', 'CurrencyController@postSortCurrency')->where('type', 'user|mustang');

    // RARITIES
    Route::get('rarities', 'RarityController@getIndex');
    Route::get('rarities/create', 'RarityController@getCreateRarity');
    Route::get('rarities/edit/{id}', 'RarityController@getEditRarity');
    Route::get('rarities/delete/{id}', 'RarityController@getDeleteRarity');
    Route::post('rarities/create', 'RarityController@postCreateEditRarity');
    Route::post('rarities/edit/{id?}', 'RarityController@postCreateEditRarity');
    Route::post('rarities/delete/{id}', 'RarityController@postDeleteRarity');
    Route::post('rarities/sort', 'RarityController@postSortRarity');

    // SPECIES
    Route::get('species', 'SpeciesController@getIndex');
    Route::get('species/create', 'SpeciesController@getCreateSpecies');
    Route::get('species/edit/{id}', 'SpeciesController@getEditSpecies');
    Route::get('species/delete/{id}', 'SpeciesController@getDeleteSpecies');
    Route::post('species/create', 'SpeciesController@postCreateEditSpecies');
    Route::post('species/edit/{id?}', 'SpeciesController@postCreateEditSpecies');
    Route::post('species/delete/{id}', 'SpeciesController@postDeleteSpecies');
    Route::post('species/sort', 'SpeciesController@postSortSpecies');
    Route::get('subtypes', 'SpeciesController@getSubtypeIndex');
    Route::get('subtypes/create', 'SpeciesController@getCreateSubtype');
    Route::get('subtypes/edit/{id}', 'SpeciesController@getEditSubtype');
    Route::get('subtypes/delete/{id}', 'SpeciesController@getDeleteSubtype');
    Route::post('subtypes/create', 'SpeciesController@postCreateEditSubtype');
    Route::post('subtypes/edit/{id?}', 'SpeciesController@postCreateEditSubtype');
    Route::post('subtypes/delete/{id}', 'SpeciesController@postDeleteSubtype');
    Route::post('subtypes/sort', 'SpeciesController@postSortSubtypes');

    // ITEMS
    Route::get('item-categories', 'ItemController@getIndex');
    Route::get('item-categories/create', 'ItemController@getCreateItemCategory');
    Route::get('item-categories/edit/{id}', 'ItemController@getEditItemCategory');
    Route::get('item-categories/delete/{id}', 'ItemController@getDeleteItemCategory');
    Route::post('item-categories/create', 'ItemController@postCreateEditItemCategory');
    Route::post('item-categories/edit/{id?}', 'ItemController@postCreateEditItemCategory');
    Route::post('item-categories/delete/{id}', 'ItemController@postDeleteItemCategory');
    Route::post('item-categories/sort', 'ItemController@postSortItemCategory');

    Route::get('items', 'ItemController@getItemIndex');
    Route::get('items/create', 'ItemController@getCreateItem');
    Route::get('items/edit/{id}', 'ItemController@getEditItem');
    Route::get('items/delete/{id}', 'ItemController@getDeleteItem');
    Route::post('items/create', 'ItemController@postCreateEditItem');
    Route::post('items/edit/{id?}', 'ItemController@postCreateEditItem');
    Route::post('items/delete/{id}', 'ItemController@postDeleteItem');

    Route::get('items/delete-tag/{id}/{tag}', 'ItemController@getDeleteItemTag');
    Route::post('items/delete-tag/{id}/{tag}', 'ItemController@postDeleteItemTag');
    Route::get('items/tag/{id}/{tag}', 'ItemController@getEditItemTag');
    Route::post('items/tag/{id}/{tag}', 'ItemController@postEditItemTag');
    Route::get('items/tag/{id}', 'ItemController@getAddItemTag');
    Route::post('items/tag/{id}', 'ItemController@postAddItemTag');

    Route::get('item-tags', 'ItemController@getItemTagTypes');
    Route::post('item-tags', 'ItemController@postItemTagTypes');

    // XP & LEVELS
    Route::get('xp', 'XpController@getIndex');
    Route::post('xp', 'XpController@postIndex');
    // TRAIL PATROLS
    Route::get('patrols', 'PatrolController@getIndex');
    Route::get('patrols/create', 'PatrolController@getPatrol');
    Route::post('patrols/create', 'PatrolController@postPatrol');
    Route::get('patrols/edit/{id}', 'PatrolController@getPatrol')->whereNumber('id');
    Route::post('patrols/edit/{id}', 'PatrolController@postPatrol')->whereNumber('id');
    Route::post('patrols/delete/{id}', 'PatrolController@postDeletePatrol')->whereNumber('id');
    Route::get('patrols/events/create', 'PatrolController@getEvent');
    Route::post('patrols/events/create', 'PatrolController@postEvent');
    Route::get('patrols/events/edit/{id}', 'PatrolController@getEvent')->whereNumber('id');
    Route::post('patrols/events/edit/{id}', 'PatrolController@postEvent')->whereNumber('id');
    Route::post('patrols/events/delete/{id}', 'PatrolController@postDeleteEvent')->whereNumber('id');

    Route::get('facility-levels', 'XpController@getFacilityLevels');
    Route::post('facility-levels', 'XpController@postFacilityLevels');

    // SHOPS
    Route::get('shops', 'ShopController@getIndex');
    Route::get('shops/create', 'ShopController@getCreateShop');
    Route::get('shops/edit/{id}', 'ShopController@getEditShop');
    Route::get('shops/delete/{id}', 'ShopController@getDeleteShop');
    Route::post('shops/create', 'ShopController@postCreateEditShop');
    Route::post('shops/edit/{id?}', 'ShopController@postCreateEditShop');
    Route::post('shops/stock/{id}', 'ShopController@postEditShopStock');
    Route::post('shops/delete/{id}', 'ShopController@postDeleteShop');
    Route::post('shops/sort', 'ShopController@postSortShop');

    // DAILIES (Dailies extension)
    Route::get('dailies', 'DailyController@getIndex');
    Route::get('dailies/create', 'DailyController@getCreateDaily');
    Route::get('dailies/edit/{id}', 'DailyController@getEditDaily')->whereNumber('id');
    Route::get('dailies/delete/{id}', 'DailyController@getDeleteDaily')->whereNumber('id');
    Route::post('dailies/create', 'DailyController@postCreateEditDaily');
    Route::post('dailies/edit/{id}', 'DailyController@postCreateEditDaily')->whereNumber('id');
    Route::post('dailies/delete/{id}', 'DailyController@postDeleteDaily')->whereNumber('id');
    Route::post('dailies/sort', 'DailyController@postSortDaily');

    // CHARACTER CREATORS (Character Creator extension)
    Route::get('creators', 'CharacterCreatorController@getIndex');
    Route::post('creators/sort', 'CharacterCreatorController@postSortCreators');
    Route::get('creators/create', 'CharacterCreatorController@getCreateCreator');
    Route::post('creators/create', 'CharacterCreatorController@postCreateEditCreator');
    Route::get('creators/edit/{id}', 'CharacterCreatorController@getEditCreator')->whereNumber('id');
    Route::post('creators/edit/{id}', 'CharacterCreatorController@postCreateEditCreator')->whereNumber('id');
    Route::get('creators/delete/{id}', 'CharacterCreatorController@getDeleteCreator')->whereNumber('id');
    Route::post('creators/delete/{id}', 'CharacterCreatorController@postDeleteCreator')->whereNumber('id');
    Route::get('creators/layergroup/create/{creatorId}', 'CharacterCreatorController@getCreateGroup')->whereNumber('creatorId');
    Route::post('creators/layergroup/create/{creatorId}', 'CharacterCreatorController@postCreateGroup')->whereNumber('creatorId');
    Route::get('creators/layergroup/edit/{id}', 'CharacterCreatorController@getEditGroup')->whereNumber('id');
    Route::post('creators/layergroup/edit/{id}', 'CharacterCreatorController@postEditGroup')->whereNumber('id');
    Route::get('creators/layergroup/delete/{id}', 'CharacterCreatorController@getDeleteGroup')->whereNumber('id');
    Route::post('creators/layergroup/delete/{id}', 'CharacterCreatorController@postDeleteGroup')->whereNumber('id');
    Route::post('creators/{creatorId}/layergroup/sort', 'CharacterCreatorController@postSortGroups')->whereNumber('creatorId');
    Route::get('creators/layeroption/create/{groupId}', 'CharacterCreatorController@getCreateOption')->whereNumber('groupId');
    Route::post('creators/layeroption/create/{groupId}', 'CharacterCreatorController@postCreateOption')->whereNumber('groupId');
    Route::get('creators/layeroption/edit/{id}', 'CharacterCreatorController@getEditOption')->whereNumber('id');
    Route::post('creators/layeroption/edit/{id}', 'CharacterCreatorController@postEditOption')->whereNumber('id');
    Route::get('creators/layeroption/delete/{id}', 'CharacterCreatorController@getDeleteOption')->whereNumber('id');
    Route::post('creators/layeroption/delete/{id}', 'CharacterCreatorController@postDeleteOption')->whereNumber('id');
    Route::post('creators/layergroup/{groupId}/options/sort', 'CharacterCreatorController@postSortOptions')->whereNumber('groupId');
    Route::get('creators/layer/create/{optionId}', 'CharacterCreatorController@getCreateLayer')->whereNumber('optionId');
    Route::post('creators/layer/create/{optionId}', 'CharacterCreatorController@postCreateLayer')->whereNumber('optionId');
    Route::get('creators/layer/edit/{id}', 'CharacterCreatorController@getEditLayer')->whereNumber('id');
    Route::post('creators/layer/edit/{id}', 'CharacterCreatorController@postEditLayer')->whereNumber('id');
    Route::post('creators/layeroption/{optionId}/layers/sort', 'CharacterCreatorController@postSortLayers')->whereNumber('optionId');

    // RECIPES (Crafting System extension)
    Route::get('recipes', 'RecipeController@getIndex');
    Route::get('recipes/create', 'RecipeController@getCreateRecipe');
    Route::post('recipes/create', 'RecipeController@postCreateRecipe');
    Route::get('recipes/edit/{id}', 'RecipeController@getEditRecipe')->whereNumber('id');
    Route::post('recipes/edit/{id}', 'RecipeController@postEditRecipe')->whereNumber('id');
    Route::get('recipes/delete/{id}', 'RecipeController@getDeleteRecipe')->whereNumber('id');
    Route::post('recipes/delete/{id}', 'RecipeController@postDeleteRecipe')->whereNumber('id');

    // FEATURES (TRAITS)
    Route::get('trait-categories', 'FeatureController@getIndex');
    Route::get('trait-categories/create', 'FeatureController@getCreateFeatureCategory');
    Route::get('trait-categories/edit/{id}', 'FeatureController@getEditFeatureCategory');
    Route::get('trait-categories/delete/{id}', 'FeatureController@getDeleteFeatureCategory');
    Route::post('trait-categories/create', 'FeatureController@postCreateEditFeatureCategory');
    Route::post('trait-categories/edit/{id?}', 'FeatureController@postCreateEditFeatureCategory');
    Route::post('trait-categories/delete/{id}', 'FeatureController@postDeleteFeatureCategory');
    Route::post('trait-categories/sort', 'FeatureController@postSortFeatureCategory');

    Route::get('traits', 'FeatureController@getFeatureIndex');
    Route::get('traits/create', 'FeatureController@getCreateFeature');
    Route::get('traits/edit/{id}', 'FeatureController@getEditFeature');
    Route::get('traits/delete/{id}', 'FeatureController@getDeleteFeature');
    Route::get('traits/check-subtype', 'FeatureController@getCreateEditFeatureSubtype');
    Route::post('traits/create', 'FeatureController@postCreateEditFeature');
    Route::post('traits/edit/{id?}', 'FeatureController@postCreateEditFeature');
    Route::post('traits/delete/{id}', 'FeatureController@postDeleteFeature');

    // MUSTANG CATEGORIES
    Route::get('mustang-categories', 'MustangCategoryController@getIndex');
    Route::get('mustang-categories/create', 'MustangCategoryController@getCreateMustangCategory');
    Route::get('mustang-categories/edit/{id}', 'MustangCategoryController@getEditMustangCategory');
    Route::get('mustang-categories/delete/{id}', 'MustangCategoryController@getDeleteMustangCategory');
    Route::post('mustang-categories/create', 'MustangCategoryController@postCreateEditMustangCategory');
    Route::post('mustang-categories/edit/{id?}', 'MustangCategoryController@postCreateEditMustangCategory');
    Route::post('mustang-categories/delete/{id}', 'MustangCategoryController@postDeleteMustangCategory');
    Route::post('mustang-categories/sort', 'MustangCategoryController@postSortMustangCategory');

    // CHARACTER CATEGORIES
    Route::get('character-categories', 'CharacterCategoryController@getIndex');
    Route::get('character-categories/create', 'CharacterCategoryController@getCreateEdit');
    Route::post('character-categories/create', 'CharacterCategoryController@postCreateEdit');
    Route::get('character-categories/edit/{id}', 'CharacterCategoryController@getCreateEdit')->whereNumber('id');
    Route::post('character-categories/edit/{id}', 'CharacterCategoryController@postCreateEdit')->whereNumber('id');
    Route::post('character-categories/delete/{id}', 'CharacterCategoryController@postDelete')->whereNumber('id');
    Route::post('character-categories/sort', 'CharacterCategoryController@postSort');

    // SUB MASTERLISTS
    Route::get('sublists', 'SublistController@getIndex');
    Route::get('sublists/create', 'SublistController@getCreateSublist');
    Route::get('sublists/edit/{id}', 'SublistController@getEditSublist');
    Route::get('sublists/delete/{id}', 'SublistController@getDeleteSublist');
    Route::post('sublists/create', 'SublistController@postCreateEditSublist');
    Route::post('sublists/edit/{id?}', 'SublistController@postCreateEditSublist');
    Route::post('sublists/delete/{id}', 'SublistController@postDeleteSublist');
    Route::post('sublists/sort', 'SublistController@postSortSublist');

    // LOOT TABLES
    Route::get('random-genos', 'GenoPresetController@getIndex');
    Route::get('random-genos/create', 'GenoPresetController@getEdit');
    Route::get('random-genos/edit/{id}', 'GenoPresetController@getEdit')->whereNumber('id');
    Route::post('random-genos/create', 'GenoPresetController@postEdit');
    Route::post('random-genos/edit/{id}', 'GenoPresetController@postEdit')->whereNumber('id');
    Route::post('random-genos/delete/{id}', 'GenoPresetController@postDelete')->whereNumber('id');

    Route::get('loot-tables', 'LootTableController@getIndex');
    Route::get('loot-tables/create', 'LootTableController@getCreateLootTable');
    Route::get('loot-tables/edit/{id}', 'LootTableController@getEditLootTable');
    Route::get('loot-tables/delete/{id}', 'LootTableController@getDeleteLootTable');
    Route::get('loot-tables/roll/{id}', 'LootTableController@getRollLootTable');
    Route::post('loot-tables/create', 'LootTableController@postCreateEditLootTable');
    Route::post('loot-tables/edit/{id?}', 'LootTableController@postCreateEditLootTable');
    Route::post('loot-tables/delete/{id}', 'LootTableController@postDeleteLootTable');

    // MISSIONS
    Route::get('mission-categories', 'MissionController@getIndex');
    Route::get('mission-categories/create', 'MissionController@getCreateMissionCategory');
    Route::get('mission-categories/edit/{id}', 'MissionController@getEditMissionCategory');
    Route::get('mission-categories/delete/{id}', 'MissionController@getDeleteMissionCategory');
    Route::post('mission-categories/create', 'MissionController@postCreateEditMissionCategory');
    Route::post('mission-categories/edit/{id?}', 'MissionController@postCreateEditMissionCategory');
    Route::post('mission-categories/delete/{id}', 'MissionController@postDeleteMissionCategory');
    Route::post('mission-categories/sort', 'MissionController@postSortMissionCategory');

    Route::get('missions', 'MissionController@getMissionIndex');
    Route::get('missions/create', 'MissionController@getCreateMission');
    Route::get('missions/edit/{id}', 'MissionController@getEditMission');
    Route::get('missions/delete/{id}', 'MissionController@getDeleteMission');
    Route::post('missions/create', 'MissionController@postCreateEditMission');
    Route::post('missions/edit/{id?}', 'MissionController@postCreateEditMission');
    Route::post('missions/delete/{id}', 'MissionController@postDeleteMission');
});

// PAGES
Route::group(['prefix' => 'pages', 'middleware' => 'power:edit_pages'], function () {
    Route::get('/', 'PageController@getIndex');
    Route::get('create', 'PageController@getCreatePage');
    Route::get('edit/{id}', 'PageController@getEditPage');
    Route::get('delete/{id}', 'PageController@getDeletePage');
    Route::post('create', 'PageController@postCreateEditPage');
    Route::post('edit/{id?}', 'PageController@postCreateEditPage');
    Route::post('delete/{id}', 'PageController@postDeletePage');
});

// DOWNLOADS
Route::group(['prefix' => 'downloads', 'middleware' => 'power:edit_pages'], function () {
    Route::get('/', 'DownloadController@getIndex');
    Route::get('create', 'DownloadController@getCreateDownload');
    Route::get('edit/{id}', 'DownloadController@getEditDownload')->whereNumber('id');
    Route::get('delete/{id}', 'DownloadController@getDeleteDownload')->whereNumber('id');
    Route::post('create', 'DownloadController@postCreateEditDownload');
    Route::post('edit/{id}', 'DownloadController@postCreateEditDownload')->whereNumber('id');
    Route::post('delete/{id}', 'DownloadController@postDeleteDownload')->whereNumber('id');
    Route::post('sort', 'DownloadController@postSortDownloads');
});

// TO-DOS
Route::group(['prefix' => 'todos', 'middleware' => 'power:edit_pages'], function () {
    Route::get('/', 'TodoController@getIndex');
    Route::post('create', 'TodoController@postCreate');
    Route::post('toggle/{id}', 'TodoController@postToggle');
    Route::post('delete/{id}', 'TodoController@postDelete');
});

// NEWS
Route::group(['prefix' => 'news', 'middleware' => 'power:manage_news'], function () {
    Route::get('/', 'NewsController@getIndex');
    Route::get('create', 'NewsController@getCreateNews');
    Route::get('edit/{id}', 'NewsController@getEditNews');
    Route::get('delete/{id}', 'NewsController@getDeleteNews');
    Route::post('create', 'NewsController@postCreateEditNews');
    Route::post('edit/{id?}', 'NewsController@postCreateEditNews');
    Route::post('delete/{id}', 'NewsController@postDeleteNews');
});

// SALES
Route::group(['prefix' => 'sales', 'middleware' => 'power:manage_sales'], function () {
    Route::get('/', 'SalesController@getIndex');
    Route::get('create', 'SalesController@getCreateSales');
    Route::get('edit/{id}', 'SalesController@getEditSales');
    Route::get('delete/{id}', 'SalesController@getDeleteSales');
    Route::post('create', 'SalesController@postCreateEditSales');
    Route::post('edit/{id?}', 'SalesController@postCreateEditSales');
    Route::post('delete/{id}', 'SalesController@postDeleteSales');

    Route::get('mustang/{slug}', 'SalesController@getMustangInfo');
});

// SITE SETTINGS
Route::group(['prefix' => 'settings', 'middleware' => 'power:edit_site_settings'], function () {
    Route::get('/', 'SettingsController@getIndex');
    Route::post('site-status', 'SettingsController@postSiteStatus');
    Route::post('{key}', 'SettingsController@postEditSetting');
});

// GRANTS
Route::group(['prefix' => 'grants', 'namespace' => 'Users', 'middleware' => 'power:edit_inventories'], function () {
    Route::get('user-currency', 'GrantController@getUserCurrency');
    Route::post('user-currency', 'GrantController@postUserCurrency');

    Route::get('items', 'GrantController@getItems');
    Route::post('items', 'GrantController@postItems');

    Route::get('item-search', 'GrantController@getItemSearch');

    Route::get('recipes', 'GrantController@getRecipes');
    Route::post('recipes', 'GrantController@postRecipes');
});

// SIGHTINGS
Route::group(['prefix' => 'sightings', 'middleware' => 'power:manage_mustangs'], function () {
    Route::get('create', 'SightingController@getCreate');
    Route::get('edit/{id}', 'SightingController@getEdit')->whereNumber('id');
    Route::post('create', 'SightingController@postCreateEdit');
    Route::post('edit/{id}', 'SightingController@postCreateEdit')->whereNumber('id');
    Route::post('delete/{id}', 'SightingController@postDelete')->whereNumber('id');
    Route::post('release/{id?}', 'SightingController@postRelease')->whereNumber('id');
    Route::post('gallery', 'SightingController@postGallery');
    Route::post('claims/{id}/approve', 'SightingController@postApproveClaim')->whereNumber('id');
    Route::post('claims/{id}/reject', 'SightingController@postRejectClaim')->whereNumber('id');
    Route::post('return/{id}', 'SightingController@postReturn')->whereNumber('id');
    Route::get('{status?}', 'SightingController@getIndex');
});

// STORY MODE
Route::group(['prefix' => 'story', 'namespace' => 'Story', 'middleware' => 'power:manage_story'], function () {
    Route::pattern('storyId', '[0-9]+');

    Route::get('sprite-sets', 'LibraryController@getSpriteSets');
    Route::get('sprite-sets/create', 'LibraryController@getSpriteSet');
    Route::get('sprite-sets/edit/{storyId}', 'LibraryController@getSpriteSet');
    Route::post('sprite-sets/create', 'LibraryController@postSpriteSet');
    Route::post('sprite-sets/edit/{storyId}', 'LibraryController@postSpriteSet');
    Route::post('sprite-sets/{storyId}/sprites/{spriteId?}', 'LibraryController@postSprite')->whereNumber('spriteId');
    Route::get('backgrounds', 'LibraryController@getBackgrounds');
    Route::post('backgrounds/{storyId?}', 'LibraryController@postBackground');
    Route::get('tracks', 'LibraryController@getTracks');
    Route::post('tracks/{storyId?}', 'LibraryController@postTrack');
    Route::get('effects', 'LibraryController@getEffects');
    Route::get('effects/create', 'LibraryController@getEffect');
    Route::get('effects/edit/{storyId}', 'LibraryController@getEffect');
    Route::post('effects/create', 'LibraryController@postEffect');
    Route::post('effects/edit/{storyId}', 'LibraryController@postEffect');
    Route::post('library/{type}/delete/{storyId}', 'LibraryController@postDelete')->whereIn('type', ['sprite-sets', 'sprites', 'backgrounds', 'tracks', 'effects']);

    Route::get('storylines', 'StorylineController@getIndex');
    Route::get('storylines/create', 'StorylineController@getCreate');
    Route::get('storylines/edit/{storyId}', 'StorylineController@getEdit');
    Route::post('storylines/create', 'StorylineController@postCreateEdit');
    Route::post('storylines/edit/{storyId}', 'StorylineController@postCreateEdit');
    Route::post('storylines/publish/{storyId}', 'StorylineController@postPublish');
    Route::post('storylines/delete/{storyId}', 'StorylineController@postDelete');
    Route::post('sort/{type}', 'StorylineController@postSort')->whereIn('type', ['storylines', 'chapters', 'routes', 'episodes', 'pages', 'endings']);
    Route::post('parts/{type}/add/{storyId}', 'StorylineController@postAddPart')->whereIn('type', ['chapters', 'routes', 'episodes', 'endings']);
    Route::post('parts/{type}/edit/{storyId}', 'StorylineController@postEditPart')->whereIn('type', ['chapters', 'routes', 'episodes']);
    Route::post('parts/{type}/delete/{storyId}', 'StorylineController@postDeletePart')->whereIn('type', ['chapters', 'routes', 'episodes', 'endings']);
    Route::get('routes/edit/{storyId}', 'StorylineController@getRoute');
    Route::post('routes/edit/{storyId}', 'StorylineController@postExits');
    Route::get('endings/edit/{storyId}', 'StorylineController@getEnding');
    Route::post('endings/edit/{storyId}', 'StorylineController@postEnding');
    Route::get('episodes/edit/{storyId}', 'StorylineController@getEpisode');
    Route::post('pages/add/{storyId}', 'StorylineController@postAddPage');
    Route::get('pages/edit/{storyId}', 'StorylineController@getPage');
    Route::post('pages/edit/{storyId}', 'StorylineController@postPage');
    Route::post('pages/delete/{storyId}', 'StorylineController@postDeletePage');

    Route::get('preview/{storyId}', 'StorylineController@getPreview');
    Route::post('preview/{storyId}/play', 'StorylineController@postPreviewPlay');
    Route::post('preview/{storyId}/advance', 'StorylineController@postPreviewAdvance');
    Route::get('preview/{storyId}/log', 'StorylineController@getPreviewLog');

    Route::get('progress', 'StorylineController@getProgress');
    Route::post('progress/reset/{storyId}', 'StorylineController@postReset');
});

// MASTERLIST
Route::group(['prefix' => 'masterlist', 'namespace' => 'Mustangs', 'middleware' => 'power:manage_mustangs'], function () {
    Route::get('create-mustang', 'MustangController@getCreateMustang');
    Route::post('create-mustang', 'MustangController@postCreateMustang');

    Route::get('get-number', 'MustangController@getPullNumber');

    Route::get('transfers/{type}', 'MustangController@getTransferQueue');
    Route::get('transfer/{id}', 'MustangController@getTransferInfo');
    Route::get('transfer/act/{id}/{type}', 'MustangController@getTransferModal');
    Route::post('transfer/{id}', 'MustangController@postTransferQueue');

    Route::get('trades/{type}', 'MustangController@getTradeQueue');
    Route::get('trade/{id}', 'MustangController@getTradeInfo');
    Route::get('trade/act/{id}/{type}', 'MustangController@getTradeModal');
    Route::post('trade/{id}', 'MustangController@postTradeQueue');

    Route::get('create-geno', 'MustangController@getCreateGeno');
    Route::post('create-geno', 'MustangController@postCreateGeno');

    Route::get('check-subtype', 'MustangController@getCreateMustangGenoSubtype');
});
Route::group(['prefix' => 'mustang', 'namespace' => 'Mustangs', 'middleware' => 'power:edit_inventories'], function () {
    Route::post('{slug}/grant', 'GrantController@postMustangCurrency');
    Route::post('{slug}/grant-items', 'GrantController@postMustangItems');
});
Route::group(['prefix' => 'mustang', 'namespace' => 'Mustangs', 'middleware' => 'power:manage_mustangs'], function () {
    // IMAGES
    Route::get('{slug}/image', 'MustangImageController@getNewImage');
    Route::post('{slug}/image', 'MustangImageController@postNewImage');
    Route::get('image/subtype', 'MustangImageController@getNewImageSubtype');

    Route::get('image/{id}/traits', 'MustangImageController@getEditImageFeatures');
    Route::post('image/{id}/traits', 'MustangImageController@postEditImageFeatures');
    Route::get('image/traits/subtype', 'MustangImageController@getEditImageSubtype');

    Route::get('image/{id}/notes', 'MustangImageController@getEditImageNotes');
    Route::post('image/{id}/notes', 'MustangImageController@postEditImageNotes');

    Route::get('image/{id}/credits', 'MustangImageController@getEditImageCredits');
    Route::post('image/{id}/credits', 'MustangImageController@postEditImageCredits');

    Route::get('image/{id}/reupload', 'MustangImageController@getImageReupload');
    Route::post('image/{id}/reupload', 'MustangImageController@postImageReupload');

    Route::post('image/{id}/settings', 'MustangImageController@postImageSettings');

    Route::get('image/{id}/active', 'MustangImageController@getImageActive');
    Route::post('image/{id}/active', 'MustangImageController@postImageActive');

    Route::get('image/{id}/delete', 'MustangImageController@getImageDelete');
    Route::post('image/{id}/delete', 'MustangImageController@postImageDelete');

    Route::post('{slug}/images/sort', 'MustangImageController@postSortImages');

    // MUSTANG
    Route::get('{slug}/edit', 'MustangController@getEditMustang');
    Route::post('{slug}/edit', 'MustangController@postEditMustang');

    Route::get('{slug}/stats', 'MustangController@getEditMustangStats');
    Route::post('{slug}/stats', 'MustangController@postEditMustangStats');

    Route::get('{slug}/description', 'MustangController@getEditMustangDescription');
    Route::post('{slug}/description', 'MustangController@postEditMustangDescription');

    Route::get('{slug}/profile', 'MustangController@getEditMustangProfile');
    Route::post('{slug}/profile', 'MustangController@postEditMustangProfile');

    Route::get('{slug}/delete', 'MustangController@getMustangDelete');
    Route::post('{slug}/delete', 'MustangController@postMustangDelete');

    Route::post('{slug}/settings', 'MustangController@postMustangSettings');

    Route::post('{slug}/transfer', 'MustangController@postTransfer');
});
Route::group(['prefix' => 'lineage', 'namespace' => 'Mustangs', 'middleware' => 'power:manage_mustangs'], function () {
    Route::get('{id}', 'LineageController@getEditLineage')->whereNumber('id');
    Route::post('{id}', 'LineageController@postEditLineage')->whereNumber('id');
});
// Might rewrite these parts eventually so there's less code duplication...
Route::group(['prefix' => 'geno', 'namespace' => 'Mustangs', 'middleware' => 'power:manage_mustangs'], function () {
    // MUSTANG
    Route::get('{id}/edit', 'MustangController@getEditGeno');
    Route::post('{id}/edit', 'MustangController@postEditGeno');

    Route::get('{id}/stats', 'MustangController@getEditGenoStats');
    Route::post('{id}/stats', 'MustangController@postEditGenoStats');

    Route::get('{id}/description', 'MustangController@getEditGenoDescription');
    Route::post('{id}/description', 'MustangController@postEditGenoDescription');

    Route::get('{id}/profile', 'MustangController@getEditGenoProfile');
    Route::post('{id}/profile', 'MustangController@postEditGenoProfile');

    Route::get('{id}/delete', 'MustangController@getGenoDelete');
    Route::post('{id}/delete', 'MustangController@postGenoDelete');

    Route::post('{id}/settings', 'MustangController@postGenoSettings');

    Route::post('{id}/transfer', 'MustangController@postGenoTransfer');
});

// RAFFLES
Route::group(['prefix' => 'raffles', 'middleware' => 'power:manage_raffles'], function () {
    Route::get('/', 'RaffleController@getRaffleIndex');
    Route::get('edit/group/{id?}', 'RaffleController@getCreateEditRaffleGroup');
    Route::post('edit/group/{id?}', 'RaffleController@postCreateEditRaffleGroup');
    Route::get('edit/raffle/{id?}', 'RaffleController@getCreateEditRaffle');
    Route::post('edit/raffle/{id?}', 'RaffleController@postCreateEditRaffle');

    Route::get('view/{id}', 'RaffleController@getRaffleTickets');
    Route::post('view/ticket/{id}', 'RaffleController@postCreateRaffleTickets');
    Route::post('view/ticket/delete/{id}', 'RaffleController@postDeleteRaffleTicket');

    Route::get('roll/raffle/{id}', 'RaffleController@getRollRaffle');
    Route::post('roll/raffle/{id}', 'RaffleController@postRollRaffle');
    Route::get('roll/group/{id}', 'RaffleController@getRollRaffleGroup');
    Route::post('roll/group/{id}', 'RaffleController@postRollRaffleGroup');
});

// SUBMISSIONS
Route::group(['prefix' => 'submissions', 'middleware' => 'power:manage_submissions'], function () {
    Route::get('/', 'SubmissionController@getSubmissionIndex');
    Route::get('/{status}', 'SubmissionController@getSubmissionIndex')->where('status', 'pending|approved|rejected');
    Route::get('edit/{id}', 'SubmissionController@getSubmission');
    Route::post('edit/{id}/{action}', 'SubmissionController@postSubmission')->where('action', 'approve|reject|cancel');
});

// CLAIMS
Route::group(['prefix' => 'claims', 'middleware' => 'power:manage_submissions'], function () {
    Route::get('/', 'SubmissionController@getClaimIndex');
    Route::get('/{status}', 'SubmissionController@getClaimIndex')->where('status', 'pending|approved|rejected');
    Route::get('edit/{id}', 'SubmissionController@getClaim');
    Route::post('edit/{id}/{action}', 'SubmissionController@postSubmission')->where('action', 'approve|reject|cancel');
});

// SUBMISSIONS
Route::group(['prefix' => 'gallery', 'middleware' => 'power:manage_submissions'], function () {
    Route::get('/submissions', 'GalleryController@getSubmissionIndex');
    Route::get('/submissions/{status}', 'GalleryController@getSubmissionIndex')->where('status', 'pending|accepted|rejected');
    Route::get('/currency', 'GalleryController@getCurrencyIndex');
    Route::get('/currency/{status}', 'GalleryController@getCurrencyIndex')->where('status', 'pending|valued');
    Route::get('/xp', 'GalleryController@getXpIndex');
    Route::get('/xp/{status}', 'GalleryController@getXpIndex')->where('status', 'pending|awarded|denied');
    Route::post('edit/{id}/{action}', 'GalleryController@postEditSubmission')->where('action', 'accept|reject|comment|move|value|xp|give-xp|deny-xp');
});

// REPORTS
Route::group(['prefix' => 'reports', 'middleware' => 'power:manage_reports'], function () {
    Route::get('/', 'ReportController@getReportIndex');
    Route::get('/{status}', 'ReportController@getReportIndex')->where('status', 'pending|assigned|assigned-to-me|closed');
    Route::get('edit/{id}', 'ReportController@getReport');
    Route::post('edit/{id}/{action}', 'ReportController@postReport')->where('action', 'assign|close');
});

// DESIGN APPROVALS
Route::group(['prefix' => 'designs', 'middleware' => 'power:manage_mustangs'], function () {
    Route::get('edit/{id}/{action}', 'DesignController@getDesignConfirmation')->where('action', 'cancel|approve|reject');
    Route::post('edit/{id}/{action}', 'DesignController@postDesign')->where('action', 'cancel|approve|reject');
    Route::post('registration-fees', 'DesignController@postRegistrationFees');
});
Route::get('{type}/{status}', 'DesignController@getDesignIndex')->where('type', 'geno-approvals|design-approvals')->where('status', 'pending|approved|rejected');

/*
|--------------------------------------------------------------------------
| World Expansion
|--------------------------------------------------------------------------
*/
Route::group(['prefix' => 'world', 'namespace' => 'World', 'middleware' => 'power:manage_world'], function () {
    // LOCATIONS
    Route::get('location-types', 'LocationController@getIndex');
    Route::get('location-types/create', 'LocationController@getCreateLocationType');
    Route::get('location-types/edit/{id}', 'LocationController@getEditLocationType')->whereNumber('id');
    Route::get('location-types/delete/{id}', 'LocationController@getDeleteLocationType')->whereNumber('id');
    Route::post('location-types/create', 'LocationController@postCreateEditLocationType');
    Route::post('location-types/edit/{id}', 'LocationController@postCreateEditLocationType')->whereNumber('id');
    Route::post('location-types/delete/{id}', 'LocationController@postDeleteLocationType')->whereNumber('id');
    Route::post('location-types/sort', 'LocationController@postSortLocationType');

    Route::get('locations', 'LocationController@getLocationIndex');
    Route::get('locations/create', 'LocationController@getCreateLocation');
    Route::get('locations/edit/{id}', 'LocationController@getEditLocation')->whereNumber('id');
    Route::get('locations/delete/{id}', 'LocationController@getDeleteLocation')->whereNumber('id');
    Route::post('locations/create', 'LocationController@postCreateEditLocation');
    Route::post('locations/edit/{id}', 'LocationController@postCreateEditLocation')->whereNumber('id');
    Route::post('locations/delete/{id}', 'LocationController@postDeleteLocation')->whereNumber('id');
    Route::post('locations/update', 'LocationController@postUpdateLocations');

    // FAUNA
    Route::get('fauna-categories', 'FaunaController@getFaunaCategories');
    Route::get('fauna-categories/create', 'FaunaController@getCreateFaunaCategory');
    Route::get('fauna-categories/edit/{id}', 'FaunaController@getEditFaunaCategory')->whereNumber('id');
    Route::get('fauna-categories/delete/{id}', 'FaunaController@getDeleteFaunaCategory')->whereNumber('id');
    Route::post('fauna-categories/create', 'FaunaController@postCreateEditFaunaCategory');
    Route::post('fauna-categories/edit/{id}', 'FaunaController@postCreateEditFaunaCategory')->whereNumber('id');
    Route::post('fauna-categories/delete/{id}', 'FaunaController@postDeleteFaunaCategory')->whereNumber('id');
    Route::post('fauna-categories/sort', 'FaunaController@postSortFaunaCategory');

    Route::get('faunas', 'FaunaController@getFaunaIndex');
    Route::get('faunas/create', 'FaunaController@getCreateFauna');
    Route::get('faunas/edit/{id}', 'FaunaController@getEditFauna')->whereNumber('id');
    Route::get('faunas/delete/{id}', 'FaunaController@getDeleteFauna')->whereNumber('id');
    Route::post('faunas/create', 'FaunaController@postCreateEditFauna');
    Route::post('faunas/edit/{id}', 'FaunaController@postCreateEditFauna')->whereNumber('id');
    Route::post('faunas/delete/{id}', 'FaunaController@postDeleteFauna')->whereNumber('id');
    Route::post('faunas/sort', 'FaunaController@postSortFauna');

    // FLORA
    Route::get('flora-categories', 'FloraController@getFloraCategories');
    Route::get('flora-categories/create', 'FloraController@getCreateFloraCategory');
    Route::get('flora-categories/edit/{id}', 'FloraController@getEditFloraCategory')->whereNumber('id');
    Route::get('flora-categories/delete/{id}', 'FloraController@getDeleteFloraCategory')->whereNumber('id');
    Route::post('flora-categories/create', 'FloraController@postCreateEditFloraCategory');
    Route::post('flora-categories/edit/{id}', 'FloraController@postCreateEditFloraCategory')->whereNumber('id');
    Route::post('flora-categories/delete/{id}', 'FloraController@postDeleteFloraCategory')->whereNumber('id');
    Route::post('flora-categories/sort', 'FloraController@postSortFloraCategory');

    Route::get('floras', 'FloraController@getFloraIndex');
    Route::get('floras/create', 'FloraController@getCreateFlora');
    Route::get('floras/edit/{id}', 'FloraController@getEditFlora')->whereNumber('id');
    Route::get('floras/delete/{id}', 'FloraController@getDeleteFlora')->whereNumber('id');
    Route::post('floras/create', 'FloraController@postCreateEditFlora');
    Route::post('floras/edit/{id}', 'FloraController@postCreateEditFlora')->whereNumber('id');
    Route::post('floras/delete/{id}', 'FloraController@postDeleteFlora')->whereNumber('id');
    Route::post('floras/sort', 'FloraController@postSortFlora');

    // HISTORY
    Route::get('event-categories', 'EventController@getEventCategories');
    Route::get('event-categories/create', 'EventController@getCreateEventCategory');
    Route::get('event-categories/edit/{id}', 'EventController@getEditEventCategory')->whereNumber('id');
    Route::get('event-categories/delete/{id}', 'EventController@getDeleteEventCategory')->whereNumber('id');
    Route::post('event-categories/create', 'EventController@postCreateEditEventCategory');
    Route::post('event-categories/edit/{id}', 'EventController@postCreateEditEventCategory')->whereNumber('id');
    Route::post('event-categories/delete/{id}', 'EventController@postDeleteEventCategory')->whereNumber('id');
    Route::post('event-categories/sort', 'EventController@postSortEventCategory');

    Route::get('events', 'EventController@getEventIndex');
    Route::get('events/create', 'EventController@getCreateEvent');
    Route::get('events/edit/{id}', 'EventController@getEditEvent')->whereNumber('id');
    Route::get('events/delete/{id}', 'EventController@getDeleteEvent')->whereNumber('id');
    Route::post('events/create', 'EventController@postCreateEditEvent');
    Route::post('events/edit/{id}', 'EventController@postCreateEditEvent')->whereNumber('id');
    Route::post('events/delete/{id}', 'EventController@postDeleteEvent')->whereNumber('id');
    Route::post('events/sort', 'EventController@postSortEvent');

    // HISTORY
    Route::get('figure-categories', 'FigureController@getFigureCategories');
    Route::get('figure-categories/create', 'FigureController@getCreateFigureCategory');
    Route::get('figure-categories/edit/{id}', 'FigureController@getEditFigureCategory')->whereNumber('id');
    Route::get('figure-categories/delete/{id}', 'FigureController@getDeleteFigureCategory')->whereNumber('id');
    Route::post('figure-categories/create', 'FigureController@postCreateEditFigureCategory');
    Route::post('figure-categories/edit/{id}', 'FigureController@postCreateEditFigureCategory')->whereNumber('id');
    Route::post('figure-categories/delete/{id}', 'FigureController@postDeleteFigureCategory')->whereNumber('id');
    Route::post('figure-categories/sort', 'FigureController@postSortFigureCategory');

    Route::get('figures', 'FigureController@getFigureIndex');
    Route::get('figures/create', 'FigureController@getCreateFigure');
    Route::get('figures/edit/{id}', 'FigureController@getEditFigure')->whereNumber('id');
    Route::get('figures/delete/{id}', 'FigureController@getDeleteFigure')->whereNumber('id');
    Route::post('figures/create', 'FigureController@postCreateEditFigure');
    Route::post('figures/edit/{id}', 'FigureController@postCreateEditFigure')->whereNumber('id');
    Route::post('figures/delete/{id}', 'FigureController@postDeleteFigure')->whereNumber('id');
    Route::post('figures/sort', 'FigureController@postSortFigure');

    // FACTIONS
    Route::get('faction-types', 'FactionController@getIndex');
    Route::get('faction-types/create', 'FactionController@getCreateFactionType');
    Route::get('faction-types/edit/{id}', 'FactionController@getEditFactionType')->whereNumber('id');
    Route::get('faction-types/delete/{id}', 'FactionController@getDeleteFactionType')->whereNumber('id');
    Route::post('faction-types/create', 'FactionController@postCreateEditFactionType');
    Route::post('faction-types/edit/{id}', 'FactionController@postCreateEditFactionType')->whereNumber('id');
    Route::post('faction-types/delete/{id}', 'FactionController@postDeleteFactionType')->whereNumber('id');
    Route::post('faction-types/sort', 'FactionController@postSortFactionType');

    Route::get('factions', 'FactionController@getFactionIndex');
    Route::get('factions/create', 'FactionController@getCreateFaction');
    Route::get('factions/edit/{id}', 'FactionController@getEditFaction')->whereNumber('id');
    Route::get('factions/delete/{id}', 'FactionController@getDeleteFaction')->whereNumber('id');
    Route::post('factions/create', 'FactionController@postCreateEditFaction');
    Route::post('factions/edit/{id}', 'FactionController@postCreateEditFaction')->whereNumber('id');
    Route::post('factions/delete/{id}', 'FactionController@postDeleteFaction')->whereNumber('id');
    Route::post('factions/sort', 'FactionController@postSortFaction');

    // CONCEPTS
    Route::get('concept-categories', 'ConceptController@getConceptCategories');
    Route::get('concept-categories/create', 'ConceptController@getCreateConceptCategory');
    Route::get('concept-categories/edit/{id}', 'ConceptController@getEditConceptCategory')->whereNumber('id');
    Route::get('concept-categories/delete/{id}', 'ConceptController@getDeleteConceptCategory')->whereNumber('id');
    Route::post('concept-categories/create', 'ConceptController@postCreateEditConceptCategory');
    Route::post('concept-categories/edit/{id}', 'ConceptController@postCreateEditConceptCategory')->whereNumber('id');
    Route::post('concept-categories/delete/{id}', 'ConceptController@postDeleteConceptCategory')->whereNumber('id');
    Route::post('concept-categories/sort', 'ConceptController@postSortConceptCategory');

    Route::get('concepts', 'ConceptController@getConceptIndex');
    Route::get('concepts/create', 'ConceptController@getCreateConcept');
    Route::get('concepts/edit/{id}', 'ConceptController@getEditConcept')->whereNumber('id');
    Route::get('concepts/delete/{id}', 'ConceptController@getDeleteConcept')->whereNumber('id');
    Route::post('concepts/create', 'ConceptController@postCreateEditConcept');
    Route::post('concepts/edit/{id}', 'ConceptController@postCreateEditConcept')->whereNumber('id');
    Route::post('concepts/delete/{id}', 'ConceptController@postDeleteConcept')->whereNumber('id');
    Route::post('concepts/sort', 'ConceptController@postSortConcept');

    Route::get('glossary', 'GlossaryController@getGlossaryIndex');
    Route::post('glossary/toggle-setting', 'GlossaryController@postToggleSetting');
    Route::get('glossary/create', 'GlossaryController@getCreateEditTerm');
    Route::get('glossary/edit/{id}', 'GlossaryController@getCreateEditTerm')->whereNumber('id');
    Route::post('glossary/create', 'GlossaryController@postCreateEditTerm');
    Route::post('glossary/edit/{id}', 'GlossaryController@postCreateEditTerm')->whereNumber('id');
    Route::get('glossary/delete/{id}', 'GlossaryController@getDeleteTerm')->whereNumber('id');
    Route::post('glossary/delete/{id}', 'GlossaryController@postDeleteTerm')->whereNumber('id');
});
