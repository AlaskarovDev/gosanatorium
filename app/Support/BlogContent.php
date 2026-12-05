<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Task 20: prepares a blog post body for the post template —
 * adds anchor ids to H2 headings (table of contents) and finds the place
 * for the CTA block after the first third of the text.
 */
class BlogContent
{
    /** @return array{toc: array<int, array{id: string, text: string}>, first: string, rest: string} */
    public static function prepare(?string $html, ?string $title = null): array
    {
        $html = self::stripBodyH1(InternalLinks::normalize($html), $title);
        $toc = [];
        $used = [];

        // TOC from H2; older posts use H3 as section headings → fall back to H3
        $tag = preg_match_all('/<h2\b/i', $html) >= 2 ? 'h2' : (preg_match_all('/<h3\b/i', $html) >= 2 ? 'h3' : 'h2');

        $html = preg_replace_callback('/<' . $tag . '\b([^>]*)>(.*?)<\/' . $tag . '>/isu', function ($m) use (&$toc, &$used, $tag) {
            $attrs = $m[1];
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($text === '') {
                return $m[0];
            }
            if (preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $idm)) {
                $id = $idm[1];
            } else {
                $base = Str::slug(Str::limit($text, 60, ''), '-') ?: 'section';
                $id = $base;
                $i = 2;
                while (isset($used[$id])) {
                    $id = $base . '-' . $i++;
                }
                $attrs .= ' id="' . e($id) . '"';
            }
            $used[$id] = true;
            $toc[] = ['id' => $id, 'text' => $text];

            return '<' . $tag . $attrs . '>' . $m[2] . '</' . $tag . '>';
        }, $html);

        // Task 21: every table scrolls horizontally inside its own wrapper (not the whole page)
        $html = preg_replace('/<table\b(.*?)<\/table>/is', '<div class="gs-table-wrap"><table$1</table></div>', $html);

        [$first, $rest] = self::splitAtThird($html);

        return ['toc' => $toc, 'first' => $first, 'rest' => $rest];
    }

    /** Plain-text start of the post body (headings skipped), for a meta description fallback. */
    public static function excerpt(string $html, int $limit = 160): string
    {
        $html = preg_replace('/<(h[1-6]|script|style|table|figure)\b.*?<\/\1>/isu', ' ', $html) ?? $html;
        $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return Str::limit($text, $limit - 3);
    }

    /**
     * The page already has the post title as its only <h1>. An <h1> pasted into the post body (often the same
     * title again or an empty «&nbsp;») is removed when empty or equal to the title, otherwise shown as <h2>.
     */
    public static function stripBodyH1(string $html, ?string $title = null): string
    {
        $norm = fn (string $t) => mb_strtolower(trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''));
        $titleNorm = $title !== null ? $norm($title) : null;

        return preg_replace_callback('/<h1\b([^>]*)>(.*?)<\/h1>/isu', function ($m) use ($norm, $titleNorm) {
            $text = $norm($m[2]);
            if ($text === '' || ($titleNorm !== null && $text === $titleNorm)) {
                return '';
            }

            return '<h2' . $m[1] . '>' . $m[2] . '</h2>';
        }, $html) ?? $html;
    }

    /** Split before the first H2 after 1/3 of the text, or after the first paragraph after 1/3. */
    private static function splitAtThird(string $html): array
    {
        $len = strlen($html);
        if ($len < 1500) {
            return [$html, ''];
        }
        $third = (int) ($len / 3);

        $pos = null;
        if (preg_match('/<h[23]\b/i', $html, $m, PREG_OFFSET_CAPTURE, $third)) {
            $pos = $m[0][1];
        }
        if ($pos === null || $pos > $len * 0.7) {
            if (preg_match('/<\/p>/i', $html, $m, PREG_OFFSET_CAPTURE, $third)) {
                $pos = $m[0][1] + 4;
            }
        }
        if ($pos === null || $pos >= $len - 200 || self::insideBlock($html, $pos)) {
            return [$html, ''];
        }

        return [substr($html, 0, $pos), substr($html, $pos)];
    }

    private static function insideBlock(string $html, int $pos): bool
    {
        $before = strtolower(substr($html, 0, $pos));
        foreach (['table', 'ul', 'ol', 'blockquote', 'div', 'figure'] as $tag) {
            if (preg_match_all('/<' . $tag . '\b/', $before) > substr_count($before, '</' . $tag . '>')) {
                return true;
            }
        }

        return false;
    }
}
