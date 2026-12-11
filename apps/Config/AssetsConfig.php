<?php declare (strict_types=1);

/**
 * Which styles and scripts the application loads, and where they come from.
 * --
 * This is the application's own say over its assets. The framework ships a
 * base set in `src/Config/AssetsConfig.php`; whatever is written here is laid
 * on top of it, so an entry listed here replaces the base entry of the same
 * name instead of being appended to it. Leave a key out to keep the base
 * behaviour.
 *
 * - `enqueue_*` / `bone_enqueue_*`: the paths queued for the public frontend
 *   (face) and the backend (bone). Values are full masked paths with extension.
 * - `register_styles` / `register_scripts`: additional entries layered over the
 *   framework defaults, overriding entries with the same `id` when provided.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

return [
    // Face (public frontend) asset queues
    'enqueue_styles'  => ['style', 'design-system'],
    'enqueue_scripts' => [],

    // Component scripts (Wave E) are registered so an app can enqueue only
    // the ones it uses (progressive enhancement); they are not auto-enqueued.
    'register_scripts' => [
        ['id' => 'app', 'path' => '/js/app.js'],
        ['id' => 'ui-dropdown',    'path' => '/system/js/dropdown.js'],
        ['id' => 'ui-modal',       'path' => '/system/js/modal.js'],
        ['id' => 'ui-tabs',        'path' => '/system/js/tabs.js'],
        ['id' => 'ui-accordion',  'path' => '/system/js/accordion.js'],
        ['id' => 'ui-collapsible','path' => '/system/js/collapsible.js'],
        ['id' => 'ui-tooltip',     'path' => '/system/js/tooltip.js'],
        ['id' => 'ui-drawer',     'path' => '/system/js/drawer.js'],
        ['id' => 'ui-carousel',   'path' => '/system/js/carousel.js'],
        ['id' => 'ui-toggle',      'path' => '/system/js/toggle.js'],
        ['id' => 'owner',         'path' => '/assets/js/owner.js'],
    ],

    // Owner dashboard chrome styles — registered so the bone surface can
    // enqueue it. Resolves to apps/Themes/{bone_theme}/css/owner.css.
    'register_styles' => [
        ['id' => 'owner', 'path' => '/assets/css/owner.css'],
    ],

    // Bone (backend) asset queues — owner dashboard loads design-system
    // tokens + owner chrome + owner enhancement script.
    'bone_enqueue_styles'  => ['design-system', 'owner'],
    'bone_enqueue_scripts' => ['owner'],

    // Assets mask URL patterns.
    'mask_urls' => [],
];
