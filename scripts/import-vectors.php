<?php
/**
 * 把上游算好的向量檔（SQLite）匯入向量 Elasticsearch（設定見 libraries/VectorIndex.php），不呼叫 embedding 服務
 *
 * 用法：
 *   php scripts/import-vectors.php meet_note            # 型別：目前只有 meet_note（逐字稿、議案仍由 build-vectors.php 自己算）
 *   php scripts/import-vectors.php meet_note --rewrite  # 沒變的也重寫（改了段落欄位時用）；--reset 同義（給 auto-refresh --reset-all）
 *   php scripts/import-vectors.php --allow-mass-delete  # 允許一次刪掉超過 5% 的來源單位
 *
 * 來源：IMPORT_VEC_MEET_NOTE_SQLITE，表 units(id, hash, embed_time, header, meta, chunks, vecs)：
 *   一個來源單位（一份會議紀錄摘要）一列，chunks 是各段文字（JSON），vecs 是各段 float32 little-endian 向量串接，
 *   meta 是議會代碼、縣市、日期、會議代碼、場次代碼等（JSON）
 * 每段一份文件（_id = "{來源代碼}#{段號}"），屆依場次代碼／日期推（同 meet_note 匯入，SittingContext）。
 *
 * 匯入狀態：.import-state/{index}-import.sqlite 記每個單位寫進 ES 的內容簽章與段數，沒變的不重送；
 * 段數變少時刪掉多出來的舊段；來源已經沒有的單位整份跑完才刪。狀態檔第一次建立時，從
 * build-vectors.php 留下的本地備份讀已經寫過的單位與段數，舊單位第一次會全部重寫。
 */

include(__DIR__ . '/../init.inc.php');

$sources = ['meet_note' => 'IMPORT_VEC_MEET_NOTE_SQLITE'];
$types = [];
$opts = ['rewrite' => false, 'reset' => false, 'allow-mass-delete' => false];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--([a-z-]+)$/', $arg, $m) && array_key_exists($m[1], $opts)) {
        $opts[$m[1]] = true;
    } elseif (isset($sources[$arg])) {
        $types[] = $arg;
    } else {
        die("未知的參數：{$arg}\n");
    }
}
$types = $types ?: array_keys($sources);
$rewrite = $opts['rewrite'] || $opts['reset'];

foreach (['VEC_ELASTIC_URL', 'VEC_ELASTIC_PREFIX'] as $key) {
    if (!getenv($key)) {
        die("config.inc.php 沒有設定 {$key}\n");
    }
}

function import_state($type)
{
    $dir = getenv('VEC_STORE_DIR') ?: __DIR__ . '/../.import-state';
    $path = rtrim($dir, '/') . '/' . VectorIndex::indexName($type) . '-import.sqlite';
    $is_new = !file_exists($path);
    $db = new SQLite3($path);
    $db->busyTimeout(60000);
    $db->exec('PRAGMA journal_mode=WAL');
    $db->exec('CREATE TABLE IF NOT EXISTS written (id TEXT PRIMARY KEY, sig TEXT NOT NULL, chunks INTEGER NOT NULL)');
    if ($is_new) {
        // 之前由 build-vectors.php 寫進 ES 的單位：簽章留空（第一次一定重寫），段數用來刪多出來的舊段
        $old = VectorIndex::store($type);
        $db->exec('BEGIN');
        $stmt = $db->prepare('INSERT OR REPLACE INTO written (id, sig, chunks) VALUES (:id, \'\', :n)');
        foreach (VectorIndex::storeAll($old) as $id => $n) {
            $stmt->bindValue(':id', $id);
            $stmt->bindValue(':n', $n);
            $stmt->execute();
            $stmt->reset();
        }
        $db->exec('COMMIT');
        $old->close();
    }
    return $db;
}

function state_save($db, $rows)
{
    $db->exec('BEGIN');
    $stmt = $db->prepare('INSERT OR REPLACE INTO written (id, sig, chunks) VALUES (:id, :sig, :n)');
    foreach ($rows as $id => list($sig, $n)) {
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':sig', $sig);
        $stmt->bindValue(':n', $n);
        $stmt->execute();
        $stmt->reset();
    }
    $db->exec('COMMIT');
}

function bulk_send($type, $body)
{
    $index = VectorIndex::indexName($type);
    for ($try = 0; ; $try++) {
        list($code, $r) = VectorIndex::es('POST', "/{$index}/_bulk", $body, true);
        if (VectorIndex::bulkOk($code, $r)) {
            return;
        }
        if ($try >= 4) {
            throw new Exception("寫入 {$index} 失敗");
        }
        sleep(10);
    }
}

