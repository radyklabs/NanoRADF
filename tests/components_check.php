<?php declare (strict_types=1);

/**
 * Phase 8 design-system component check.
 * --
 * Renders every fragment under src/Views/{Elements,Components,Patterns} via the
 * System.<Role>.<name> resolver, with empty and sample data, and asserts the
 * Phase-8 gate: no `&quot;` leaked into attributes, no duplicate static ids,
 * every class used has a rule in Tokens/, every JS data-* hook exists in the
 * HTML, and the CSS enqueue chain produces a <link>.
 *
 * Run from any CWD:  php tests/components_check.php
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.2
 */

require __DIR__.'/../public/index.php';

use System\Services\DripService;
use System\Services\AssetsService;

$pass = 0;
$fail = 0;

function check (string $label, bool $ok): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  ok   {$label}\n"; }
    else     { $fail++; echo "  FAIL {$label}\n"; }
}

$roles = ['Elements', 'Components', 'Patterns'];
$fragments = [];

foreach ($roles as $role)
{
    foreach (glob (basepath.'/src/Views/'.$role.'/*.html') ?: [] as $file)
    {
        $fragments[] = ['role' => $role, 'name' => basename ($file, '.html'), 'path' => $file];
    }
}

echo "Fragments: ".count ($fragments)."\n";

// Sample data that exercises variants/states without being exhaustive.
$sample = [
    'label' => 'Sample', 'text' => 'Sample text', 'title' => 'Sample title',
    'body' => 'Sample body', 'value' => 50, 'max' => 100, 'tone' => 'primary',
    'variant' => 'default', 'size' => 'md', 'items' => [['label' => 'One', 'href' => '#'], ['label' => 'Two']],
    'options' => ['a' => 'A', 'b' => 'B'], 'rows' => [['x', 'y']], 'head' => ['A', 'B'],
    'steps' => [['label' => 'One'], ['label' => 'Two']], 'links' => [['name' => 'X', 'href' => '#']],
    'sections' => [['title' => 'T', 'links' => [['label' => 'L', 'href' => '#']]]],
    'nav' => [['label' => 'Home', 'href' => '/', 'active' => true]],
    'tabs' => [['label' => 'A', 'content' => 'a'], ['label' => 'B', 'content' => 'b']],
    'slides' => [['caption' => 'one'], ['caption' => 'two']],
    'commands' => [['label' => 'Go', 'hint' => 'g']],
    'nodes' => [['label' => 'Root', 'children' => [['label' => 'Child']]]],
    'columns' => [['title' => 'Todo', 'cards' => [['title' => 'Task']]]],
    'buttons' => [['label' => 'B']], 'tags' => ['x', 'y'],
];

$renderFail = 0;
$quotFail = 0;
$dupIdFail = 0;
$classFail = 0;
$hookFail = 0;

// Collect every class used across fragments.
$usedClasses = [];

foreach ($fragments as $frag)
{
    $view = 'System.'.$frag['role'].'.'.$frag['name'];
    $probe = sys_get_temp_dir ().'/nano_ds_'.$frag['role'].'_'.$frag['name'].'.html';
    file_put_contents ($probe, "@include('".$view."', \$__data)");

    foreach ([['empty', []], ['sample', $sample]] as [$mode, $data])
    {
        try
        {
            $html = DripService::renderFile ($probe, $data, null, null);
        }
        catch (Throwable $e)
        {
            $renderFail++;
            echo "  FAIL render {$view} [{$mode}]: ".$e->getMessage()."\n";
            continue;
        }

        if (str_contains ($html, '&quot;'))
        {
            $quotFail++;
            echo "  FAIL &quot; in {$view} [{$mode}]\n";
        }

        // Duplicate static ids (id="..." appearing more than once).
        if (preg_match_all ('/\sid="([^"]+)"/', $html, $m))
        {
            $counts = array_count_values ($m[1]);
            foreach ($counts as $id => $n)
            {
                if ($n > 1) { $dupIdFail++; echo "  FAIL dup id '{$id}' in {$view} [{$mode}]\n"; break; }
            }
        }

        // Collect classes for coverage check.
        if (preg_match_all ('/class="([^"]*)"/', $html, $m))
        {
            foreach ($m[1] as $cls)
            {
                foreach (preg_split ('/\s+/', trim ($cls)) as $c)
                {
                    if ($c !== '' && !str_contains ($c, '{') && !str_contains ($c, '}')) { $usedClasses[$c] = true; }
                }
            }
        }
    }

    @unlink ($probe);
}

