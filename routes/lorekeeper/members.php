<?php

/*
|--------------------------------------------------------------------------
| Member Routes
|--------------------------------------------------------------------------
|
| Routes for logged in users with a linked dA account.
|
*/

/**************************************************************************************************
    Users
**************************************************************************************************/

Route::group(['prefix' => 'notifications', 'namespace' => 'Users'], function () {
    Route::get('/', 'AccountController@getNotifications');
    Route::get('delete/{id}', 'AccountController@getDeleteNotification');
    Route::post('clear', 'AccountController@postClearNotifications');
    Route::post('clear/{type}', 'AccountController@postClearNotifications');
});

Route::post('getting-started/hide', 'Users\AccountController@postHideGettingStarted');

Route::group(['prefix' => 'account', 'namespace' => 'Users'], function () {
    Route::get('settings', 'AccountController@getSettings');
    Route::post('world', 'AccountController@postWorld');
    Route::post('profile', 'AccountController@postProfile');
    Route::post('password', 'AccountController@postPassword');
    Route::post('email', 'AccountController@postEmail');
    Route::post('avatar', 'AccountController@postAvatar');
    Route::post('username', 'AccountController@postUsername');
    Route::get('aliases', 'AccountController@getAliases');
    Route::get('make-primary/{id}', 'AccountController@getMakePrimary');
    Route::post('make-primary/{id}', 'AccountController@postMakePrimary');
    Route::get('hide-alias/{id}', 'AccountController@getHideAlias');
    Route::post('hide-alias/{id}', 'AccountController@postHideAlias');
    Route::get('remove-alias/{id}', 'AccountController@getRemoveAlias');
    Route::post('remove-alias/{id}', 'AccountController@postRemoveAlias');
    Route::post('dob', 'AccountController@postBirthday');
    Route::post('likes', 'AccountController@postAllowLikes');
    Route::post('alerts', 'AccountController@postAlerts')->middleware(['staff', 'throttle:10,1']);

    Route::get('two-factor/confirm', 'AccountController@getConfirmTwoFactor');
    Route::post('two-factor/enable', 'AccountController@postEnableTwoFactor');
    Route::post('two-factor/confirm', 'AccountController@postConfirmTwoFactor');
    Route::post('two-factor/disable', 'AccountController@postDisableTwoFactor');

    Route::get('deactivate', 'AccountController@getDeactivate');
    Route::get('deactivate-confirm', 'AccountController@getDeactivateConfirmation');
    Route::post('deactivate', 'AccountController@postDeactivate');

    Route::get('bookmarks', 'BookmarkController@getBookmarks');
    Route::get('bookmarks/create', 'BookmarkController@getCreateBookmark');
    Route::get('bookmarks/edit/{id}', 'BookmarkController@getEditBookmark');
    Route::post('bookmarks/create', 'BookmarkController@postCreateEditBookmark');
    Route::post('bookmarks/edit/{id}', 'BookmarkController@postCreateEditBookmark');
    Route::get('bookmarks/delete/{id}', 'BookmarkController@getDeleteBookmark');
    Route::post('bookmarks/delete/{id}', 'BookmarkController@postDeleteBookmark');
});

Route::group(['prefix' => 'patrols'], function () {
    Route::get('/', 'PatrolController@getIndex');
    Route::get('{id}', 'PatrolController@getPatrol')->whereNumber('id');
    Route::post('{id}', 'PatrolController@postSend')->whereNumber('id');
    Route::post('finish/{id}', 'PatrolController@postFinish')->whereNumber('id');
});

Route::group(['prefix' => 'sightings'], function () {
    Route::get('/', 'SightingController@getIndex');
    Route::get('{id}', 'SightingController@getSighting')->whereNumber('id');
    Route::post('{id}/start', 'SightingController@postStart')->whereNumber('id');
    Route::post('{id}/choose', 'SightingController@postChoose')->whereNumber('id');
    Route::post('{id}/give-up', 'SightingController@postGiveUp')->whereNumber('id');
    Route::post('{id}/claim', 'SightingController@postClaim')->whereNumber('id');
});

