<?php
$meet = $this->meet_meta ?? null;
$notes = $this->meet_notes ?? [];
$tr = $this->meet_transcript_result ?? null;
$videos = $this->meet_videos ?? [];
// 同一場會議的錄影依時段、開始時間排；整場錄影在前、發言片段在後
usort($videos, function ($a, $b) {
    $po = ['上午' => 1, '下午' => 2, '晚上' => 3];
    return [(int)($a->{'片段'} ?? 0), $po[$a->{'時段'} ?? ''] ?? 9, $a->{'開始時間'} ?? '99', $a->{'影片代碼'}]
        <=> [(int)($b->{'片段'} ?? 0), $po[$b->{'時段'} ?? ''] ?? 9, $b->{'開始時間'} ?? '99', $b->{'影片代碼'}];
});
$session_code = $meet->{'會期代碼'} ?? null;

function meet_page_url($page) {
    return '?page=' . (int)$page;
}

// 發言者姓名（議員且比對到人物代碼時連到議員個人頁；機關發言優先顯示對應單位全名），
// 比照 agenda.php 的 speech_speaker_html()／speech_avatar_html()，用 meet_ 前綴
// 避免跟 agenda.php 的同名函式衝突（雖然一次 request 只會載入其中一個 partial）
function meet_speech_speaker_html($s) {
    $name = htmlspecialchars($s->{'姓名'} ?? $s->{'原始標記'} ?? '');
    $title = $s->{'職稱'} ?? null ? '（' . htmlspecialchars($s->{'職稱'}) . '）' : '';
    if (($s->{'對應代碼類型'} ?? null) === '議員') {
        $person_code = $s->{'_人物代碼'} ?? null;
        if ($person_code) {
            return '<a href="/info/councilor/' . urlencode($person_code) . '">' . $name . '</a>' . $title;
        }
    } elseif ($name !== '' && ($s->{'對應單位全名'} ?? null)) {
        // 原始標記本來就有姓氏（如「劉教育局長答」），不能只顯示機關全名
        // 把姓氏整個丟掉——姓氏+職稱當主要顯示，機關全名當補充資訊
        return $name . $title . '・' . htmlspecialchars($s->{'對應單位全名'});
    } elseif ($s->{'對應單位全名'} ?? null) {
        // 少數情形解析不出姓氏（$name為空，見transcript_name_looks_
        // garbled()判定），退回原本只顯示機關全名的做法
        return htmlspecialchars($s->{'對應單位全名'}) . $title;
    }
    return $name . $title;
}

function meet_speech_avatar_html($s) {
    $name = $s->{'姓名'} ?? $s->{'原始標記'} ?? '';
    if (($s->{'對應代碼類型'} ?? null) === '議員') {
        $photo = $s->{'_照片'} ?? null;
        if ($photo) {
            return '<img class="speech-avatar" src="' . htmlspecialchars($photo) . '" alt="">';
        }
        return '<div class="speech-avatar">' . htmlspecialchars(mb_substr($name, 0, 1)) . '</div>';
    }
    return '<div class="speech-avatar">🏛</div>';
}
?>

<?php if ($session_code): ?>
<nav aria-label="breadcrumb" class="mb-3">
  <a href="/info/<?= $this->term_no ?>/sessions/<?= urlencode($session_code) ?>" class="text-decoration-none small">&larr; 返回會期</a>
</nav>
<?php endif; ?>

<?php if (!$meet): ?>
<div class="alert alert-light border">找不到會議資料</div>
<?php else: ?>

<h1 class="h5 fw-semibold mb-1">
  <?= htmlspecialchars($meet->{'日期'} ?? '') ?>
  <?php if ($meet->{'委員會或主旨'} ?? null): ?>
  <span class="badge bg-secondary"><?= htmlspecialchars($meet->{'委員會或主旨'}) ?></span>
  <?php endif; ?>
</h1>
<?php if (($meet->{'時間資訊'} ?? null) || ($meet->{'地點'} ?? null)): ?>
<p class="text-body-secondary small mb-1">
  <?= htmlspecialchars($meet->{'時間資訊'} ?? '') ?><?= ($meet->{'地點'} ?? null) ? '・' . htmlspecialchars($meet->{'地點'}) : '' ?>