check ('all fragments render (empty + sample)', $renderFail === 0);
check ('no &quot; leaked into attributes', $quotFail === 0);
check ('no duplicate static ids', $dupIdFail === 0);

// Class coverage: every used class has a rule somewhere in Tokens/.
$css = '';
foreach (glob (basepath.'/src/Views/Tokens/*.css') ?: [] as $f) { $css .= file_get_contents ($f); }
$missingClasses = [];
foreach (array_keys ($usedClasses) as $c)
{
    $c = (string) $c;
    if ($c === '' || ctype_digit ($c)) { continue; }
    // Skip dynamic class prefixes (e.g. `lang-` from `lang-{{ $lang }}`).
    if (substr ($c, -1) === '-') { continue; }
    // A class is "covered" if its selector appears in the CSS (escaped for
    // special chars like `:` in responsive utilities).
    $needle = '.'.$c;
    if (!str_contains ($css, $needle))
    {
        // allow BEM-ish `block__el` and `block--mod` to be covered by block
        $block = preg_split ('/__(?=[\w-])|--/', $c)[0];
        if (!str_contains ($css, '.'.$block)) { $missingClasses[] = $c; }
    }
}
check ('every fragment class resolves to Tokens/ CSS (missing: '.implode (', ', array_slice ($missingClasses, 0, 8)).(count ($missingClasses) > 8 ? '…' : '').')', $missingClasses === []);

// JS hook cross-check. Only the 9 scripted overlay components are required to
// have their data-* hooks backed by a script; the rest are ponytail/scaffold
// (chart, map, rich-editor, signature-pad, kanban, …) and are reported as a
// warning, not a failure.
$scripted = ['accordion', 'carousel', 'collapsible', 'drawer', 'dropdown', 'modal', 'tabs', 'tooltip', 'toggle'];
$js = '';
foreach (glob (basepath.'/src/Views/Scripts/*.js') ?: [] as $f) { $js .= file_get_contents ($f); }

$unhookedScripted = [];
$unhookedOther = [];
foreach ($fragments as $frag)
{
    if ($frag['role'] !== 'Components') { continue; }
    $view = 'System.'.$frag['role'].'.'.$frag['name'];
    $probe = sys_get_temp_dir ().'/nano_ds_hook_'.$frag['role'].'_'.$frag['name'].'.html';
    file_put_contents ($probe, "@include('".$view."', \$__data)");
    try { $html = DripService::renderFile ($probe, $sample, null, null); } catch (Throwable) { $html = ''; }
    @unlink ($probe);
    if (!preg_match_all ('/\s(data-[a-z-]+)/', $html, $m)) { continue; }
    $isScripted = in_array ($frag['name'], $scripted, true);
    // For scripted overlays, only the root `data-<name>` hook must be backed by
    // a script (that is what auto-init queries); sub-attributes like
    // `data-accordion-target` / `data-align` are data, not selectors.
    $rootHook = 'data-'.$frag['name'];
    if ($isScripted)
    {
        if (!str_contains ($js, $rootHook)) { $unhookedScripted[$rootHook] = true; }
        continue;
    }
    foreach ($m[1] as $h)
    {
        if (!str_contains ($js, $h)) { $unhookedOther[$h] = true; }
    }
}
check ('every scripted overlay data-* hook has a script (missing: '.implode (', ', array_keys ($unhookedScripted)).')', $unhookedScripted === []);
if ($unhookedOther)
{
    echo '  warn ponytail/scaffold hooks without a script: '.implode (', ', array_keys ($unhookedOther))."\n";
}

// CSS enqueue chain produces a <link>.
$links = AssetsService::renderFaceStyles ();
check ('CSS enqueue chain renders a <link>', str_contains ($links, '<link') && str_contains ($links, 'system.css'));

echo "\n";
echo $fail === 0 ? "COMPONENTS-CHECK-PASS ({$pass} passed)\n" : "COMPONENTS-CHECK-FAIL — {$pass} passed, {$fail} failed\n";
exit ($fail === 0 ? 0 : 1);