<?php

/**
 * 立法院（議會代碼 ly）的議案不匯入本站，網頁需要時即時向 ly.govapi.tw 查，再轉成本站議案頁用的欄位。
 * 逐字稿、公報發言、會議影片則直接連到 LyMeet（見 lymeetUrl()），不在本站顯示。
 *
 * 用 CCAPI_TOKEN（Authorization: Bearer）呼叫，避開訪客限流；結果快取 10 分鐘
 */
class LyApiHelper
{
    const API_BASE = 'https://ly.govapi.tw/v2';
    const CACHE_TTL = 600;

    /**
     * GET ly.govapi.tw 的 API，$path 含查詢字串（例：/bills?屆=11）。失敗回傳 null
     */
    public static function query($path)
    {
        $url = self::API_BASE . $path;
        $cache_dir = sys_get_temp_dir() . '/ccapi-lyapi-cache';
        $cache_file = $cache_dir . '/' . md5($url) . '.json';
        if (file_exists($cache_file) && filemtime($cache_file) > time() - self::CACHE_TTL) {
            return json_decode(file_get_contents($cache_file));
        }

        $headers = ['Accept: application/json'];
        if ($token = getenv('CCAPI_TOKEN')) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200 || !$body || !($data = json_decode($body))) {
            error_log("LyApiHelper: {$url} HTTP {$code}");
            return null;
        }
        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0777, true);
        }
        @file_put_contents($cache_file . '.tmp', $body);
        @rename($cache_file . '.tmp', $cache_file);
        return $data;
    }

    /**
     * 本站議案列表的查詢參數 → ly.govapi.tw /bills 的查詢參數（議會代碼拿掉，類別 → 議案類別）
     */
    public static function billListQuery(array $params)
    {
        $field_map = ['類別' => '議案類別'];
        $parts = [];
        foreach ($params as $key => $values) {
            if ($key === '議會代碼') {
                continue;
            }
            foreach ((array) $values as $value) {
                if ($key === 'agg' || $key === 'sort') {
                    $value = strtr($value, $field_map);
                }
                $parts[] = rawurlencode($field_map[$key] ?? $key) . '=' . rawurlencode($value);
            }
        }
        return '/bills?' . implode('&', $parts);
    }

    /**
     * ly.govapi.tw 的議案 → 本站議案頁用的欄位
     */
    public static function billToCc($b)
    {
        $proposers = array_values(array_filter((array) ($b->{'提案人'} ?? [])));
        $cosigners = array_values(array_filter((array) ($b->{'連署人'} ?? [])));
        $progress = [];
        foreach ((array) ($b->{'議案流程'} ?? []) as $p) {
            $progress[] = (object) [
                '日期' => implode('、', (array) ($p->{'日期'} ?? [])),
                '階段' => $p->{'狀態'} ?? '',
                '會次' => $p->{'院會/委員會'} ?? null,
                '結果' => null,
                '會議代碼' => $p->{'會議代碼'} ?? null,
            ];
        }
        $meet_code = $b->{'會議代碼'} ?? null;
        $cc = (object) [
            '代碼' => (string) ($b->{'議案編號'} ?? ''),
            '議會代碼' => 'ly',
            '屆' => $b->{'屆'} ?? null,
            '案號' => ($b->{'字號'} ?? null) ?: ($b->{'提案編號'} ?? null),
            '類別' => $b->{'議案類別'} ?? null,
            '提案單位' => $b->{'提案單位/提案委員'} ?? null,
            '提案人' => $proposers ? implode('、', $proposers) : null,
            '提案人名單' => $proposers,
            '連署人' => $cosigners ? implode('、', $cosigners) : null,
            '連署人名單' => $cosigners,
            '案由' => ($b->{'案由'} ?? null) ?: ($b->{'議案名稱'} ?? null),
            '議決' => $b->{'議案狀態'} ?? null,
            '提案日期' => $b->{'提案日期'} ?? null,
            '最新進度日期' => $b->{'最新進度日期'} ?? null,
            '處理進度' => $progress,
            '相關附件' => (array) ($b->{'相關附件'} ?? []),
            '來源網址' => $b->{'url'} ?? null,
            '來源檔案' => '立法院議事暨公報資訊網',
            '提案會議網址' => $meet_code ? self::lymeetUrl($meet_code) : null,
            '提案會議名稱' => $b->{'會議代碼:str'} ?? null,
        ];
        if (isset($b->{'議案名稱:highlight'})) {
            $cc->{'案由:highlight'} = $b->{'議案名稱:highlight'};
        }
        return $cc;
    }

    /**
     * ly.govapi.tw 的 /bills 回應 → 本站 /api/bills 的回應形狀（bills、aggs 的欄位名稱換成本站的）
     */
    public static function billListToCc($r)
    {
        $aggs = [];
        foreach ((array) ($r->aggs ?? []) as $agg) {
            $buckets = [];
            foreach ((array) ($agg->buckets ?? []) as $bucket) {
                if (property_exists($bucket, '議案類別')) {
                    $bucket->{'類別'} = $bucket->{'議案類別'};
                    unset($bucket->{'議案類別'});
                }
                $buckets[] = $bucket;
            }
            $aggs[] = (object) ['agg' => strtr($agg->agg ?? '', ['議案類別' => '類別']), 'buckets' => $buckets];
        }
        return (object) [
            'total' => $r->total ?? 0,
            'total_page' => $r->total_page ?? 0,
            'page' => $r->page ?? 1,
            'limit' => $r->limit ?? null,
            'bills' => array_map([self::class, 'billToCc'], (array) ($r->bills ?? [])),
            'aggs' => $aggs,
        ];
    }

    /**
     * LyMeet 的會議頁（$meet_code 是 ly.govapi.tw 的會議代碼，不含本站場次代碼的 ly- 前綴）
     */
    public static function lymeetUrl($meet_code, $date = null)
    {
        return 'https://lymeet.openfun.app/meet/' . rawurlencode($meet_code)
            . ($date ? '?date=' . rawurlencode($date) : '');
    }
}