</p>
<?php endif; ?>
<?php if ($meet->{'來源網址'} ?? null): ?>
<?php
  // 有些縣市（如臺北市）同一場會議的速記錄會拆成好幾個實體檔案，
  // 「來源檔案」欄位因此是用分號接起來的多個檔名；但「來源網址」
  // 只會連到第一個檔案，兩者不一致的話，連結文字只顯示第一個檔名，
  // 另外註記總共幾份，不要把全部檔名原封不動接在同一個連結上
  $source_files = array_values(array_filter(array_map('trim', explode(';', $meet->{'來源檔案'} ?? ''))));
  $source_file_label = $source_files[0] ?? ($meet->{'來源檔案'} ?? '原始檔案');
  // 連結指向第一份檔案，同資料夾的算同一批；其他資料夾的（例：臺北市速記錄場次另外用來補時間、
  // 列席名單的會議紀錄）另外列出份數
  $source_dir = fn ($f) => str_contains($f, '/') ? substr($f, 0, strrpos($f, '/')) : '';
  $source_file_count = count(array_filter($source_files, fn ($f) => $source_dir($f) === $source_dir($source_file_label)));
  $other_source_counts = array_count_values(array_filter(array_map($source_dir, $source_files), fn ($d) => $d !== $source_dir($source_file_label)));
?>
<p class="text-body-secondary small mb-3">
  <?php if ($source_files): ?>
  原始檔案：
  <a href="<?= htmlspecialchars($meet->{'來源網址'}) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($source_file_label) ?> →</a><?= $source_file_count > 1 ? '（共' . $source_file_count . '份檔案）' : '' ?><?php foreach ($other_source_counts as $dir => $n): ?>、<?= htmlspecialchars($dir) ?> <?= $n ?> 份<?php endforeach; ?>
  <?php else: ?>
  <?php // 沒有檔名的來源（例：立法院議事暨公報資訊網的會議頁）顯示網站網域 ?>
  資料來源：
  <a href="<?= htmlspecialchars($meet->{'來源網址'}) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(parse_url($meet->{'來源網址'}, PHP_URL_HOST) ?: '連結') ?> →</a>
  <?php endif; ?>
</p>
<?php endif; ?>

<?php
  $has_notes = !empty($notes);
  $has_transcript = !empty($meet->{'有逐字稿'});
  // 預設打開資料比較完整的那一頁籤：逐字稿優先於速記，都沒有就停在會議資訊
  $default_pane = $has_transcript ? 'transcript' : ($has_notes ? 'notes' : 'info');
  $has_videos = !empty($videos);
  if (($_GET['tab'] ?? '') === 'video' && $has_videos) {
      $default_pane = 'video';
  }
  // 立法院的逐字稿、公報發言、會議影片都在 LyMeet（場次代碼去掉 ly- 就是它的會議代碼），這裡不另外整合
  $lymeet_url = null;
  if (($meet->{'議會代碼'} ?? '') === 'ly' && preg_match('/^ly-(.+)$/u', $meet->{'場次代碼'} ?? '', $m)) {
      $lymeet_url = LyApiHelper::lymeetUrl($m[1], $meet->{'日期'} ?? null);
  }
?>

<ul class="nav nav-pills mb-3" id="meet-outer-tabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $default_pane === 'info' ? 'active' : '' ?>" data-bs-toggle="pill"
            data-bs-target="#meet-pane-info" type="button" role="tab">
      ℹ️ 會議資訊
    </button>
  </li>
  <?php if (!$lymeet_url): ?>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $default_pane === 'notes' ? 'active' : '' ?>" data-bs-toggle="pill"
            data-bs-target="#meet-pane-notes" type="button" role="tab">
      📝 速記錄<?= $has_notes ? ' (' . count($notes) . ')' : '' ?>
    </button>
  </li>
  <?php else: ?>
  <li class="nav-item">
    <a class="nav-link" href="<?= htmlspecialchars($lymeet_url) ?>" target="_blank" rel="noopener">📄 逐字稿與影片（LyMeet）↗</a>
  </li>
  <?php endif; ?>
  <?php if ($has_transcript): ?>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $default_pane === 'transcript' ? 'active' : '' ?>" data-bs-toggle="pill"
            data-bs-target="#meet-pane-transcript" type="button" role="tab">
      📄 逐字稿<?= ($tr->total ?? 0) ? ' (' . (int)$tr->total . ')' : '' ?>
    </button>
  </li>
  <?php endif; ?>
  <?php if ($has_videos): ?>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?= $default_pane === 'video' ? 'active' : '' ?>" data-bs-toggle="pill"
            data-bs-target="#meet-pane-video" type="button" role="tab">
      🎬 視訊 (<?= count($videos) ?>)
    </button>
  </li>
  <?php endif; ?>
