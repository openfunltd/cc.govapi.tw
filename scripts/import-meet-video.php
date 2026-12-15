<?php
/**
 * 匯入會議錄影（meet_video）資料到 Elasticsearch
 *
 * 用法：
 *   php scripts/import-meet-video.php            # 匯入資料（只送新增／改過的，來源沒有的刪掉，見 ImportDiff）
 *   php scripts/import-meet-video.php --reset    # 先刪除 index 再重建並匯入
 *
 * 來源：meet_videos.jsonl（IMPORT_MEET_VIDEO_JSONL），一支影片一行，已經對應好會議代碼
 * 衍生欄位：屆／會期代碼（有會議代碼時取該會議的場次；沒有就用議會代碼＋日期推，同 SittingContext）
 * Doc ID：影片代碼（例：ttt-yt-yqX0uYYQRjU）
 * 已下架：平台上已經沒有的影片保留紀錄、標 已下架=true（目前只有苗栗縣有這兩個欄位）
 */

include(__DIR__ . '/../init.inc.php');

$reset = in_array('--reset', $argv ?? []);

$index_mapping = [
    'properties' => [
        '影片代碼'     => ['type' => 'keyword'],
        '議會代碼'     => ['type' => 'keyword'],
        '縣市'         => ['type' => 'keyword'],
        '會議代碼'     => ['type' => 'keyword'],
        '對應方式'     => ['type' => 'keyword'],
        '對應信心'     => ['type' => 'keyword'],
        '候選會議代碼' => ['type' => 'keyword'],
        '平台'         => ['type' => 'keyword'],
        '影片網址'     => ['type' => 'keyword', 'index' => false],
        '嵌入網址'     => ['type' => 'keyword', 'index' => false],
        '串流網址'     => ['type' => 'keyword', 'index' => false],
        '標題'         => ['type' => 'text'],
        '日期'         => ['type' => 'keyword'],
        '日期來源'     => ['type' => 'keyword'],
        '時段'         => ['type' => 'keyword'],
        '開始時間'     => ['type' => 'keyword'],
        '結束時間'     => ['type' => 'keyword'],
        '長度秒'       => ['type' => 'integer'],
        '會議類別'     => ['type' => 'keyword'],
        '會議名稱'     => ['type' => 'text'],
        '屆'           => ['type' => 'integer'],
        '會期'         => ['type' => 'keyword'],
        '次'           => ['type' => 'integer'],
        '片段'         => ['type' => 'boolean'],
        '發言人'       => ['type' => 'keyword'],
        '時間標記'     => [
            'properties' => [
                '類型'   => ['type' => 'keyword'],
                '名稱'   => ['type' => 'keyword'],
                '開始秒' => ['type' => 'integer'],
                '結束秒' => ['type' => 'integer'],
            ],
        ],
        '來源頁'       => ['type' => 'keyword', 'index' => false],
        '會期代碼'     => ['type' => 'keyword'],
        '已下架'       => ['type' => 'boolean'],
        '下架日期'     => ['type' => 'keyword'],
    ],
];

if ($reset) {
    try {
        Elastic::dropIndex('meet_video');
        error_log("Dropped index: meet_video");
    } catch (Exception $e) {
        error_log("Drop index skipped (may not exist): " . $e->getMessage());
    }
}

try {
    Elastic::createIndex('meet_video', $index_mapping);
    error_log("Created index: meet_video");
} catch (Exception $e) {
    error_log("Index exists or created: " . $e->getMessage());
}

try {
    $prefix = getenv('ELASTIC_PREFIX');
    Elastic::dbQuery("/{$prefix}meet_video/_mapping", 'PUT', json_encode($index_mapping));
} catch (Exception $e) {
    error_log("Mapping update skipped: " . $e->getMessage());
}

$path = getenv('IMPORT_MEET_VIDEO_JSONL');
if (!$path || !file_exists($path)) {
    error_log("ERROR: 找不到 meet_videos.jsonl：{$path}");
    exit(1);
}

// 會議代碼 → 場次代碼（屆、會期代碼跟著會議走）
$meet_sitting = [];
$meet_csv = getenv('IMPORT_MEET_CSV');
if ($meet_csv && file_exists($meet_csv)) {
    $fh = fopen($meet_csv, 'r');
    $headers = fgetcsv($fh);
    while (($row = fgetcsv($fh)) !== false) {
        if (count($row) === count($headers)) {
            $r = array_combine($headers, $row);
            $meet_sitting[$r['代碼']] = $r['場次代碼'] ?: null;
        }
    }
    fclose($fh);
}

$known = array_keys($index_mapping['properties']);
$diff = new ImportDiff('meet_video', $reset);
$count = 0;
$errors = 0;
$fh = fopen($path, 'r');
while (($line = fgets($fh)) !== false) {
    $doc = json_decode($line, true);
    if (!is_array($doc) || empty($doc['影片代碼'])) {
        continue;
    }
    $unknown = array_diff(array_keys($doc), $known);
    if ($unknown) {
        error_log("ERROR: 來源出現未知欄位：" . implode(', ', $unknown) . "，請先在 import-meet-video.php 的 index_mapping 補上");
        exit(1);
    }
    $sitting_code = $doc['會議代碼'] ? ($meet_sitting[$doc['會議代碼']] ?? null) : null;
    $context = SittingContext::get($sitting_code, $doc['議會代碼'], $doc['日期'] ?? null);
    if (empty($doc['屆'])) {
        $doc['屆'] = $context['屆'];
    }
    $doc['會期代碼'] = $context['會期代碼'];

    $doc_id = $doc['影片代碼'];
    if ($diff->unchanged($doc_id, $doc)) {
        continue;
    }
    try {
        Elastic::dbBulkInsert('meet_video', $doc_id, $doc, true);
        $count++;
        if ($count % 1000 === 0) {
            error_log("Imported {$count} meet_videos...");
        }
    } catch (Exception $e) {
        error_log("ERROR on {$doc_id}: " . $e->getMessage());
        $errors++;
    }
}
fclose($fh);
Elastic::dbBulkCommit('meet_video');
$diff->finish();
error_log("Done. Imported: {$count}, Errors: {$errors}");
