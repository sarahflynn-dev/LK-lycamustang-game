<?php

/*
|--------------------------------------------------------------------------
| Browse Routes
|--------------------------------------------------------------------------
|
| Routes for pages that don't require being logged in to view,
| specifically the information pages.
|
*/

/**************************************************************************************************
    Widgets
**************************************************************************************************/

Route::get('items/{id}', 'Users\InventoryController@getStack');
Route::get('items/mustang/{id}', 'Users\InventoryController@getMustangStack');

/**************************************************************************************************
    News
**************************************************************************************************/
// PROFILES
Route::group(['prefix' => 'news'], function () {
    Route::get('/', 'NewsController@getIndex');
    Route::get('{id}.{slug?}', 'NewsController@getNews');
    Route::get('{id}.', 'NewsController@getNews');
});

/**************************************************************************************************
    Sales
**************************************************************************************************/
// PROFILES
Route::group(['prefix' => 'sales'], function () {
    Route::get('/', 'SalesController@getIndex');
    Route::get('{id}.{slug?}', 'SalesController@getSales');
    Route::get('{id}.', 'SalesController@getSales');
});

/**************************************************************************************************
    Users
**************************************************************************************************/
Route::get('/users', 'BrowseController@getUsers');
Route::get('/facilities', 'BrowseController@getFacilities');
Route::get('/blacklist', 'BrowseController@getBlacklist');
Route::get('/deactivated-list', 'BrowseController@getDeactivated');

// PROFILES
Route::group(['prefix' => 'user', 'namespace' => 'Users'], function () {
    Route::get('{name}/gallery', 'UserController@getUserGallery');
    Route::get('{name}/favorites', 'UserController@getUserFavorites');
    Route::get('{name}/favorites/own-mustangs', 'UserController@getUserOwnMustangFavorites');

    Route::get('{name}', 'UserController@getUser');
    Route::get('{name}/aliases', 'UserController@getUserAliases');
    Route::get('{name}/mustangs', 'UserController@getUserMustangs');
    Route::get('{name}/sublist/{key}', 'UserController@getUserSublist');
    Route::get('{name}/genos', 'UserController@getUserGenos');
    Route::get('{name}/handlers', 'UserController@getUserHandlers');
    Route::get('{name}/inventory', 'UserController@getUserInventory');
    Route::get('{name}/bank', 'UserController@getUserBank');

    Route::get('{name}/currency-logs', 'UserController@getUserCurrencyLogs');
    Route::get('{name}/item-logs', 'UserController@getUserItemLogs');
    Route::get('{name}/recipe-logs', 'UserController@getUserRecipeLogs');
    Route::get('{name}/'.__('showcase.showcases'), 'UserController@getShowcases');
    Route::get('{name}/ownership', 'UserController@getUserOwnershipLogs');
    Route::get('{name}/submissions', 'UserController@getUserSubmissions');
});

/**************************************************************************************************
    Mustangs
**************************************************************************************************/
Route::get('/masterlist', 'BrowseController@getMustangs');
Route::get('/genos', 'BrowseController@getGenos');
Route::get('/handlers', 'CharacterController@getHandlers');
Route::get('/handlers/{id}', 'CharacterController@getHandler')->whereNumber('id');
Route::get('/sublist/{key}', 'BrowseController@getSublist');
Route::group(['prefix' => 'mustang', 'namespace' => 'Mustangs'], function () {
    Route::get('{slug}', 'MustangController@getMustang');
    Route::get('{slug}/profile', 'MustangController@getMustangProfile');
    Route::get('{slug}/bank', 'MustangController@getMustangBank');
    Route::get('{slug}/inventory', 'MustangController@getMustangInventory');
    Route::get('{slug}/images', 'MustangController@getMustangImages');

    Route::get('{slug}/currency-logs', 'MustangController@getMustangCurrencyLogs');
    Route::get('{slug}/item-logs', 'MustangController@getMustangItemLogs');
    Route::get('{slug}/ownership', 'MustangController@getMustangOwnershipLogs');
    Route::get('{slug}/change-log', 'MustangController@getMustangLogs');
    Route::get('{slug}/submissions', 'MustangController@getMustangSubmissions');

    Route::get('{slug}/gallery', 'MustangController@getMustangGallery');

    Route::get('{slug}/lineage', 'LineageController@getLineage');
    Route::get('{slug}/breeding-slots', 'BreedingSlotController@getMustangSlots');
    Route::get('{slug}/{type}', 'LineageController@getDescendants')->whereIn('type', ['children', 'grandchildren', 'great-grandchildren']);
});
Route::group(['prefix' => 'geno', 'namespace' => 'Mustangs'], function () {
    Route::get('{id}', 'GenoController@getMustang');
    Route::get('{id}/profile', 'GenoController@getMustangProfile');
    Route::get('{id}/ownership', 'GenoController@getMustangOwnershipLogs');
    Route::get('{id}/change-log', 'GenoController@getMustangLogs');
});