Route::group(['prefix' => 'story'], function () {
    Route::get('/', 'StoryController@getIndex');
    Route::get('{id}', 'StoryController@getStoryline')->whereNumber('id');
    Route::get('{id}/play', 'StoryController@getPlay')->whereNumber('id');
    Route::post('{id}/play', 'StoryController@postPlay')->whereNumber('id');
    Route::post('{id}/advance', 'StoryController@postAdvance')->whereNumber('id');
    Route::get('{id}/log', 'StoryController@getLog')->whereNumber('id');
    Route::post('{id}/art', 'StoryController@postArt')->whereNumber('id');
    Route::post('{id}/art/cancel', 'StoryController@postCancelArt')->whereNumber('id');
});

Route::group(['prefix' => 'inventory', 'namespace' => 'Users'], function () {
    Route::get('/', 'InventoryController@getIndex');
    Route::post('edit', 'InventoryController@postEdit');
    // Reloading after an error opens this as a page
    Route::get('edit', fn () => redirect('inventory'));
    Route::get('account-search', 'InventoryController@getAccountSearch');
    Route::get('full-inventory', 'InventoryController@getFullInventory');
    Route::get('consolidate-inventory', 'InventoryController@getConsolidateInventory');
    Route::post('consolidate', 'InventoryController@postConsolidateInventory');

    Route::get('selector', 'InventoryController@getSelector');

    // Showcases extension
    Route::get('quickstock-'.__('showcase.showcase'), 'ShowcaseController@getStockFromInventory');
    Route::post('quickstock-'.__('showcase.showcase').'-items', 'ShowcaseController@postStockFromInventory');
});

Route::redirect('stable', '/mustangs');
Route::group(['prefix' => 'mustangs', 'namespace' => 'Users'], function () {
    Route::get('/', 'MustangController@getIndex');
    Route::post('sort', 'MustangController@postSortMustangs');
    Route::post('select', 'MustangController@postSelectMustang');
    Route::post('herd', 'MustangController@postHerdName');
    Route::post('{id}/care', 'MustangController@postCare')->whereNumber('id');
    Route::post('{id}/train', 'MustangController@postTrain')->whereNumber('id');
    Route::redirect('facility', '/mustangs?tab=facility');
    Route::post('facility', 'MustangController@postFacility');
    Route::post('facility/edit', 'MustangController@postFacilityDetails');
    Route::post('facility/cancel/{id}', 'MustangController@postCancelFacility')->whereNumber('id');
    Route::get('facility/offspring', 'MustangController@getOffspring');
    Route::post('facility/breed', 'MustangController@postBreed');

    Route::get('transfers/{type}', 'MustangController@getTransfers');
    Route::post('transfer/act/{id}', 'MustangController@postHandleTransfer');

    Route::get('genos', 'MustangController@getGenos');
    Route::get('genos/studio', 'MustangController@getGenoStudio');
});

Route::group(['prefix' => 'imports'], function () {
    Route::get('/', 'ImportController@getIndex');
    Route::get('preview', 'ImportController@getPreview');
    Route::post('random', 'ImportController@postRandom');
    Route::post('custom', 'ImportController@postCustom');
});
Route::group(['prefix' => 'imports', 'namespace' => 'Users'], function () {
    Route::get('new', 'MustangController@getNewImport');
});

Route::group(['prefix' => 'characters'], function () {
    Route::get('/', 'CharacterController@getIndex');
    Route::post('sort', 'CharacterController@postSort');
    Route::get('create', 'CharacterController@getCreateEdit');
    Route::post('create', 'CharacterController@postCreateEdit');
    Route::get('edit/{id}', 'CharacterController@getCreateEdit')->whereNumber('id');
    Route::post('edit/{id}', 'CharacterController@postCreateEdit')->whereNumber('id');
    Route::post('delete/{id}', 'CharacterController@postDelete')->whereNumber('id');
    Route::post('{id}/world', 'CharacterController@postWorld')->whereNumber('id');
    Route::post('{id}/like', 'CharacterController@postLike')->whereNumber('id');
});
Route::get('likes-leaderboard', 'CharacterController@getLikesLeaderboard');

