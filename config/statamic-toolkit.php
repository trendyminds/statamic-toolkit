<?php

return [

    // Like Craft's allowAdminChanges. When false, nobody (super users included)
    // can change site structure (collections, blueprints, navs, globals,
    // forms...), only content. See src/AdminChangesLock.php.
    'allow_admin_changes' => env('STATAMIC_ALLOW_ADMIN_CHANGES', false),

];