/**************************************************************************************************
    World
**************************************************************************************************/

Route::group(['prefix' => 'world'], function () {
    Route::get('/', 'WorldController@getIndex');

    Route::get('currencies', 'WorldController@getCurrencies');
    Route::get('genetics', 'WorldController@getGenetics');
    Route::get('genetics/random', 'WorldController@getRandomGenotype');
    Route::get('rarities', 'WorldController@getRarities');
    Route::get('species', 'WorldController@getSpecieses');
    Route::get('subtypes', 'WorldController@getSubtypes');
    Route::get('species/{id}/traits', 'WorldController@getSpeciesFeatures');
    Route::get('species/{speciesId}/trait/{id}', 'WorldController@getSpeciesFeatureDetail')->where(['id' => '[0-9]+', 'speciesId' => '[0-9]+']);
    Route::get('item-categories', 'WorldController@getItemCategories');
    Route::get('items', 'WorldController@getItems');
    Route::get('items/{id}', 'WorldController@getItem');
    Route::get('recipes', 'WorldController@getRecipes');
    Route::get('recipes/{id}', 'WorldController@getRecipe')->whereNumber('id');
    Route::get('trait-categories', 'WorldController@getFeatureCategories');
    Route::get('traits', 'WorldController@getFeatures');
    Route::get('mustang-categories', 'WorldController@getMustangCategories');
});

Route::group(['prefix' => 'missions'], function () {
    Route::get('/', 'MissionsController@getIndex');
    Route::get('mission-categories', 'MissionsController@getMissionCategories');
    Route::get('missions', 'MissionsController@getMissions');
    Route::get('{id}', 'MissionsController@getMission');
});

Route::group(['prefix' => 'shops'], function () {
    Route::get('/', 'ShopController@getIndex');
    Route::get('{id}', 'ShopController@getShop')->where(['id' => '[0-9]+']);
    Route::get('{id}/{stockId}', 'ShopController@getShopStock')->where(['id' => '[0-9]+', 'stockId' => '[0-9]+']);
});

// Dailies extension
Route::group(['prefix' => __('dailies.dailies')], function () {
    Route::get('/', 'DailyController@getIndex');
    Route::get('{id}', 'DailyController@getDaily')->whereNumber('id');
});

/**************************************************************************************************
    Site Pages
**************************************************************************************************/
Route::get('credits', 'PageController@getCreditsPage');
Route::get('info/{key}', 'PageController@getPage');
Route::get('todos', 'PageController@getTodos');

/**************************************************************************************************
    Raffles
**************************************************************************************************/
Route::group(['prefix' => 'raffles'], function () {
    Route::get('/', 'RaffleController@getRaffleIndex');
    Route::get('view/{id}', 'RaffleController@getRaffleTickets');
});

/**************************************************************************************************
    Submissions
**************************************************************************************************/
Route::group(['prefix' => 'submissions', 'namespace' => 'Users'], function () {
    Route::get('view/{id}', 'SubmissionController@getSubmission');
});
Route::group(['prefix' => 'claims', 'namespace' => 'Users'], function () {
    Route::get('view/{id}', 'SubmissionController@getClaim');
});

/**************************************************************************************************
    Comments
**************************************************************************************************/
Route::get('comment/{id}', 'PermalinkController@getComment');

