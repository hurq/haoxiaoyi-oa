<?php

namespace App\Support;

/**
 * HTML 白名单消毒（DOM 解析，稳定可靠）：用于资料库富文本等用户可控 HTML。
 * 仅保留安全标签；按标签白名单保留属性；URL 类属性做协议校验；剥离事件与危险标签。
 */
class HtmlSanitizer
{
    private const ALLOW_TAGS = [
        'p','br','div','span','strong','b','em','i','u','s','h1','h2','h3','h4','h5','h6',
        'ul','ol','li','blockquote','pre','code','a','img','table','thead','tbody','tfoot',
        'tr','td','th','hr','sub','sup','font','del','ins','figure','figcaption','colgroup','col',
    ];

    // 需要移除且连同其内容一起移除的标签
    private const DROP_WITH_CONTENT = ['script','style','iframe','object','embed','link','meta','noscript','template','form','svg','math'];

    // 标签 => 允许属性（* 表示全局允许的样式）
    private const ALLOW_ATTR = [
        'a'    => ['href','title','target','rel'],
        'img'  => ['src','alt','title','width','height'],
        'font' => ['color','face','size'],
        'td'   => ['colspan','rowspan','align','valign'],
        'th'   => ['colspan','rowspan','align','valign'],
        'col'  => ['span','width'],
        'colgroup' => ['span'],
        '*'     => ['class','align','valign','width','height','border','bgcolor'],
    ];

    private const SAFE_SCHEME = '(https?|mailto|tel|ftp|data:image\/)'; // data 仅放行 image

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $prev = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        // 包裹 + 声明 UTF-8，避免编码与"片段"问题
        $wrapped = '<?xml encoding="UTF-8"><div id="__root__">' . $html . '</div>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root__');
        if (!$root) {
            return null;
        }
        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    private static function walk(\DOMNode $node): void
    {
        // 反向遍历，安全删除
        $children = iterator_to_array($node->childNodes);
        foreach ($children as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                /** @var \DOMElement $el */
                $el = $child;
                $tag = strtolower($el->nodeName);

                // 危险标签：连内容一起删
                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $el->parentNode->removeChild($el);
                    continue;
                }
                // 不在白名单：解包（保留文本），移除标签本身
                if (!in_array($tag, self::ALLOW_TAGS, true)) {
                    $el->parentNode->removeChild($el);
                    continue;
                }
                // 属性过滤
                self::filterAttributes($el, $tag);
                // 递归
                self::walk($el);
            } elseif ($child->nodeType === XML_COMMENT_NODE) {
                $child->parentNode->removeChild($child);
            }
        }
    }

    private static function filterAttributes(\DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::ALLOW_ATTR[$tag] ?? [], self::ALLOW_ATTR['*']);
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            // 事件属性一律删除
            if (str_starts_with($name, 'on')) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }
            if (!in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }
            // URL 协议校验
            if (in_array($name, ['href','src'], true)) {
                $val = trim($attr->nodeValue);
                // 去空白/控制字符后判断协议，防 "java\tscript:" 变体
                $probe = preg_replace('/[\s\x00-\x20]+/u', '', $val);
                if (preg_match('/^([^:]+):/u', $probe, $m)
                    && !preg_match('/^' . self::SAFE_SCHEME . '/i', $probe)) {
                    $el->removeAttribute('href');
                    $el->removeAttribute('src');
                }
            }
        }
        // 外链安全
        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }
}
