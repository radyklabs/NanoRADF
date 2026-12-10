<?php declare (strict_types=1);

/**
 * Drip — the template engine behind every rendered page.
 * --
 * Drip reads an `.html` file, translates it into plain PHP, and caches the
 * result so the next request skips the work. The cache is rebuilt whenever the
 * source file changes, so a template can be edited and immediately reloaded.
 *
 * What templates can say to it:
 *
 * - `{{$var}}` prints a value, escaped for HTML. Spaces are optional.
 * - `{{!$var!}}` prints raw, for HTML you already trust.
 * - `{{-- … --}}` is dropped entirely.
 * - `@extends`, `@section`, `@yield` build the page out of a layout.
 *   `@extends` may name a theme layout file (e.g. `index`) as well as an
 *   app/module/system view. `@section`/`@yield` only have effect inside a
 *   layout — a section opened in a view that renders without any layout is
 *   not printed anywhere (by design).
 * - `@include` pulls in another view, sharing the variables in scope.
 *   The second argument may be a literal array, a variable, or any
 *   expression; a `)` inside a quoted string does not end the argument.
 * - `@if / @elseif / @else / @endif` and `@foreach / @endfor` for control
 *   flow. `@for / @endfor` for C-style loops.
 * - `@style … @endstyle` and `@script … @endscript` wrap their content in a
 *   `<style>`/`<script>` tag. Write the inner content only — any
 *   `<style>`/`<script>` markup you add inside is stripped, so content
 *   cannot break out of the wrapper.
 * - `@php … @endphp` runs real PHP; directives are not compiled inside it.
 * - `@class` echoes a `class="…"` attribute from a list, a `name => enabled`
 *   map, or a plain `"a b c"` string.
 * - `@enqueueStyles`/`@enqueueScripts` echo the current face asset tags.
 *   Identical to the auto-injected `{{!$head!}}`/`{{!$foot!}}` variables;
 *   use them when rendering a view manually (without `ViewsService::render`
 *   injecting those variables) or when you need the tags at a different
 *   position than `<head>`/`<body>`.
 *
 * A directive or echo written inside an HTML comment is unwrapped and compiled,
 * so a template still previews as plain static HTML. Unknown `@word` sequences
 * pass through untouched — CSS `@media` and `user@host` stay literal.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace System\Services;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class DripService
{
    /**
     * Render a template file, wrapped in a layout when one applies.
     *
     * @since  0.0.1
     * @param  string      $path       Absolute path to the `.html` template.
     * @param  array       $data       Variables made available inside the template.
     * @param  string|null $layoutPath Layout file; wins over `@extends`.
     * @param  string|null $context    Module the view belongs to, when rendering from one.
     * @return string Rendered HTML.
     */
    public static function renderFile (string $path, array $data = [], ?string $layoutPath = null, ?string $context = null): string
    {
        $sections = [];
        $template = self::load ($path);
        $body     = ($template['render']) ($data, $sections, $context);

        $layout = $layoutPath;

        if ($layout === null && $template['extends'] !== null)
        {
            try
            {
                $layout = ViewsService::path ($template['extends'], $context);
            }
            catch (\RuntimeException)
            {
                // The name is not an app/module/system view — treat it as a
                // theme layout file name (e.g. `@extends('index')`).
                // Fallback to a theme layout. The surface is always 'public' for
            // normal view rendering because theme layouts live under the public
            // theme folder. If a private surface is needed, callers must pass an
            // explicit layout path via `$layoutPath`.
            $layout = ViewsService::themeLayoutPath ($template['extends'], 'public');
            }
        }

        if ($layout === null)
        {
            return $body;
        }

        // An explicit `@section('content')` wins; otherwise the child body is
        // the layout's content.
        if (!array_key_exists ('content', $sections))
        {
            $sections['content'] = $body;
        }

        // Merge sections into data so layout can access $body = $sections['content']
        // Layout templates expect $body variable, so map content -> body
        $data = array_merge ($data, ['body' => $sections['content']]);

        return self::render ($layout, $data, $sections, $context);
    }

    /**
     * Render another view from inside a template, sharing its scope and sections.
     *
     * @since  0.0.1
     * @param  string      $name    View name, without extension.
     * @param  array       $extra   Variables layered over the caller's.
     * @param  array       $scope   The caller's own variables.
     * @param  string|null $context Module the view belongs to, when rendering from one.
     * @param  array       $sections Section store, shared with the caller.
     * @return string Rendered HTML.
     */
    public static function renderInclude (string $name, array $extra, array $scope, ?string $context, array &$sections): string
    {
        foreach (['__data', '__sections', '__sections_stack', '__context', '__level'] as $key)
        {
            unset ($scope[$key]);
        }

        return self::render (ViewsService::path ($name, $context), array_merge ($scope, $extra), $sections, $context);
    }

    /**
     * Run one compiled template, letting it fill the section store.
     *
     * @since  0.0.1
     * @param  string      $path     Absolute template path.
     * @param  array       $data     Variables for the template scope.
     * @param  array       $sections Section store (written by `@section`).
     * @param  string|null $context  Module the view belongs to, for `@include`.
     * @return string Rendered HTML.
     */
    private static function render (string $path, array $data, array &$sections, ?string $context): string
    {
        $template = self::load ($path);

        return ($template['render']) ($data, $sections, $context);
    }

    /**
     * Load a compiled template, recompiling when the source has changed.
     *
     * @since  0.0.1
     * @param  string $path Absolute template path.
     * @return array{render:callable, extends:?string}
     */
    private static function load (string $path): array
    {
        // Memoised per request: a template's compiled form is stable for the
        // lifetime of this request, so the stat + require below happen only
        // the first time a path is loaded.
        static $memo = [];

        if (isset ($memo[$path]))
        {
            return $memo[$path];
        }

        // Check if caching is disabled (local/dev + debug mode)
        if (self::isCacheDisabled ())
        {
            $source = @file_get_contents ($path);

            if ($source === false)
            {
                            throw new \RuntimeException ('drip_read', 500);
            }

            $compiled = self::compile ($source, $path);

            // Write to a temporary file and require it (avoids eval strict_types issue)
            $temp = tempnam (sys_get_temp_dir (), 'drip_');
            file_put_contents ($temp, $compiled);
            $template = require $temp;
            @unlink ($temp);

            return $memo[$path] = $template;
        }

        $cache = self::cachePath ($path);

        if (!is_file ($cache) || filemtime ($cache) < (int) filemtime ($path))
        {
            $source = @file_get_contents ($path);

            if ($source === false)
            {
                            throw new \RuntimeException ('drip_read', 500);
            }

            self::write ($cache, self::compile ($source, $path));
        }

        /** @var array{render:callable, extends:?string} $template */
        $template = require $cache;

        return $memo[$path] = $template;
    }

    /**
     * Check if Drip template caching is disabled.
     * Disabled when app.env is local/dev AND app.debug is true.
     *
     * @since  0.0.1
     * @return bool
     */
    private static function isCacheDisabled (): bool
    {
        $env = getenv ('app.env');
        $debug = getenv ('app.debug');

        return in_array ($env, ['local', 'dev'], true) && $debug === 'true';
    }

    /**
     * Turn template source into a PHP file that can be required.
     *
     * @since  0.0.1
     * @param  string $source Raw template content.
     * @param  string $path   Source path, used in error messages.
     * @return string PHP file contents, returning `render` and `extends`.
     */
    private static function compile (string $source, string $path): string
    {
        $blocks = [];

        // 1. Drip comments are removed before anything else.
        $source = (string) preg_replace ('/\{\{--.*?--\}\}/s', '', $source);

        // 2. Unwrap directive/echo written inside an HTML comment.
        $source = (string) preg_replace (
            '/<!--\s*(@[a-zA-Z_]+\s*\((?:[^()]|\([^()]*\))*\)|\{\{.*?\}\})\s*-->/s',
            '$1',
            $source
        );

        // 3. Raw PHP blocks stay opaque to the directive scanner.
        $source = (string) preg_replace_callback (
            '/@php\b(.*?)@endphp/s',
            static function (array $m) use (&$blocks): string
            {
                $token = "\x1A".count ($blocks)."\x1A";
                $blocks[$token] = "<?php{$m[1]}?>";

                return $token;
            },
            $source
        );

        // 4. Echoes: raw first, then escaped.
        $source = (string) preg_replace_callback (
            '/\{\{!\s*(.+?)\s*!\}\}/s',
            static fn (array $m): string => '<?php echo '.$m[1].'; ?>',
            $source
        );

        $source = (string) preg_replace_callback (
            '/\{\{\s*(.+?)\s*\}\}/s',
            static function (array $m) use ($path): string
            {
                self::guard ($m[1], $path);

                return '<?php echo e ('.$m[1].'); ?>';
            },
            $source
        );

        // 5. Layout inheritance is metadata, not output.
        $extends = null;

        $source = (string) preg_replace_callback (
            '/@extends\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/',
            static function (array $m) use (&$extends): string
            {
                if ($extends !== null)
                {
                        throw new \RuntimeException ('drip_extends', 500);
                }

                $extends = $m[1];

                return '';
            },
            $source
        );

        // 6. Remaining directives.
        $source = self::directives ($source);

        // 7. Restore opaque blocks.        if ($blocks !== [])
        {
            $source = strtr ($source, $blocks);
        }

        $meta = var_export ($extends, true);
        $note = var_export ($path, true);

        return "<?php declare (strict_types=1);\n"
            ."// Compiled by Drip from {$note} — do not edit.\n"
            ."return [\n"
            ."    'extends' => {$meta},\n"
            ."    'render'  => static function (array \$__data, array &\$__sections, ?string \$__context): string\n"
            ."    {\n"
            ."        \$__level          = ob_get_level ();\n"
            ."        \$__sections_stack = [];\n"
            ."        extract (\$__data, EXTR_SKIP);\n"
            ."        ob_start ();\n"
            ."        try {\n"
            ."?>{$source}<?php\n"
            ."            return (string) ob_get_clean ();\n"
            ."        } finally {\n"
            ."            while (ob_get_level () > \$__level) { ob_end_clean (); }\n"
            ."        }\n"
            ."    },\n"
            ."];\n";
    }

    /**
     * Replace every `@include` with a compiled `renderInclude` call.
     * --
     * The view name is a quoted string. An optional second argument (a
     * literal array, a variable, or any expression) is read as a balanced
     * expression, so a `)` inside a quoted string value does not terminate
     * it early.
     *
     * @since  0.0.1
     * @param  string $source Template content, echoes already compiled.
     * @return string Source with `@include` directives replaced.
     */
    private static function compileIncludes (string $source): string
    {
        $result = '';
        $cursor = 0;
        $len    = strlen ($source);

        while (preg_match ('/@include\s*\(/s', $source, $m, PREG_OFFSET_CAPTURE, $cursor))
        {
            $at      = $m[0][1];
            $openEnd = $at + strlen ($m[0][0]);
            $result .= substr ($source, $cursor, $at - $cursor);

            // Read the quoted view name.
            $quote = $source[$openEnd] ?? null;

            if ($quote !== '"' && $quote !== '\'')
            {
                // Not a valid include — leave untouched, resume after the `(`.
                $result .= $m[0][0];
                $cursor = $openEnd;

                continue;
            }

            $nameEnd = strpos ($source, $quote, $openEnd + 1);

            if ($nameEnd === false)
            {
                $result .= substr ($source, $at);
                break;
            }

            $name = substr ($source, $openEnd + 1, $nameEnd - $openEnd - 1);
            $pos  = $nameEnd + 1;

            while ($pos < $len && ctype_space ($source[$pos]))
            {
                $pos++;
            }

            $extra = '[]';

            if (($source[$pos] ?? '') === ',')
            {
                [$extra, $pos] = self::readExpression ($source, $pos + 1);
            }

            $result .= '<?php echo '.self::class.'::renderInclude ('
                .var_export ($name, true).', '.$extra
                .', get_defined_vars (), $__context, $__sections); ?>';

            $cursor = $pos;
        }

        return $result.substr ($source, $cursor);
    }

    /**
     * Read a balanced expression up to the matching top-level `)`.
     * --
     * Tracks parenthesis depth and quoted-string state so that `(` or `)`
     * inside a string literal never changes the depth. Returns the
     * expression text and the position just past the closing `)`.
     *
     * @since  0.0.1
     * @param  string $source Full template source.
     * @param  int    $pos    Position just after the `,`.
     * @return array{0:string,1:int} Expression (trimmed) and end position.
     */
    private static function readExpression (string $source, int $pos): array
    {
        $len   = strlen ($source);
        $depth = 0;
        $str   = null;
        $start = $pos;

        while ($pos < $len)
        {
            $ch = $source[$pos];

            if ($str !== null)
            {
                if ($ch === '\\')
                {
                    $pos += 2;
                    continue;
                }

                if ($ch === $str)
                {
                    $str = null;
                }
            }
            elseif ($ch === '"' || $ch === '\'')
            {
                $str = $ch;
            }
            elseif ($ch === '(' || $ch === '[')
            {
                $depth++;
            }
            elseif ($ch === ')')
            {
                if ($depth === 0)
                {
                    $expr = trim (substr ($source, $start, $pos - $start));
                    $pos++;

                    return [$expr, $pos];
                }

                $depth--;
            }
            elseif ($ch === ']')
            {
                $depth--;
            }

            $pos++;
        }

        return [trim (substr ($source, $start, $len - $start)), $len];
    }

    /**
     * Replace the directives a template can use with their PHP equivalents.
     *
     * @since  0.0.1
     * @param  string $source Template content, echoes already compiled.
     * @return string Mixed PHP and HTML.
     */
    private static function directives (string $source): string
    {
        $arg = '\(((?:[^()]|\([^()]*\))*)\)';

        // `@include` is compiled by a small scanner instead of a single regex:
        // the second argument may be a literal array, a variable, or any
        // expression, and a `)` inside a quoted string must not end the
        // argument early. The name is a quoted string; everything after the
        // first comma (if any) is read as a balanced expression.
        $source = self::compileIncludes ($source);

        // Inline assets: `@style`/`@script` always emit their wrapping tag.
        // Any `<style>`/`<script>` markup the developer wrote inside the
        // block is stripped so content cannot break out of the wrapper.
        $source = (string) preg_replace_callback (
            '/@style\b(.*?)@endstyle\b/s',
            static fn (array $m): string => '<style>'.self::stripTag ($m[1], 'style').'</style>',
            $source
        );

        $source = (string) preg_replace_callback (
            '/@script\b(.*?)@endscript\b/s',
            static fn (array $m): string => '<script>'.self::stripTag ($m[1], 'script').'</script>',
            $source
        );

        $source = (string) preg_replace_callback (
            '/@section\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/',
            static fn (array $m): string => '<?php $__sections_stack[] = '.var_export ($m[1], true).'; ob_start (); ?>',
            $source
        );

        $source = (string) preg_replace (
            '/@yield\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/',
            '<?php echo $__sections[\'$1\'] ?? \'\'; ?>',
            $source
        );

        $source = (string) preg_replace (
            '/@yield\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*\)/',
            '<?php echo $__sections[\'$1\'] ?? \'$2\'; ?>',
            $source
        );

        $map = [
            // Control flow (longest name first so `@elseif` beats `@else`).
            '/@elseif\s*'.$arg.'/'  => '<?php elseif ($1): ?>',
            '/@endif\b/'            => '<?php endif; ?>',
            '/@if\s*'.$arg.'/'      => '<?php if (($1) ?? false): ?>',
            '/@else\b/'             => '<?php else: ?>',
            '/@endforeach\b/'       => '<?php endforeach; ?>',
            // `@foreach` may or may not have an `as` clause. The iterable may
            // itself contain a call with parens (e.g. `range(1,7)`), so the
            // argument is read with the same one-level-nested-paren pattern as
            // the other directives. Wrap only the iterable in a default.
            '/@foreach\s*\(\s*((?:[^()]|\([^()]*\))*?)\s+as\s+((?:[^()]|\([^()]*\))*?)\s*\)/' => '<?php foreach (($1) ?? [] as $2): ?>',
            '/@foreach\s*\(\s*((?:[^()]|\([^()]*\))*?)\s*\)/' => '<?php foreach (($1) ?? []): ?>',
            '/@endfor\b/'           => '<?php endfor; ?>',
            '/@for\s*'.$arg.'/'     => '<?php for ($1): ?>',

            // Section close pairs with the opener emitted above.
            '/@endsection\b/' => '<?php $__sections[array_pop ($__sections_stack)] = ob_get_clean (); ?>',

            // Helpers.
            '/@class\s*'.$arg.'/' => '<?php echo classlist ($1); ?>',

            // Assets. Same namespace, no import needed.
            '/@enqueueStyles\b/'  => '<?php echo \\System\\Services\\AssetsService::renderFaceStyles (); ?>',
            '/@enqueueScripts\b/' => '<?php echo \\System\\Services\\AssetsService::renderFaceScripts (); ?>',
        ];

        foreach ($map as $pattern => $replace)
        {
            $source = (string) preg_replace ($pattern, $replace, $source);
        }

        return $source;
    }

    /**
     * Reject manual escaping inside `{{ }}` — the engine already escapes.
     * --
     * Only a bare call to `e()`, `htmlspecialchars()`, or `htmlentities()`
     * at the top level of the expression is rejected. The same text inside a
     * quoted string (e.g. `{{ "has e( in text" }}`) is not a call, so quoted
     * strings are stripped before the check.
     *
     * @since  0.0.1
     * @param  string $expression Expression text between the braces.
     * @param  string $path       Template path, used in the error message.
     * @return void
     */
    private static function guard (string $expression, string $path): void
    {
        // Strip quoted strings so `e(` inside a literal cannot trip the check.
        $stripped = preg_replace ('/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"/s', ' ', $expression);

        // Reject only a *global* manual-escape call. A method call
        // (`$o->e()`) or namespaced form (`System\…::e()`) is legitimate and
        // must not be rejected — so we skip matches that are directly
        // preceded by `->`, `::`, or any word character.
        if (preg_match_all ('/\b(e|htmlspecialchars|htmlentities)\s*\(/', $stripped, $m, PREG_OFFSET_CAPTURE))
        {
            foreach ($m[0] as $hit)
            {
                $before = substr ($stripped, 0, $hit[1]);
                $precededByMethodOrConst = preg_match ('/(?:->|::|[\\w\\\\])$/', $before);

                if (!$precededByMethodOrConst)
                {
                        throw new \RuntimeException ('drip_escape', 500);
                }
            }
        }
    }

    /**
     * Neutralise a block's content so it cannot break out of its wrapper.
     * --
     * The content may not contain the wrapper's own opening/closing tag, nor
     * the other asset tag: those are removed, and any remaining `</tag>` is
     * escaped. Leftover text (e.g. `alert(1)`) is harmless inside a
     * `<style>` block because CSS ignores it.
     *
     * @since  0.0.2
     * @param  string $content Raw block content.
     * @param  string $tag     `style` or `script` — the wrapper being emitted.
     * @return string Sanitised content.
     */
    private static function stripTag (string $content, string $tag): string
    {
        $other = $tag === 'style' ? 'script' : 'style';

        // Drop both tags' markup, then escape any surviving closing tag.
        $content = (string) preg_replace ('/\<\/?('.$tag.'|'.$other.')\b[^>]*\>/i', '', $content);
        $content = str_ireplace ('</'.$tag.'>', '<\/'.$tag.'>', $content);

        return $content;
    }

    /**
     * Cache file path for a template.
     *
     * @since  0.0.1
     * @param  string $path Absolute template path.
     * @return string Absolute cache path.
     */
    private static function cachePath (string $path): string
    {
        $dir = (defined ('basepath') ? basepath : '').'storage'.sep.'cache'.sep.'views'.sep;

        if (!is_dir ($dir) && !@mkdir ($dir, 0775, true) && !is_dir ($dir))
        {
            $dir = sys_get_temp_dir ().sep.'nanoradf-views'.sep;
            @mkdir ($dir, 0775, true);
        }

        return $dir.md5 ($path).'.php';
    }

    /**
     * Write a compiled template atomically.
     *
     * @since  0.0.1
     * @param  string $path    Cache path.
     * @param  string $content PHP file contents.
     * @return void
     */
    private static function write (string $path, string $content): void
    {
        $temp = $path.'.'.bin2hex (random_bytes (4)).'.tmp';

        if (@file_put_contents ($temp, $content) === false || !@rename ($temp, $path))
        {
            @unlink ($temp);
                    throw new \RuntimeException ('drip_write', 500);
        }
    }
}
