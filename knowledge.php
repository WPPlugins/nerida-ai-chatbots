<?php
if (!defined('ABSPATH')) exit;

/** Read only selected, published content. Never render a page or execute a shortcode. */
final class NERIDANORA_Knowledge {
    const MAX_SOURCE = 524288;
    const MAX_PAGE = 24000;

    public static function ids($raw) {
        $ids = [];
        foreach (explode(',', substr((string)$raw, 0, 1000)) as $id) {
            $id = trim($id);
            if (!preg_match('/^[0-9]+$/D',$id) || (int)$id <= 0) continue;
            $ids[(int)$id] = (int)$id;
            if (count($ids) >= 20) break;
        }
        return array_values($ids);
    }

    public static function eligible($post) {
        return is_object($post) && ($post->post_status ?? '') === 'publish' && empty($post->post_password)
            && in_array($post->post_type ?? '', ['page','post'], true) && is_post_publicly_viewable($post);
    }

    public static function plain($value, $limit = self::MAX_PAGE) {
        if (!is_string($value) || $value === '') return '';
        $value = NERIDANORA_Security::truncate($value, self::MAX_SOURCE);
        // Strip code and non-content blocks before decoding entities. Also handle an unclosed block at the input limit.
        $value = preg_replace('~<!--.*?(?:-->|$)|<(script|style|head|template|noscript|svg)\b[^>]*>.*?(?:</\1\s*>|$)~is', ' ', $value) ?? '';
        $value = preg_replace('~</?(?:p|div|section|article|li|ul|ol|h[1-6]|br|td|th|tr|blockquote|hr)\b[^>]*>~i', "\n", $value) ?? '';
        $value = wp_strip_all_tags($value);
        // Drop paired shortcode bodies (which may be access-controlled) and standalone markup, without invoking handlers.
        $value = preg_replace('~\[([a-zA-Z][a-zA-Z0-9_:-]*)(?:\s[^\]\r\n]{0,2048})?\s*\].*?\[/\1\s*\]~is', ' ', $value) ?? '';
        $value = preg_replace('~\[/?[a-zA-Z][a-zA-Z0-9_:-]*(?:\s[^\]\r\n]{0,2048})?\s*/?\]~', ' ', $value) ?? '';
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
        $value = preg_replace('/[^\S\r\n]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s*\n\s*/u', "\n", $value) ?? '';
        return NERIDANORA_Security::truncate(trim($value), $limit);
    }

