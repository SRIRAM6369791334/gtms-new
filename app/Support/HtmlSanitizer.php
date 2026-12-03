<?php

namespace App\Support;

/**
 * Cleans rich-text HTML from the editor (e.g. Lease Step 1 "Site Details")
 * before it is saved or printed with {!! !!}.
 *
 * Keeps basic formatting only: paragraphs, line breaks, bold / italic /
 * underline, lists, tables and headings. Every attribute is removed except
 * colspan / rowspan and a plain text-align style. Script-like elements are
 * dropped with their content; any other unknown tag is unwrapped (its text stays).
 */
class HtmlSanitizer
{
    private const ALLOWED = [
        'p', 'br', 'div', 'span', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'sub', 'sup',
        'ul', 'ol', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];

    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template',
        'svg', 'math', 'form', 'input', 'button', 'select', 'textarea', 'link', 'meta', 'head', 'title',
    ];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="hs-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = null;
        foreach ($doc->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === 'hs-root') { $root = $div; break; }
        }
        if (!$root) {
            return e(strip_tags($html));
        }

        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    /** True when the HTML holds no visible text (e.g. "<p><br></p>"). */
    public static function isBlank(?string $html): bool
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace("\u{00A0}", ' ', $text)) === '';
    }

    private static function walk(\DOMNode $node): void
    {
        // Copy the list first: children are removed / unwrapped while looping
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }

            self::walk($child);

            if (!in_array($tag, self::ALLOWED, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $keep = (in_array($name, ['colspan', 'rowspan'], true) && ctype_digit(trim($attr->value)))
                    || ($name === 'style' && preg_match('/^\s*text-align\s*:\s*(left|right|center|justify)\s*;?\s*$/i', $attr->value));
                if (!$keep) {
                    $child->removeAttribute($attr->name);
                }
            }
        }
    }
}
