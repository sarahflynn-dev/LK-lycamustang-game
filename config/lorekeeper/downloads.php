<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Downloads
    |--------------------------------------------------------------------------
    |
    | The files staff can add to the Downloads page (info/downloads).
    |
    */

    // File types that can be uploaded. They're only ever sent as downloads, but don't add ones that a server can run, such as php.
    'extensions' => ['psd', 'clip', 'sai', 'sai2', 'kra', 'procreate', 'xcf', 'mdp', 'tif', 'tiff', 'png', 'jpg', 'jpeg', 'webp', 'pdf', 'zip', 'rar', '7z'],

    // The most files that can be added to a base in one save
    'files_per_save' => 10,
];
