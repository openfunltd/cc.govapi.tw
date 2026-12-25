<?php

/**
 * 場次代碼 → 屆／會期代碼，給 meet／meet_note／meet_transcript 匯入補衍生欄位用。
 * 第一次查詢時用 scroll 把整個 sitting index（約5萬筆）一次讀進記憶體，取代每一列各
 * 查一次 ES（meet_note 9千多列逐筆查要15分鐘）。讀取失敗直接丟例外讓匯入中止，
 * 不會因為 ES 暫時出錯就把屆別寫成空值。
 *
 * 場次代碼空白或查不到時，退回用「議會代碼＋日期」推：日期落在唯一一個會期的起訖日期內，
 * 就取那個會期的代碼和屆；不在任何會期內，再看日期落在哪一屆的任期（就職日～任期屆滿日），
 * 只有剛好一屆才採用。兩屆交界日這種落在兩個範圍內的，維持空值不猜。
 */
class SittingContext
{
    protected static $map = null;
    protected static $sessions = null;
    protected static $terms = null;

    public static function get($code, $council = null, $date = null)
    {
        if (self::$map === null) {
            self::load();
        }
        $hit = $code ? (self::$map[$code] ?? null) : null;
        if ($hit && $hit['屆'] !== null) {
            return $hit;
        }
        return self::fromDate($council, $date) ?? ($hit ?? ['屆' => null, '會期代碼' => null]);
    }

    /**
     * 依議會代碼＋日期（YYYY-MM-DD）推屆／會期代碼，推不出來回傳 null
     */
    public static function fromDate($council, $date)
    {
        if (!$council || !$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        if (self::$map === null) {
            self::load();
        }
        $sessions = array_values(array_filter(self::$sessions[$council] ?? [],
            fn($s) => $s['開始日期'] && $s['開始日期'] <= $date && (!$s['結束日期'] || $date <= $s['結束日期'])));
        if (count($sessions) === 1 && $sessions[0]['屆'] !== null) {
            return ['屆' => $sessions[0]['屆'], '會期代碼' => $sessions[0]['代碼']];
        }
        $terms = array_values(array_filter(self::$terms[$council] ?? [],
            fn($t) => $t['就職日'] && $t['就職日'] <= $date && (!$t['任期屆滿日'] || $date <= $t['任期屆滿日'])));
        // 早期屆次常只有就職日、沒有任期屆滿日，會跟現任屆同時符合，取就職日最新的那一屆
        if ($terms) {
            usort($terms, fn($a, $b) => strcmp($b['就職日'], $a['就職日']));
            return ['屆' => $terms[0]['屆次'], '會期代碼' => null];
        }
        return null;
    }

    /**
     * 代碼以 $prefix 開頭（例：tpe-）的場次的屆／會期代碼雜湊，給匯入判斷「這個議會的
     * 衍生欄位會不會變」：場次資料沒變、來源檔也沒變，就可以整份跳過。會期、任期日期也會
     * 用來推屆，一起算進去
     */
    public static function signature($prefix)
    {
        if (self::$map === null) {
            self::load();
        }
        $part = array_filter(self::$map, fn($code) => str_starts_with($code, $prefix), ARRAY_FILTER_USE_KEY);
        ksort($part);
        $council = rtrim($prefix, '-');
        return md5(json_encode([$part, self::$sessions[$council] ?? [], self::$terms[$council] ?? []]));
    }

    protected static function scroll($index, array $source, callable $each)
    {
        $r = Elastic::dbQuery("/{prefix}{$index}/_search?scroll=2m", 'POST', json_encode([
            'size' => 5000,
            '_source' => $source,
            'query' => ['match_all' => new stdClass],
            'sort' => ['_doc'],
        ]));
        while ($r->hits->hits ?? []) {
            foreach ($r->hits->hits as $hit) {
                $each($hit);
            }
            $r = Elastic::dbQuery('/_search/scroll', 'POST', json_encode(['scroll' => '2m', 'scroll_id' => $r->_scroll_id]));
        }
    }

    protected static function load()
    {
        self::$map = [];
        self::scroll('sitting', ['屆', '會期代碼'], function ($hit) {
            self::$map[$hit->_id] = [
                '屆'       => $hit->_source->{'屆'} ?? null,
                '會期代碼' => $hit->_source->{'會期代碼'} ?? null,
            ];
        });
        self::$sessions = [];
        self::scroll('session', ['議會代碼', '屆', '開始日期', '結束日期'], function ($hit) {
            $s = $hit->_source;
            self::$sessions[$s->{'議會代碼'} ?? ''][] = [
                '代碼'     => $hit->_id,
                '屆'       => $s->{'屆'} ?? null,
                '開始日期' => $s->{'開始日期'} ?? null,
                '結束日期' => $s->{'結束日期'} ?? null,
            ];
        });
        self::$terms = [];
        self::scroll('term', ['議會代碼', '屆次', '就職日', '任期屆滿日'], function ($hit) {
            $t = $hit->_source;
            self::$terms[$t->{'議會代碼'} ?? ''][] = [
                '屆次'       => $t->{'屆次'} ?? null,
                '就職日'     => $t->{'就職日'} ?? null,
                '任期屆滿日' => $t->{'任期屆滿日'} ?? null,
            ];
        });
        foreach ([&self::$sessions, &self::$terms] as &$group) {
            foreach ($group as &$list) {
                usort($list, fn($a, $b) => strcmp(json_encode($a), json_encode($b)));
            }
        }
    }
}
