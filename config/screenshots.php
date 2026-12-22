<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Hero phone screenshots
    |--------------------------------------------------------------------------
    |
    | The hero shows the child's side of the product: home -> one equation at a
    | time on the number pad -> times-table map -> mascot shop. Files live at
    | public/img/usage/<locale>/img-<image>-mobile.png
    | and are described in public/img/usage/mapping.txt. The caption under the
    | phone (also the alt text) lives in lang/<locale>/home.php under
    | home.hero.screenshots.<key>.
    |
    | Every shot is a 780:1688 capture with the app's own header and toolbar hidden, so the
    | phone screen opens on content instead of navigation. The child home keeps its tab bar.
    |
    */

    'slides' => [
        ['key' => 'child_home', 'image' => 19],
        ['key' => 'practice_keypad', 'image' => 23],
        ['key' => 'times_table_map', 'image' => 20],
        ['key' => 'mascot_shop', 'image' => 22],
    ],

    /*
    |--------------------------------------------------------------------------
    | How-it-works step visuals
    |--------------------------------------------------------------------------
    |
    | One visual per step, in step order, showing the adult's side: the two
    | generators, then the printed result. A "panel" is a single generator
    | card cropped from its top; "paper" is the real PDF, front page first and
    | the optional answer key behind it. Files live at
    | public/img/usage/<locale>/img-<image>-<type>.png and alt text under
    | home.steps.items.<index>.image_alt.
    |
    */

    'steps' => [
        ['type' => 'panel', 'images' => [12]],
        ['type' => 'panel', 'images' => [13]],
        ['type' => 'paper', 'images' => [14, 15]],
    ],

    /*
    |--------------------------------------------------------------------------
    | Premium feature visuals
    |--------------------------------------------------------------------------
    |
    | One phone screenshot per Premium feature card on the home page, framed
    | by the "mobile" kind of the step visual. Each is a 780x1688 capture at
    | public/img/usage/<locale>/img-<image>-mobile.png; title, description
    | and alt text live under home.premium_features.items.<key>.
    |
    */

    'premium_features' => [
        ['key' => 'timed_exercises', 'type' => 'mobile', 'images' => [16]],
        ['key' => 'child_profiles', 'type' => 'mobile', 'images' => [17]],
        ['key' => 'rewards', 'type' => 'mobile', 'images' => [18]],
    ],

    /*
    |--------------------------------------------------------------------------
    | Child-side visuals
    |--------------------------------------------------------------------------
    |
    | What a child with a profile sees in the app, one phone screenshot per
    | card, in the same format as the Premium feature visuals. Title,
    | description and alt text live under home.child_features.items.<key>.
    |
    */

    'child_features' => [
        ['key' => 'daily_practice', 'type' => 'mobile', 'images' => [19]],
        ['key' => 'times_table_map', 'type' => 'mobile', 'images' => [20]],
        ['key' => 'games', 'type' => 'mobile', 'images' => [21]],
        ['key' => 'mascot', 'type' => 'mobile', 'images' => [22]],
    ],

];