foreach ($types as $type) {
    $t0 = microtime(true);
    $path = getenv($sources[$type]);
    if (!$path || !file_exists($path)) {
        error_log("ERROR: 找不到 {$type} 的向量檔：{$path}");
        exit(1);
    }
    $src = new SQLite3($path, SQLITE3_OPEN_READONLY);
    $src->busyTimeout(60000);
    $model = $src->querySingle("SELECT value FROM meta WHERE key = 'model'");
    $version = $src->querySingle("SELECT value FROM meta WHERE key = 'chunk_version'");
    if ($model !== VectorIndex::EMBED_MODEL || (int) $version !== VectorIndex::CHUNK_VERSION) {
        error_log("ERROR: 向量檔是 {$model} v{$version}，跟 VectorIndex（" . VectorIndex::EMBED_MODEL . ' v' . VectorIndex::CHUNK_VERSION . '）不同');
        exit(1);
    }

    $state = import_state($type);
    $written = [];
    $res = $state->query('SELECT id, sig, chunks FROM written');
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $written[$row['id']] = [$row['sig'], (int) $row['chunks']];
    }

    $is_new = VectorIndex::ensureIndex($type);
    $bulk_mode = $is_new || $rewrite || !$written;
    if ($bulk_mode) {
        VectorIndex::setBulkMode($type, true);
    }

    $stats = ['units' => 0, 'same' => 0, 'sent' => 0, 'chunks' => 0];
    $seen = [];
    $batch = [];
    $batch_chunks = 0;
    $flush = function () use ($type, $state, &$batch, &$batch_chunks, &$stats) {
        if (!$batch) {
            return;
        }
        bulk_send($type, VectorIndex::bulkBody(array_column($batch, 'unit')));
        state_save($state, array_column($batch, 'state', 'id'));
        $stats['sent'] += count($batch);
        $batch = [];
        $batch_chunks = 0;
    };

    $res = $src->query('SELECT id, hash, embed_time, header, meta, chunks, vecs FROM units ORDER BY rowid');
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $stats['units']++;
        $id = $row['id'];
        $seen[$id] = true;
        $meta = json_decode($row['meta'], true);
        $context = SittingContext::get($meta['場次代碼'] ?? null, $meta['議會代碼'] ?? null, $meta['日期'] ?? null);
        $meta = [
            '類型' => $type, '議會代碼' => $meta['議會代碼'] ?? null, '縣市' => $meta['縣市'] ?? null, '屆' => $context['屆'],
            '日期' => $meta['日期'] ?? null, '會議代碼' => $meta['會議代碼'] ?? null, '場次代碼' => $meta['場次代碼'] ?? null,
            'API路徑' => '/api/' . $type . '/' . rawurlencode($id),
        ];
        $chunks = json_decode($row['chunks'], true);
        $sig = md5(json_encode([$row['hash'], $row['embed_time'], $row['header'], $meta], JSON_UNESCAPED_UNICODE));
        $old = $written[$id] ?? null;
        if (!$rewrite && $old && $old[0] === $sig) {
            $stats['same']++;
            continue;
        }
        if (strlen($row['vecs']) !== count($chunks) * VectorIndex::EMBED_DIMS * 4) {
            error_log("ERROR: {$id} 的向量段數跟段落數不同，略過");
            continue;
        }
        $batch[] = [
            'id' => $id,
            'state' => [$sig, count($chunks)],
            'unit' => [
                'id' => $id,
                'header' => $row['header'],
                'meta' => $meta,
                'embed_time' => $row['embed_time'],
                'chunks' => array_map(function ($text) {
                    return ['text' => $text];
                }, $chunks),
                'vecs' => array_map(function ($bytes) {
                    return array_values(unpack('g*', $bytes));
                }, str_split($row['vecs'], VectorIndex::EMBED_DIMS * 4)),
                'old_chunks' => $old[1] ?? 0,
            ],
        ];
        $batch_chunks += count($chunks);
        $stats['chunks'] += count($chunks);
        if ($batch_chunks >= 2000) {
            $flush();
        }
    }
    $flush();

    // 來源已經沒有的單位
    $gone = array_diff_key($written, $seen);
    $deleted = 0;
    if ($gone && count($gone) > 100 && count($gone) > ($stats['units'] + count($gone)) * 0.05 && !$opts['allow-mass-delete']) {
        error_log("{$type} 有 " . count($gone) . ' 個來源單位要刪除，超過 5%，沒有刪；確認來源沒問題後加 --allow-mass-delete');
    } elseif ($gone) {
        $lines = [];
        foreach ($gone as $id => list(, $n)) {
            for ($i = 0; $i < $n; $i++) {
                $lines[] = json_encode(['delete' => ['_id' => "{$id}#{$i}"]], JSON_UNESCAPED_UNICODE);
            }
        }
        foreach (array_chunk($lines, 5000) as $part) {
            bulk_send($type, implode("\n", $part) . "\n");
        }
        $state->exec('BEGIN');
        $stmt = $state->prepare('DELETE FROM written WHERE id = :id');
        foreach (array_keys($gone) as $id) {
            $stmt->bindValue(':id', $id);
            $stmt->execute();
            $stmt->reset();
        }
        $state->exec('COMMIT');
        $deleted = count($gone);
    }
    if ($bulk_mode) {
        VectorIndex::setBulkMode($type, false);
    }
    error_log(sprintf('%s 完成：讀 %d 單位，沒變 %d，送出 %d 單位 %d 段，刪除 %d 單位，%.0f 秒',
        $type, $stats['units'], $stats['same'], $stats['sent'], $stats['chunks'], $deleted, microtime(true) - $t0));
}