Route::group(['prefix' => 'equipment'], function () {
    Route::post('remove/{id}', 'EquipmentController@postRemove')->whereNumber('id');
    Route::post('character/{id}/buy-slot', 'EquipmentController@postBuySlot')->whereNumber('id');
    Route::post('{type}/{id}/equip', 'EquipmentController@postEquip')->whereNumber('id');
    Route::post('{type}/{id}/sort', 'EquipmentController@postSort')->whereNumber('id');
    Route::post('{type}/{id}/background', 'EquipmentController@postBackground')->whereNumber('id');
    // These are where buttons send to. Reloading after an error opens one as a page, so it leads back to the wearer
    Route::get('remove/{id}', 'EquipmentController@getReturn')->whereNumber('id');
    Route::get('{type}/{id}/{action}', 'EquipmentController@getReturn')->whereNumber('id')->where('action', 'equip|sort|background|buy-slot');
});

Route::group(['prefix' => 'bank', 'namespace' => 'Users'], function () {
    Route::get('/', 'BankController@getIndex');
    Route::post('transfer', 'BankController@postTransfer');
});

Route::group(['prefix' => 'trades', 'namespace' => 'Users'], function () {
    Route::get('{status}', 'TradeController@getIndex')->where('status', 'open|pending|completed|rejected|canceled');
    Route::get('create', 'TradeController@getCreateTrade');
    Route::get('{id}/edit', 'TradeController@getEditTrade')->where('id', '[0-9]+');
    Route::post('create', 'TradeController@postCreateTrade');
    Route::post('{id}/edit', 'TradeController@postEditTrade')->where('id', '[0-9]+');
    Route::get('{id}', 'TradeController@getTrade')->where('id', '[0-9]+');

    Route::get('{id}/confirm-offer', 'TradeController@getConfirmOffer');
    Route::post('{id}/confirm-offer', 'TradeController@postConfirmOffer');
    Route::get('{id}/confirm-trade', 'TradeController@getConfirmTrade');
    Route::post('{id}/confirm-trade', 'TradeController@postConfirmTrade');
    Route::get('{id}/cancel-trade', 'TradeController@getCancelTrade');
    Route::post('{id}/cancel-trade', 'TradeController@postCancelTrade');
});

/**************************************************************************************************
    Mustangs
**************************************************************************************************/
Route::group(['prefix' => 'mustang', 'namespace' => 'Mustangs'], function () {
    Route::get('{slug}/profile/edit', 'MustangController@getEditMustangProfile');
    Route::post('{slug}/profile/edit', 'MustangController@postEditMustangProfile');
    Route::post('{slug}/world', 'MustangController@postWorld');

    Route::post('{slug}/inventory/edit', 'MustangController@postInventoryEdit');

    Route::post('{slug}/bank/transfer', 'MustangController@postCurrencyTransfer');
    Route::get('{slug}/transfer', 'MustangController@getTransfer');
    Route::post('{slug}/transfer', 'MustangController@postTransfer');
    Route::post('{slug}/transfer/{id}/cancel', 'MustangController@postCancelTransfer');

    Route::post('{slug}/approval', 'MustangController@postMustangApproval');
    Route::get('{slug}/approval', 'MustangController@getMustangApproval');

    Route::post('{slug}/like', 'MustangController@postLike');

    Route::post('{slug}/breeding-slots', 'BreedingSlotController@postReserve');
});
Route::group(['prefix' => 'breeding-slots', 'namespace' => 'Mustangs'], function () {
    Route::get('/', 'BreedingSlotController@getIndex');
    Route::post('{id}/{action}', 'BreedingSlotController@postAction')->whereNumber('id')->whereIn('action', ['accept', 'cancel', 'pass-on', 'give-back', 'ask-back']);
});
Route::group(['prefix' => 'geno', 'namespace' => 'Mustangs'], function () {
    Route::get('{id}/profile/edit', 'GenoController@getEditMustangProfile');
    Route::post('{id}/profile/edit', 'GenoController@postEditMustangProfile');

    Route::get('{id}/transfer', 'GenoController@getTransfer');
    Route::post('{id}/transfer', 'GenoController@postTransfer');
    Route::post('{id}/transfer/{id2}/cancel', 'GenoController@postCancelTransfer');

    Route::get('{id}/studio', 'GenoController@getStudio');
    Route::get('{id}/studio/preview', 'GenoController@getStudioPreview');
    Route::post('{id}/studio', 'GenoController@postStudio');

    Route::get('{id}/reroll', 'GenoController@getReroll');
    Route::post('{id}/reroll', 'GenoController@postReroll');

    Route::post('{id}/approval', 'GenoController@postMustangApproval');
    Route::get('{id}/approval', 'GenoController@getMustangApproval');
});

