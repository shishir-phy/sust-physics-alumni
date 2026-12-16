<?php
declare(strict_types=1);

namespace App\Core;

/**
 * A small, safe Markdown renderer for event and news descriptions.
 *
 * Safe by construction: every piece of text is HTML-escaped before any formatting is added,
 * raw HTML is never passed through, and links are only allowed for http(s) and mailto.
 *
 * Supported:
 *   # to ###### headings            **bold**  __bold__  *italic*  _italic_  ~~strike~~  `code`
 *   - / * / + bullet lists          1. numbered lists (one level; indent to continue an item)
 *   > quotes                        --- horizontal rule
 *   [text](https://link)            bare https://links and emails become clickable
 *   | tables | with | pipes |       with |:---|:--:|---:| alignment rows
 *   blank line = new paragraph      single line break is kept
 */
final class Markdown
{
    public static function toHtml(?string $md): string
    {
        $md = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], (string) $md);
        $lines = explode("\n", $md);
        $html = [];
        $n = count($lines);
        $i = 0;

        while ($i < $n) {
            $line = $lines[$i];
            $trim = trim($line);

            if ($trim === '') {
                $i++;
                continue;
            }

            // Horizontal rule
            if (preg_match('/^(\*\s*){3,}$|^(-\s*){3,}$|^(_\s*){3,}$/', $trim)) {
                $html[] = '<hr>';
                $i++;
                continue;
            }

            // Heading
            if (preg_match('/^(#{1,6})\s+(.+?)\s*#*$/', $trim, $m)) {
                $level = strlen($m[1]);
                $html[] = "<h$level>" . self::inline($m[2]) . "</h$level>";
                $i++;
                continue;
            }

            // Table: a row with pipes followed by an alignment row
            if (str_contains($trim, '|') && $i + 1 < $n && self::isAlignRow($lines[$i + 1])) {
                $head = self::cells($trim);
                $aligns = array_map(fn ($c) => self::alignOf($c), self::cells(trim($lines[$i + 1])));
                $i += 2;
                $rows = [];
                while ($i < $n && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
                    $rows[] = self::cells(trim($lines[$i]));
                    $i++;
                }
                $html[] = self::table($head, $aligns, $rows);
                continue;
            }

            // Blockquote
            if (str_starts_with($trim, '>')) {
                $quote = [];
                while ($i < $n && str_starts_with(trim($lines[$i]), '>')) {
                    $quote[] = preg_replace('/^>\s?/', '', trim($lines[$i]));
                    $i++;
                }
                $html[] = '<blockquote>' . self::toHtml(implode("\n", $quote)) . '</blockquote>';
                continue;
            }

            // Lists
            if (preg_match('/^\s*([-*+]|\d{1,3}[.)])\s+/', $line, $m)) {
                $ordered = ctype_digit($m[1][0]);
                $pattern = $ordered ? '/^\s*\d{1,3}[.)]\s+(.*)$/' : '/^\s*[-*+]\s+(.*)$/';
                $items = [];
                while ($i < $n) {
                    if (preg_match($pattern, $lines[$i], $im)) {
                        $items[] = $im[1];
                    } elseif ($items && trim($lines[$i]) !== '' && preg_match('/^\s{2,}\S/', $lines[$i])) {
                        $items[count($items) - 1] .= "\n" . trim($lines[$i]); // continuation line
                    } else {
                        break;
                    }
                    $i++;
                }
                $tag = $ordered ? 'ol' : 'ul';
                $start = $ordered && (int) $m[1] > 1 ? ' start="' . (int) $m[1] . '"' : '';
                $html[] = "<$tag$start>" . implode('', array_map(fn ($it) => '<li>' . self::inline($it) . '</li>', $items)) . "</$tag>";
                continue;
            }

            // Paragraph: consecutive lines that don't start another block
            $para = [];
            while ($i < $n && trim($lines[$i]) !== '' && !self::startsBlock($lines, $i)) {
                $para[] = trim($lines[$i]);
                $i++;
            }
            if (!$para) { // safety: a line that looked like a block but wasn't handled
                $para[] = $trim;
                $i++;
            }
            $html[] = '<p>' . self::inline(implode("\n", $para)) . '</p>';
        }

        return implode("\n", $html);
    }

    private static function startsBlock(array $lines, int $i): bool
    {
        $t = trim($lines[$i]);
        return (bool) preg_match('/^(#{1,6}\s|>|([-*+]|\d{1,3}[.)])\s)/', $t)
            || preg_match('/^(\*\s*){3,}$|^(-\s*){3,}$/', $t)
            || (str_contains($t, '|') && isset($lines[$i + 1]) && self::isAlignRow($lines[$i + 1]));
    }

    private static function isAlignRow(string $line): bool
    {
        $t = trim($line);
        return str_contains($t, '-') && (bool) preg_match('/^\|?\s*:?-{1,}:?\s*(\|\s*:?-{1,}:?\s*)*\|?$/', $t);
    }

    private static function cells(string $row): array
    {
        $row = preg_replace('/^\||\|$/', '', $row);
        // Allow \| for a literal pipe inside a cell.
        $parts = preg_split('/(?<!\\\\)\|/', $row);
        return array_map(fn ($c) => str_replace('\|', '|', trim($c)), $parts);
    }

    private static function alignOf(string $c): string
    {
        $l = str_starts_with($c, ':');
        $r = str_ends_with($c, ':');
        return $l && $r ? 'center' : ($r ? 'right' : ($l ? 'left' : ''));
    }

    private static function table(array $head, array $aligns, array $rows): string
    {
        $cols = count($head);
        $attr = fn (int $k) => !empty($aligns[$k]) ? ' style="text-align:' . $aligns[$k] . '"' : '';
        $out = '<div class="md-table"><table><thead><tr>';
        foreach ($head as $k => $c) {
            $out .= '<th' . $attr($k) . '>' . self::inline($c) . '</th>';
        }
        $out .= '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $out .= '<tr>';
            for ($k = 0; $k < $cols; $k++) {
                $out .= '<td' . $attr($k) . '>' . self::inline($r[$k] ?? '') . '</td>';
            }
            $out .= '</tr>';
        }
        return $out . '</tbody></table></div>';
    }

    /** Inline formatting on escaped text. */
    public static function inline(string $text): string
    {
        $codes = [];
        // Pull out `code` first so nothing inside it is formatted.
        $text = preg_replace_callback('/`([^`\n]+)`/', function ($m) use (&$codes) {
            $codes[] = '<code>' . e($m[1]) . '</code>';
            return "\x01" . (count($codes) - 1) . "\x01";
        }, $text);

        $links = [];
        // [text](url): only http(s), mailto, or site-relative paths.
        $text = preg_replace_callback('/\[([^\]\n]+)\]\(\s*([^)\s]+)\s*\)/', function ($m) use (&$links) {
            $url = $m[2];
            if (!preg_match('#^(https?://|mailto:|/(?!/))#i', $url)) {
                return $m[0];
            }
            $ext = preg_match('#^https?://#i', $url) ? ' rel="noopener nofollow" target="_blank"' : '';
            $links[] = '<a href="' . e($url) . '"' . $ext . '>' . self::emphasis(e($m[1])) . '</a>';
            return "\x02" . (count($links) - 1) . "\x02";
        }, $text);

        $html = e($text);
        // Bare links and emails.
        $html = preg_replace_callback('~(?<![\w/"=])(https?://[^\s<\x01\x02]+[^\s<.,;:!?)\]\x01\x02])~i', function ($m) use (&$links) {
            $links[] = '<a href="' . $m[1] . '" rel="noopener nofollow" target="_blank">' . $m[1] . '</a>';
            return "\x02" . (count($links) - 1) . "\x02";
        }, $html);
        $html = preg_replace('/(?<![\w.+-])([\w.+-]+@[\w-]+(\.[\w-]+)+)/', '<a href="mailto:$1">$1</a>', $html);

        $html = self::emphasis($html);
        $html = nl2br($html, false);

        $html = preg_replace_callback("/\x02(\d+)\x02/", fn ($m) => $links[(int) $m[1]], $html);
        return preg_replace_callback("/\x01(\d+)\x01/", fn ($m) => $codes[(int) $m[1]], $html);
    }

    private static function emphasis(string $html): string
    {
        $html = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<strong>$1</strong>', $html);
        $html = preg_replace('/(?<!\w)__(?=\S)(.+?)(?<=\S)__(?!\w)/s', '<strong>$1</strong>', $html);
        $html = preg_replace('/\*(?=\S)(.+?)(?<=\S)\*/s', '<em>$1</em>', $html);
        $html = preg_replace('/(?<!\w)_(?=\S)(.+?)(?<=\S)_(?!\w)/s', '<em>$1</em>', $html);
        return preg_replace('/~~(?=\S)(.+?)(?<=\S)~~/s', '<del>$1</del>', $html);
    }
}
