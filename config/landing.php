<?php

return [

    'show_directory' => false,

    /*
    |--------------------------------------------------------------------------
    | Hero logo carousel
    |--------------------------------------------------------------------------
    |
    | Official council and committee logos shown in the landing-page hero.
    | Each slide needs a stable id, a display name, a logo image path under
    | /assets/logos, a display order, and a visibility flag. Entries with
    | visible=false are never rendered. Committee slides use the file-derived
    | short names; the CMS directory records stay provisional until the
    | council confirms the directory-01..07 mapping — no mapping is invented
    | here. A future CMS can replace this file as the data source without
    | touching the carousel markup, styles, or script.
    |
    */

    'logo_carousel' => [
        ['id' => 'student-council', 'name' => 'CHS Student Council', 'image' => '/assets/logos/chs-sc-logo-128.png', 'order' => 1, 'visible' => true],
        ['id' => 'cfim', 'name' => 'CFIM', 'image' => '/assets/logos/cfim.webp', 'order' => 2, 'visible' => true],
        ['id' => 'chear', 'name' => 'CHEAR', 'image' => '/assets/logos/chear.webp', 'order' => 3, 'visible' => true],
        ['id' => 'cads', 'name' => 'CADS', 'image' => '/assets/logos/cads.webp', 'order' => 4, 'visible' => true],
        ['id' => 'cams', 'name' => 'CAMS', 'image' => '/assets/logos/cams.jpeg', 'order' => 5, 'visible' => true],
        ['id' => 'caress', 'name' => 'CARESS', 'image' => '/assets/logos/caress.jpeg', 'order' => 6, 'visible' => true],
        ['id' => 'cast', 'name' => 'CAST', 'image' => '/assets/logos/cast.jpeg', 'order' => 7, 'visible' => true],
        ['id' => 'ccape', 'name' => 'CCAPE', 'image' => '/assets/logos/ccape.jpeg', 'order' => 8, 'visible' => true],
        ['id' => 'cdrrm', 'name' => 'CDRRM', 'image' => '/assets/logos/cdrrm.jpeg', 'order' => 9, 'visible' => true],
        ['id' => 'core', 'name' => 'CORE', 'image' => '/assets/logos/core.jpeg', 'order' => 10, 'visible' => true],
        ['id' => 'csdg', 'name' => 'CSDG', 'image' => '/assets/logos/csdg.jpeg', 'order' => 11, 'visible' => true],
    ],

];