    /** Elementor stores static widget content in _elementor_data. Read only known display fields. */
    private static function elementor($post_id) {
        $raw = get_post_meta($post_id, '_elementor_data', true);
        if (is_string($raw)) {
            if (strlen($raw) > 2097152) return '';
            $raw = json_decode($raw, true, 64);
        }
        if (!is_array($raw)) return '';
        $parts = []; $used = 0; $visited = 0;
        $fields = [
            'heading'=>['title'], 'text-editor'=>['editor'], 'html'=>['html'],
            'button'=>['text'], 'icon-box'=>['title_text','description_text'],
            'image-box'=>['title_text','description_text'], 'alert'=>['alert_title','alert_description'],
            'testimonial'=>['testimonial_content','testimonial_name','testimonial_job'],
            'call-to-action'=>['title','description','button'], 'price-table'=>['heading','sub_heading','price','period','footer_additional_info'],
        ];
        $repeaters = ['accordion'=>['tabs'=>['tab_title','tab_content']], 'toggle'=>['tabs'=>['tab_title','tab_content']],
            'tabs'=>['tabs'=>['tab_title','tab_content']], 'icon-list'=>['icon_list'=>['text']],
            'price-table'=>['features_list'=>['item_text']]];
        $append = static function($value) use (&$parts,&$used) {
            if ($used >= self::MAX_PAGE) return;
            $text = self::plain($value, self::MAX_PAGE - $used);
            if ($text !== '' && !in_array($text,$parts,true)) { $parts[]=$text; $used+=strlen($text)+1; }
        };
        $walk = static function($nodes,$depth=0) use (&$walk,&$visited,&$used,$append,$fields,$repeaters) {
            if (!is_array($nodes) || $depth > 24) return;
            foreach ($nodes as $node) {
                if (++$visited > 1500 || $used >= self::MAX_PAGE) return;
                if (!is_array($node)) continue;
                $settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];
                // Do not resolve dynamic tags, templates, shortcodes, forms or third-party widgets.
                if (!empty($settings['__dynamic__']) || (!empty($settings['hide_desktop']) && !empty($settings['hide_tablet']) && !empty($settings['hide_mobile']))) continue;
                $type = is_string($node['widgetType'] ?? null) ? $node['widgetType'] : '';
                foreach ($fields[$type] ?? [] as $key) $append($settings[$key] ?? '');
                foreach ($repeaters[$type] ?? [] as $key=>$keys) {
                    if (!is_array($settings[$key] ?? null)) continue;
                    foreach (array_slice($settings[$key],0,100) as $item) {
                        if (!is_array($item) || !empty($item['__dynamic__'])) continue;
                        foreach ($keys as $field) $append($item[$field] ?? '');
                    }
                }
                if (!empty($node['elements'])) $walk($node['elements'],$depth+1);
            }
        };
        $walk($raw);
        return NERIDANORA_Security::truncate(implode("\n",$parts),self::MAX_PAGE);
    }

    /** Every excerpt retains its source title. Relevance is ranked across all selected pages, not just the first few. */
    public static function collect($raw_ids,$messages,$budget) {
        $budget = max(0,(int)$budget);
        if (!$budget) return '';
        $chunks = [];
        foreach (self::ids($raw_ids) as $id) {
            try {
                $post = get_post($id);
                if (!self::eligible($post)) continue;
                $title = self::plain((string)$post->post_title,220) ?: 'Website page';
                $url = get_permalink($post);
                $url = is_string($url) ? NERIDANORA_Security::truncate(esc_url_raw($url,['http','https']),350) : '';
                $header = $title.($url !== '' ? ' ('.$url.')' : '');
                $text = '';
                if (get_post_meta($id,'_elementor_edit_mode',true) === 'builder') {
                    $text = self::elementor($id);
                }
                if ($text === '') $text = self::plain((string)$post->post_content);
                if ($text === '') $text = self::plain((string)($post->post_excerpt ?? ''));
                if ($text === '') continue;
                // UTF-8-safe slices, preferably on line/word boundaries.
                $part_index=0;
                while ($text !== '') {
                    $part = NERIDANORA_Security::truncate($text,1300);
                    if ($part === '') break;
                    if (strlen($part) < strlen($text)) {
                        $cut = max((int)strrpos($part,"\n"),(int)strrpos($part,' '));
                        if ($cut > 600) $part = substr($part,0,$cut);
                    }
                    $chunks[] = ['header'=>$header,'text'=>$part,'part'=>$part_index++];
                    $text = ltrim(substr($text,strlen($part)));
                }
            } catch (\Throwable $e) {
                // A broken page or third-party metadata filter must not prevent other pages or chat from working.
                continue;
            }
        }
        if (!$chunks) return '';
        $query = '';
        foreach (array_reverse($messages) as $message) {
            if (($message['role'] ?? '') === 'user') { $query = (string)($message['content'] ?? ''); break; }
        }
        $lower = static function($s) { return function_exists('mb_strtolower') ? mb_strtolower($s,'UTF-8') : strtolower($s); };
        preg_match_all('/[\p{L}\p{N}]{2,}/u',$lower($query),$matches);
        $words = array_slice(array_values(array_unique(array_diff($matches[0] ?? [],['the','and','what','how','you','your','can','about','tell','please','this','that','with','for','are','was','have','from','is','to','of','in','it']))),0,40);
        $scores = [];
        foreach ($chunks as $i=>$chunk) {
            $heading=$lower($chunk['header']); $text=$lower($chunk['text']); $score=0;
            foreach ($words as $word) { if (strpos($heading,$word)!==false) $score+=3; if (strpos($text,$word)!==false) $score+=2; }
            $scores[$i]=$score;
        }
        // Rank by relevance, preferring the first excerpt of each source when scores tie.
        $order=array_keys($chunks);
        usort($order,static function($a,$b) use ($scores,$chunks) { return ($scores[$b]<=>$scores[$a]) ?: ($chunks[$a]['part']<=>$chunks[$b]['part']) ?: ($a<=>$b); });
        $out=[]; $used=0; $seen=[];
        foreach ($order as $i) {
            $chunk=$chunks[$i]; $key=$chunk['header']."\n".$chunk['text'];
            if (isset($seen[$key])) continue;
            $remaining=$budget-$used-2;
            if ($remaining < strlen($chunk['header'])+80) continue;
            $entry=$chunk['header']."\n".NERIDANORA_Security::truncate($chunk['text'],$remaining-strlen($chunk['header'])-1);
            $out[]=$entry; $used+=strlen($entry)+2; $seen[$key]=true;
        }
        return implode("\n\n",$out);
    }
}
