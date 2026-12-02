<?php

namespace App\Support;

/**
 * 轻量 HTML 白名单消毒：用于资料库富文本。
 * 只保留安全标签/属性，剥掉 script/style/事件/javascript: 等。
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = 'p,br,div,span,strong,b,em,i,u,s,h1,h2,h3,h4,ul,ol,li,blockquote,pre,code,a,img,table,thead,tbody,tr,td,th,hr,sub,sup,font';

    public static function clean(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }
        // 1) 去掉 script/style/iframe/object/embed 及注释
        $html = preg_replace('#<(script|style|iframe|object|embed|link|meta)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<!--.*?-->#s', '', $html);

        // 2) 只保留白名单标签（逗号清单转正则或）
        $allowed = str_replace(',', '|', self::ALLOWED_TAGS);
        $html = preg_replace('#<(?!/?(' . $allowed . ')\b)[^>]*>#i', '', $html);

        // 3) 去掉事件属性；href/src 指向 javascript:/vbscript:/data: 的一律置 #
        $html = preg_replace('#\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = preg_replace_callback(
            '#\s(href|src)\s*=\s*("[^"]*"|\'[^\']*\')#i',
            function ($m) {
                $val = trim($m[2], "\"'");
                if (preg_match('#^\s*(javascript|vbscript|data)\s*:#i', $val)) {
                    return ' ' . $m[1] . '="#"';
                }
                return $m[0];
            },
            $html
        );

        return trim($html);
    }
}