/**************************************************************************************************
    Submissions
**************************************************************************************************/

Route::group(['prefix' => 'gallery'], function () {
    Route::get('submissions/{type}', 'GalleryController@getUserSubmissions')->where('type', 'draft|pending|accepted|rejected');

    Route::post('favorite/{id}', 'GalleryController@postFavoriteSubmission');

    Route::get('submit/{id}', 'GalleryController@getNewGallerySubmission');
    Route::get('submit/mustang/{slug}', 'GalleryController@getMustangInfo');
    Route::get('submit/handler/{id}', 'GalleryController@getHandlerInfo')->whereNumber('id');
    Route::get('edit/{id}', 'GalleryController@getEditGallerySubmission');
    Route::get('queue/{id}', 'GalleryController@getSubmissionLog');
    Route::post('submit', 'GalleryController@postCreateEditGallerySubmission');
    Route::post('edit/{id}', 'GalleryController@postCreateEditGallerySubmission');

    Route::post('collaborator/{id}', 'GalleryController@postEditCollaborator');

    Route::get('archive/{id}', 'GalleryController@getArchiveSubmission');
    Route::post('archive/{id}', 'GalleryController@postArchiveSubmission');
});

Route::group(['prefix' => 'submissions', 'namespace' => 'Users'], function () {
    Route::get('/', 'SubmissionController@getIndex');
    Route::get('new', 'SubmissionController@getNewSubmission');
    Route::get('new/mustang/{slug}', 'SubmissionController@getMustangInfo');
    Route::get('new/mission/{id}', 'SubmissionController@getMissionInfo');
    Route::get('new/mission/{id}/characters', 'SubmissionController@getMissionCharacters')->whereNumber('id');
    Route::post('new', 'SubmissionController@postNewSubmission');
    Route::post('new/{draft}', 'SubmissionController@postNewSubmission')->where('draft', 'draft');
    Route::get('draft/{id}', 'SubmissionController@getEditSubmission');
    Route::post('draft/{id}', 'SubmissionController@postEditSubmission');
    Route::post('draft/{id}/{submit}', 'SubmissionController@postEditSubmission')->where('submit', 'submit');
    Route::post('draft/{id}/delete', 'SubmissionController@postDeleteSubmission');
    Route::post('draft/{id}/cancel', 'SubmissionController@postCancelSubmission');
});

Route::group(['prefix' => 'claims', 'namespace' => 'Users'], function () {
    Route::get('/', 'SubmissionController@getClaimsIndex');
    Route::get('new', 'SubmissionController@getNewClaim');
    Route::post('new', 'SubmissionController@postNewClaim');
    Route::post('new/{draft}', 'SubmissionController@postNewClaim')->where('draft', 'draft');
    Route::get('draft/{id}', 'SubmissionController@getEditClaim');
    Route::post('draft/{id}', 'SubmissionController@postEditClaim');
    Route::post('draft/{id}/{submit}', 'SubmissionController@postEditClaim')->where('submit', 'submit');
    Route::post('draft/{id}/delete', 'SubmissionController@postDeleteClaim');
    Route::post('draft/{id}/cancel', 'SubmissionController@postCancelClaim');
});

Route::group(['prefix' => 'reports', 'namespace' => 'Users'], function () {
    Route::get('/', 'ReportController@getReportsIndex');
    Route::get('new', 'ReportController@getNewReport');
    Route::post('new', 'ReportController@postNewReport');
    Route::get('view/{id}', 'ReportController@getReport');
});