</ul>

<div class="tab-content">

  <div class="tab-pane fade <?= $default_pane === 'info' ? 'show active' : '' ?>" id="meet-pane-info" role="tabpanel">
    <table class="table table-sm w-auto">
      <tbody>
        <tr><th class="text-body-secondary fw-normal">場次代碼</th><td><?= htmlspecialchars($meet->{'場次代碼'} ?? '') ?></td></tr>
        <tr><th class="text-body-secondary fw-normal">日期</th><td><?= htmlspecialchars($meet->{'日期'} ?? '') ?></td></tr>
        <?php if ($meet->{'時間資訊'} ?? null): ?>
        <tr><th class="text-body-secondary fw-normal">時間資訊</th><td><?= htmlspecialchars($meet->{'時間資訊'}) ?></td></tr>
        <?php endif; ?>
        <?php if ($meet->{'地點'} ?? null): ?>
        <tr><th class="text-body-secondary fw-normal">地點</th><td><?= htmlspecialchars($meet->{'地點'}) ?></td></tr>
        <?php endif; ?>
        <?php if (($meet->{'開始時間'} ?? null) || ($meet->{'結束時間'} ?? null)): ?>
        <tr><th class="text-body-secondary fw-normal">開始～結束時間</th><td><?= htmlspecialchars($meet->{'開始時間'} ?? '') ?>～<?= htmlspecialchars($meet->{'結束時間'} ?? '') ?></td></tr>
        <?php endif; ?>
        <?php if ($meet->{'散會時間'} ?? null): ?>
        <tr><th class="text-body-secondary fw-normal">散會時間</th><td><?= htmlspecialchars($meet->{'散會時間'}) ?></td></tr>
        <?php endif; ?>
        <?php if ($meet->{'委員會或主旨'} ?? null): ?>
        <tr><th class="text-body-secondary fw-normal">委員會或主旨</th><td><?= htmlspecialchars($meet->{'委員會或主旨'}) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
    <?php $siblings = $this->meet_siblings ?? []; ?>
    <?php if (count($siblings) > 1): ?>
    <p class="small mb-3">
      <span class="text-body-secondary">這次會議共 <?= count($siblings) ?> 天：</span>
      <?php foreach ($siblings as $i => $sib): ?><?= $i ? '、' : '' ?><?php if (($sib->{'代碼'} ?? '') === ($meet->{'代碼'} ?? '')): ?><strong><?= htmlspecialchars($sib->{'日期'} ?? '') ?></strong><?php else: ?><a href="/info/<?= $this->term_no ?>/meet/<?= urlencode($sib->{'代碼'} ?? '') ?>"><?= htmlspecialchars($sib->{'日期'} ?? '') ?></a><?php endif; ?><?php endforeach; ?>
    </p>
    <?php endif; ?>
    <?php if ($meet->{'會議內容'} ?? null): ?>
    <h2 class="h6 fw-semibold">會議內容</h2>
    <p class="small" style="white-space: pre-wrap;"><?= htmlspecialchars($meet->{'會議內容'}) ?></p>
    <?php endif; ?>
    <?php if ($agenda = ($meet->{'公報議程'} ?? [])): ?>
    <h2 class="h6 fw-semibold">公報議程與發言者</h2>
    <div class="table-responsive mb-3">
      <table class="table table-sm small">
        <thead class="table-light"><tr><th>議程</th><th>發言者</th><th class="text-nowrap">公報</th></tr></thead>
        <tbody>
          <?php foreach ($agenda as $a): ?>
          <tr>
            <td style="white-space: pre-wrap;"><?= htmlspecialchars($a->{'議程'} ?? '') ?></td>
            <td><?= htmlspecialchars(implode('、', (array) ($a->{'發言者'} ?? []))) ?></td>
            <td class="text-nowrap">
              <?php if ($a->{'公報網址'} ?? null): ?>
              <a href="<?= htmlspecialchars($a->{'公報網址'}) ?>" target="_blank" rel="noopener">p.<?= htmlspecialchars($a->{'公報頁碼'} ?? '') ?> →</a>
              <?php else: ?>
              <?= ($a->{'公報頁碼'} ?? null) ? 'p.' . htmlspecialchars($a->{'公報頁碼'}) : '' ?>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <?php if ($attend = ($meet->{'出席委員'} ?? [])): ?>
    <details class="mb-3">
      <summary class="h6 fw-semibold d-inline">出席<?= htmlspecialchars(CouncilHelper::t('議員')) ?>（<?= count($attend) ?> 人）</summary>
      <p class="small mt-2"><?= htmlspecialchars(implode('、', (array) $attend)) ?></p>
    </details>
    <?php endif; ?>
    <?php if (!$has_notes && !$has_transcript && !$lymeet_url): ?>
    <div class="alert alert-light border">本場會議尚無速記或逐字稿資料</div>
    <?php endif; ?>
  </div>

  <div class="tab-pane fade <?= $default_pane === 'notes' ? 'show active' : '' ?>" id="meet-pane-notes" role="tabpanel">
    <?php if (!$has_notes): ?>
    <div class="alert alert-light border">本場會議尚無速記摘要資料</div>
    <?php else: ?>
    <?php foreach ($notes as $note): ?>
    <pre class="border rounded p-3 bg-light mb-1" style="white-space: pre-wrap; font-family: inherit;"><?= htmlspecialchars($note->{'摘要內容'} ?? '') ?></pre>
    <?php
      // 速記內容可能跟逐字稿來自不同檔案（例：臺北市速記錄場次另外補上的會議紀錄），附上自己的來源
      $note_files = array_filter(array_map('trim', explode(';', $note->{'來源檔案'} ?? '')));
    ?>
    <?php if (($note->{'來源網址'} ?? null) && $note_files): ?>
    <p class="text-body-secondary small mb-3">原始檔案：<a href="<?= htmlspecialchars($note->{'來源網址'}) ?>" target="_blank" rel="noopener"><?= htmlspecialchars(reset($note_files)) ?> →</a></p>
    <?php else: ?>
    <div class="mb-3"></div>
    <?php endif; ?>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <?php if ($has_transcript): ?>
  <div class="tab-pane fade <?= $default_pane === 'transcript' ? 'show active' : '' ?>" id="meet-pane-transcript" role="tabpanel">

    <?php if (!empty($meet->{'小節清單'})): ?>
    <div class="mb-3">
      <div class="small text-body-secondary mb-1">本會議小節：</div>
      <?php foreach ($meet->{'小節清單'} as $sec): ?>
      <?php $sec_page = intdiv((int)($sec->{'起始順序'} ?? 0), (int)($tr->limit ?? 500)) + 1; ?>
      <a href="<?= htmlspecialchars(meet_page_url($sec_page)) ?>" class="badge bg-light text-dark border me-1 mb-1 text-decoration-none">
        <?= htmlspecialchars($sec->{'名稱'} ?? '') ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <style>
    /* 逐句發言：跟 agenda.php 同一套呈現方式（民代放左邊、非民代放右邊） */
    .speech-row { display: flex; margin-bottom: 0.75rem; gap: 0.5rem; }
    .speech-row.role-other { justify-content: flex-end; }
    .speech-avatar {
      width: 40px; height: 40px; border-radius: 50%; flex-shrink: 0;
      object-fit: cover; background-color: #adb5bd;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 1rem; font-weight: 600;
    }
    .speech-bubble { max-width: 75%; background: #f1f3f5; border-radius: 0.75rem; padding: 0.5rem 0.75rem; }
    .role-other .speech-bubble { background: #e7f1ff; }
    .speech-row:target .speech-bubble { outline: 2px solid #fd7e14; }
    </style>

    <div class="small text-body-secondary mb-2">共 <?= (int)($tr->total ?? 0) ?> 筆發言</div>

    <?php if (empty($tr->meet_transcripts)): ?>
    <div class="alert alert-light border">本會議尚無逐字稿發言資料</div>
    <?php else: ?>

    <div>
      <?php foreach ($tr->meet_transcripts as $s): ?>
      <?php if (($s->{'身分類別'} ?? null) === '程序文字'): /* 休息、散會等程序紀錄，不是誰的發言 */ ?>
      <div class="text-center small text-body-secondary my-2"<?= ($s->{'代碼'} ?? null) ? ' id="speech-' . htmlspecialchars($s->{'代碼'}) . '"' : '' ?>><?= htmlspecialchars(trim(($s->{'原始標記'} ?? '') . ' ' . ($s->{'發言內容'} ?? ''))) ?></div>
      <?php continue; endif; ?>
      <?php $is_rep = ($s->{'對應代碼類型'} ?? null) === '議員'; /* 民代放左邊、非民代放右邊 */ ?>
      <?php
        // 「來源頁碼」可能是「1112-1113」這種範圍格式，#page= 只能吃單一整數，取第一個
        // 數字；「印刷頁碼」是印在頁面上、人看的頁碼，顯示時優先用印刷頁碼，比照
        // agenda.php 的做法
        // 同一場meet常常是好幾份實體檔案接起來（臺北市），每則發言的「來源頁碼」
        // 是各自檔案內部重新起算的頁碼——優先用這則發言自己的來源網址，沒有值
        // （絕大多數縣市一個meet只有一份檔案）才退回meet層級的共用網址
        $source_link = '';
        $speech_source_url = ($s->{'來源網址'} ?? null) ?: ($meet->{'來源網址'} ?? null);
        if ($speech_source_url && ($s->{'來源頁碼'} ?? null)) {
            $nav_page = preg_replace('/[^0-9].*$/', '', (string)$s->{'來源頁碼'});
            $display_page = $s->{'印刷頁碼'} ?? $s->{'來源頁碼'};
            $source_link = ' <a class="small" href="' . htmlspecialchars($speech_source_url . '#page=' . urlencode($nav_page)) . '" target="_blank" rel="noopener">（第' . htmlspecialchars($display_page) . '頁）</a>';
        }
        // 「代碼」是這則發言在 meet_transcript index 的 doc id（來源已保證唯一），
        // 拿來當本頁錨點，方便分享時直接連到 ?page=N#speech-{代碼} 跳到這一句
        $speech_code = $s->{'代碼'} ?? '';
        $permalink = $speech_code
            ? ' <a class="small text-decoration-none" href="' . htmlspecialchars(meet_page_url($tr->page ?? 1) . '#speech-' . $speech_code) . '" title="複製連結分享這則發言">#</a>'
            : '';
        $bubble = '<div class="speech-bubble">'
            . '<div class="small fw-semibold">' . meet_speech_speaker_html($s) . $source_link . $permalink . '</div>'
            . '<div class="small" style="white-space: pre-wrap;">' . htmlspecialchars($s->{'發言內容'} ?? '') . '</div>'
            . '</div>';
        $avatar = meet_speech_avatar_html($s);
      ?>
      <div class="speech-row <?= $is_rep ? 'role-rep' : 'role-other' ?>"<?= $speech_code ? ' id="speech-' . htmlspecialchars($speech_code) . '"' : '' ?>>
        <?= $is_rep ? ($avatar . $bubble) : ($bubble . $avatar) ?>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if (($tr->total_page ?? 0) > 1): ?>
    <script>
    // 搜尋結果、議員／機關發言列表連進來的 #speech-{會議代碼}-{順序} 沒帶 ?page=，
    // 發言不在這一頁時依順序換算所在頁（跟上面段落跳頁同一個算法）跳過去
    (function () {
      var m = location.hash.match(/^#speech-.*-(\d+)$/);
      if (!m || document.getElementById(location.hash.slice(1))) return;
      var page = Math.floor(parseInt(m[1], 10) / <?= (int)($tr->limit ?? 500) ?>) + 1;
      if (page !== <?= (int)$tr->page ?> && page <= <?= (int)$tr->total_page ?>) {
        location.replace('?page=' + page + location.hash);
      }
    })();
    </script>
    <div class="d-flex justify-content-center align-items-center gap-2 my-3">
      <?php if ($tr->page > 1): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars(meet_page_url($tr->page - 1)) ?>">&larr; 上一頁</a>
      <?php else: ?>
      <button class="btn btn-sm btn-outline-secondary" disabled>&larr; 上一頁</button>
      <?php endif; ?>
      <span class="small"><?= (int)$tr->page ?> / <?= (int)$tr->total_page ?></span>
      <?php if ($tr->page < $tr->total_page): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars(meet_page_url($tr->page + 1)) ?>">下一頁 &rarr;</a>
      <?php else: ?>
      <button class="btn btn-sm btn-outline-secondary" disabled>下一頁 &rarr;</button>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($has_videos): ?>
  <div class="tab-pane fade <?= $default_pane === 'video' ? 'show active' : '' ?>" id="meet-pane-video" role="tabpanel">
    <?php
      $fmt_dur = function ($sec) {
          if (!$sec) return '';
          return sprintf('%d:%02d:%02d', intdiv($sec, 3600), intdiv($sec % 3600, 60), $sec % 60);
      };
    ?>
    <?php foreach ($videos as $i => $v): ?>
    <?php
      $vid = 'meet-video-' . $i;
      $embed = $v->{'嵌入網址'} ?? null;
      $stream = $v->{'串流網址'} ?? null;
      // https 頁面不能播 http 串流（瀏覽器擋 mixed content），這種只留「到原站觀看」連結
      $stream_ok = $stream && str_starts_with($stream, 'https://');
      $is_mp4 = $stream_ok && preg_match('/\.mp4(\?|$)/i', $stream);
      $is_hls = $stream_ok && preg_match('/\.m3u8(\?|$)/i', $stream);
      $marks = $v->{'時間標記'} ?? [];
    ?>
    <div class="card mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
          <div>
            <strong><?= htmlspecialchars($v->{'標題'} ?? '') ?></strong>
            <?php if (!empty($v->{'發言人'})): ?>
            <span class="badge text-bg-light border"><?= htmlspecialchars(implode('、', (array)$v->{'發言人'})) ?></span>
            <?php endif; ?>
          </div>
          <div class="small text-body-secondary text-nowrap">
            <?= htmlspecialchars(trim(($v->{'時段'} ?? '') . ' ' . ($v->{'開始時間'} ?? ''))) ?>
            <?= $fmt_dur($v->{'長度秒'} ?? 0) ?>
            <a href="<?= htmlspecialchars($v->{'影片網址'} ?? '#') ?>" target="_blank" rel="noopener"><?= htmlspecialchars($v->{'平台'} ?? '') ?></a>
          </div>
        </div>
        <?php if ($embed): ?>
        <div class="ratio ratio-16x9">
          <iframe id="<?= $vid ?>" src="<?= htmlspecialchars($embed) ?>" loading="lazy" allowfullscreen
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture"></iframe>
        </div>
        <?php elseif ($is_mp4): ?>
        <video id="<?= $vid ?>" class="w-100" controls preload="none" src="<?= htmlspecialchars($stream) ?>"></video>
        <?php elseif ($is_hls): ?>
        <?php $need_hls = true; ?>
        <video id="<?= $vid ?>" class="w-100" controls preload="none" data-hls="<?= htmlspecialchars($stream) ?>"></video>
        <?php else: ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($v->{'影片網址'} ?? '#') ?>" target="_blank" rel="noopener">到原站觀看</a>
        <?php endif; ?>
        <?php if ($marks): ?>
        <div class="d-flex flex-wrap gap-1 mt-2">
          <?php foreach ($marks as $mk): ?>
          <?php $sec = (int)($mk->{'開始秒'} ?? 0); ?>
          <button type="button" class="btn btn-sm btn-outline-secondary meet-video-seek"
                  data-target="<?= $vid ?>" data-sec="<?= $sec ?>"><?= htmlspecialchars($mk->{'名稱'} ?? '') ?> <span class="text-body-secondary"><?= $fmt_dur($sec) ?></span></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (!empty($need_hls)): ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/hls.js/1.7.5/hls.min.js" integrity="sha512-yIIZbz59vZiheRSv2bEhzee8GYuUbqBeb3zgmKDFwY0/MRQzalLo8B6TNR1reJtETDgCjamoz53GpmglnaqM4w==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <?php endif; ?>
    <script>
    // m3u8：Safari 原生支援直接設 src，其他瀏覽器用 hls.js；按播放或時間標記時才載入
    function meetVideoPrepare(el) {
      var url = el.dataset.hls;
      if (!url || el.dataset.ready) return;
      el.dataset.ready = '1';
      if (el.canPlayType('application/vnd.apple.mpegurl')) {
        el.src = url;
      } else if (window.Hls && Hls.isSupported()) {
        var hls = new Hls();
        hls.loadSource(url);
        hls.attachMedia(el);
      }
    }
    document.querySelectorAll('video[data-hls]').forEach(function (el) {
      el.addEventListener('play', function () { meetVideoPrepare(el); });
    });
    document.querySelectorAll('.meet-video-seek').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var el = document.getElementById(btn.dataset.target);
        var sec = parseInt(btn.dataset.sec, 10) || 0;
        if (!el) return;
        if (el.tagName === 'VIDEO') {
          meetVideoPrepare(el);
          if (el.readyState >= 1) {
            el.currentTime = sec;
          } else {
            el.addEventListener('loadedmetadata', function () { el.currentTime = sec; }, { once: true });
          }
          el.play();
        } else {
          var url = new URL(el.src, location.href);
          url.searchParams.set('start', sec);
          url.searchParams.set('autoplay', '1');
          el.src = url.toString();
        }
      });
    });
    </script>
  </div>
  <?php endif; ?>

</div>

<?php endif; ?>