/**************************************************************************************************
    Galleries
**************************************************************************************************/
Route::group(['prefix' => 'gallery'], function () {
    Route::get('/', 'GalleryController@getGalleryIndex');
    Route::get('all', 'GalleryController@getAll');
    Route::get('{id}', 'GalleryController@getGallery');
    Route::get('view/{id}', 'GalleryController@getSubmission');
    Route::get('view/favorites/{id}', 'GalleryController@getSubmissionFavorites');
});

/**************************************************************************************************
    Reports
**************************************************************************************************/
Route::group(['prefix' => 'reports', 'namespace' => 'Users'], function () {
    Route::get('/bug-reports', 'ReportController@getBugIndex');
});

// Showcases extension
Route::group(['prefix' => __('showcase.showcases')], function () {
    Route::get(__('showcase.showcase').'-index', 'ShowcaseController@getIndex');
    Route::get(__('showcase.showcase').'/{id}', 'ShowcaseController@getShowcase')->whereNumber('id');
});

// Character Creator extension
Route::group(['prefix' => 'character-creator'], function () {
    Route::get('/', 'CharacterCreatorController@getIndex');
    Route::get('{id}', 'CharacterCreatorController@getCreator')->whereNumber('id');
    Route::get('{id}.{slug}', 'CharacterCreatorController@getCreator')->whereNumber('id');
});

/*
|--------------------------------------------------------------------------
| World Expansion
|--------------------------------------------------------------------------
*/

Route::group(['prefix' => 'world', 'namespace' => 'WorldExpansion'], function () {
    Route::get('info', 'WorldExpansionController@getIndex');
    Route::get('glossary', 'WorldExpansionController@getGlossary');

    Route::get('locations', 'LocationController@getLocations');
    Route::get('locations/{id}', 'LocationController@getLocation')->whereNumber('id');
    Route::get('locations/{id}/submissions', 'LocationController@getLocationSubmissions');
    Route::get('location-types', 'LocationController@getLocationTypes');
    Route::get('location-types/{id}', 'LocationController@getLocationType')->whereNumber('id');

    Route::get('faunas', 'NatureController@getFaunas');
    Route::get('faunas/{id}', 'NatureController@getFauna')->whereNumber('id');
    Route::get('fauna-categories', 'NatureController@getFaunaCategories');
    Route::get('fauna-categories/{id}', 'NatureController@getFaunaCategory')->whereNumber('id');

    Route::get('floras', 'NatureController@getFloras');
    Route::get('floras/{id}', 'NatureController@getFlora')->whereNumber('id');
    Route::get('flora-categories', 'NatureController@getFloraCategories');
    Route::get('flora-categories/{id}', 'NatureController@getFloraCategory')->whereNumber('id');

    Route::get('events', 'EventController@getEvents');
    Route::get('events/{id}', 'EventController@getEvent')->whereNumber('id');
    Route::get('event-categories', 'EventController@getEventCategories');
    Route::get('event-categories/{id}', 'EventController@getEventCategory')->whereNumber('id');

    Route::get('figures', 'FigureController@getFigures');
    Route::get('figures/{id}', 'FigureController@getFigure')->whereNumber('id');
    Route::get('figure-categories', 'FigureController@getFigureCategories');
    Route::get('figure-categories/{id}', 'FigureController@getFigureCategory')->whereNumber('id');

    Route::get('factions', 'FactionController@getFactions');
    Route::get('factions/{id}', 'FactionController@getFaction')->whereNumber('id');
    Route::get('faction-types', 'FactionController@getFactionTypes');
    Route::get('faction-types/{id}', 'FactionController@getFactionType')->whereNumber('id');
    Route::get('factions/{id}/members', 'FactionController@getFactionMembers');

    Route::get('concepts', 'ConceptController@getConcepts');
    Route::get('concepts/{id}', 'ConceptController@getConcept')->whereNumber('id');
    Route::get('concept-categories', 'ConceptController@getConceptCategories');
    Route::get('concept-categories/{id}', 'ConceptController@getConceptCategory')->whereNumber('id');
});