Route::group(['prefix' => 'designs', 'namespace' => 'Mustangs'], function () {
    Route::get('{type?}', 'DesignController@getDesignUpdateIndex')->where('type', 'draft|pending|approved|rejected');
    Route::get('{id}', 'DesignController@getDesignUpdate');
    Route::get('{id}/{section}', 'DesignController@getSection')->where('section', 'image|traits|addons|comments');

    Route::post('{id}/save', 'DesignController@postSave')->whereNumber('id');
    Route::post('{id}/image', 'DesignController@postCredits')->whereNumber('id');
    Route::get('traits/subtype', 'DesignController@getFeaturesSubtype');

    Route::get('{id}/confirm', 'DesignController@getConfirm');
    Route::post('{id}/submit', 'DesignController@postSubmit');

    Route::get('{id}/delete', 'DesignController@getDelete');
    Route::post('{id}/delete', 'DesignController@postDelete');
});

/**************************************************************************************************
    Shops
**************************************************************************************************/

Route::group(['prefix' => 'shops'], function () {
    Route::post('buy', 'ShopController@postBuy');
    Route::get('history', 'ShopController@getPurchaseHistory');
});

// Dailies extension
Route::group(['prefix' => __('dailies.dailies')], function () {
    Route::post('{id}', 'DailyController@postRoll')->whereNumber('id');
});

/**************************************************************************************************
    Comments
**************************************************************************************************/
Route::group(['prefix' => 'comments', 'namespace' => 'Comments'], function () {
    Route::post('make/{model}/{id}', 'CommentController@store');
    Route::delete('/{comment}', 'CommentController@destroy')->name('comments.destroy');
    Route::post('edit/{comment}', 'CommentController@update')->name('comments.update');
    Route::post('/{comment}', 'CommentController@reply')->name('comments.reply');
    Route::post('/{id}/feature', 'CommentController@feature')->name('comments.feature');
    Route::post('/{id}/like/{action}', 'CommentController@like')->name('comments.like');
    Route::get('/liked', 'CommentController@getLikedComments');
});

/**************************************************************************************************
    Showcases (Showcases extension)
**************************************************************************************************/

Route::group(['prefix' => __('showcase.showcases'), 'namespace' => 'Users'], function () {
    Route::get('/', 'ShowcaseController@getUserIndex');
    Route::get('create', 'ShowcaseController@getCreateShowcase');
    Route::post('create', 'ShowcaseController@postCreateEditShowcase');
    Route::get('edit/{id}', 'ShowcaseController@getEditShowcase')->whereNumber('id');
    Route::post('edit/{id}', 'ShowcaseController@postCreateEditShowcase')->whereNumber('id');
    Route::get('delete/{id}', 'ShowcaseController@getDeleteShowcase')->whereNumber('id');
    Route::post('delete/{id}', 'ShowcaseController@postDeleteShowcase')->whereNumber('id');
    Route::post('sort', 'ShowcaseController@postSortShowcase');
    Route::post('stock/{id}', 'ShowcaseController@postEditStock')->whereNumber('id');
});

/**************************************************************************************************
    Character Creator (Character Creator extension)
**************************************************************************************************/

Route::group(['prefix' => 'crafting', 'namespace' => 'Users'], function () {
    Route::get('/', 'CraftingController@getIndex');
    Route::get('{id}', 'CraftingController@getCraft')->whereNumber('id');
    Route::post('{id}', 'CraftingController@postCraft')->whereNumber('id')->middleware('throttle:30,1');
});

Route::group(['prefix' => 'character-creator'], function () {
    Route::get('pictures', 'CharacterCreatorController@getPictures');
    Route::post('{id}/create', 'CharacterCreatorController@postCreate')->whereNumber('id')->middleware('throttle:10,1');
});

/**************************************************************************************************
    Downloads
**************************************************************************************************/

Route::get('downloads/file/{id}', 'DownloadController@getFile')->whereNumber('id')->middleware('throttle:60,1');
