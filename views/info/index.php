<!DOCTYPE html>
<html lang="zh-tw">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+TC:wght@100..900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" integrity="sha512-jnSuA4Ss2PkkikSOLtYs8BlYIeeIK1h99ty4YfvRPAlzr377vr3CXDb7sb7eEEBYjDtcYj+AjBH3FLv5uSJuXg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js" integrity="sha512-7Pi/otdlbbCR+LnW+F7PwFcSDJOuUJB3OxtEHbg4vSMvzvJjde4Po1v4BR9Gdc9aXNUNFVUY+SK51wWT8WF0Gg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <?php
    $og_title = $this->og_title ?? '議會資訊 — 地方議會開放 API';
    $og_description = $this->og_description ?? '台灣各縣市議會的議員、會期、議案、逐字稿等開放資料。';
    $og_url = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'all.cc.govapi.tw') . ($_SERVER['REQUEST_URI'] ?? '/');
  ?>
  <title><?= htmlspecialchars($og_title) ?></title>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="cc.govapi.tw">
  <meta property="og:title" content="<?= htmlspecialchars($og_title) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($og_description) ?>">
  <meta property="og:url" content="<?= htmlspecialchars($og_url) ?>">
  <meta name="twitter:card" content="summary">
  <meta name="description" content="<?= htmlspecialchars($og_description) ?>">
  <style>
    body { font-family: 'Noto Sans TC', sans-serif; }
    .status-dot { display: inline-block; width: 0.6em; height: 0.6em; border-radius: 50%; margin-right: 0.3em; }
    .status-dot.ongoing { background: #198754; }
    .status-dot.ended { background: #adb5bd; }
    .status-dot.none { background: #dee2e6; }
    .councilor-card > img { width: 100%; aspect-ratio: 3/4; object-fit: cover; background: #e9ecef; }
  </style>
</head>
<body class="bg-light">
<?php
  $active = 'info';
  $cc_code = $this->cc_code;
  $council_name = $this->council_name;
  include(__DIR__ . '/../nav/top.php');
?>

<?php
// 卡片上方已經顯示「第 X 屆」，會期名稱開頭的「第X屆」是重複資訊，這裡顯示時拿掉
function info_strip_term_prefix($name) {
    return preg_replace('/^第\d+屆/u', '', $name ?? '');
}

// 選區顯示：優先用「選區別」（例：基隆市第3選舉區），較舊資料這欄位可能是空的
// 或只是「區域」這個佔位字串（資料品質問題），這種情況就退回用「區域」（縣市名）
function info_district_label($record) {
    $district = $record->{'選區別'} ?? '';
    if ($district === '' || $district === '區域') {
        return $record->{'區域'} ?? '';
    }
    return $district;
}

// 非直接當選（遞補、補選當選）時顯示提示 badge，一般當選或資料缺漏（較舊資料）不顯示；
// 「原任者姓名」等3個欄位查得到時加上hover提示告訴使用者「取代了誰/何時/為什麼」，
// 查不到（通常是較舊、議員異動還沒人工核實到的紀錄）就只顯示badge文字不加提示
function info_election_status_badge($record) {
    $status = $record->{'當選狀態'} ?? '';
    if ($status === '' || $status === '當選') {
        return '';
    }
    $tooltip_parts = array_filter([
        $record->{'原任者卸任日'} ?? '',
        ($record->{'原任者姓名'} ?? '') !== '' ? ('原任者：' . $record->{'原任者姓名'}) : '',
        $record->{'原任者卸任原因'} ?? '',
    ]);
    $tooltip = implode('，', $tooltip_parts);
    $html = '<span class="badge bg-info text-dark"';
    if ($tooltip !== '') {
        $html .= ' title="' . htmlspecialchars($tooltip) . '"';
    }
    $html .= '>' . htmlspecialchars($status) . '</span>';
    return $html;
}

// 卸任狀態提示：「現況」查無異動記錄時
// 上游一律回傳「在任」或空字串（較舊資料沒有這個欄位），兩種都不顯示badge；
// 「狀態不明」是CEC當選名單反查出「MOI/歷屆議員都查無此人」但還沒人工核實
// 原因的候選名單，跟已確認的「已卸任」用不同顏色區分，避免使用者誤以為
// 兩者信心度一樣
function info_departure_status_badge($record) {
    $status = $record->{'現況'} ?? '在任';
    if ($status === '' || $status === '在任') {
        return '';
    }
    $tooltip_parts = array_filter([
        $record->{'卸任日'} ?? '',
        $record->{'卸任原因'} ?? '',
        ($record->{'繼任人姓名'} ?? '') !== '' ? ('繼任：' . $record->{'繼任人姓名'}) : '',
    ]);
    $tooltip = implode('，', $tooltip_parts);
    // 用bg-danger(已卸任)/bg-secondary(狀態不明)，刻意跟職稱badge的bg-warning
    // 區隔開（議長/副議長卸任時兩個badge會同時顯示，顏色相同會分不清楚）
    $class = $status === '狀態不明' ? 'bg-secondary' : 'bg-danger';
    $html = '<span class="badge ' . $class . '"';
    if ($tooltip !== '') {
        $html .= ' title="' . htmlspecialchars($tooltip) . '"';
    }
    $html .= '>' . htmlspecialchars($status) . '</span>';
    return $html;
}

// 遞補/補選當選、已卸任/狀態不明的詳細資訊區塊：上面兩個badge的詳細資訊原本只能靠mouse hover title屬性看到，
// 使用者回饋這樣太不明顯，要求在個人頁簡歷上方直接條列顯示，不需要hover
// 才看得到——這個function回傳的區塊就是給councilor_profile.php放在簡歷
// 之前用的，跟上面兩個badge函式顯示同一份資料，只是呈現方式不同（badge
// 給歷屆紀錄表格裡一行放不下完整文字的地方用，這個區塊給單一議員頁用）
function info_departure_detail_panels($record) {
    $panels = [];

    $election_status = $record->{'當選狀態'} ?? '';
    if (in_array($election_status, ['遞補', '補選當選'], true)) {
        $items = array_filter([
            '原任者' => $record->{'原任者姓名'} ?? '',
            '原任者卸任日期' => $record->{'原任者卸任日'} ?? '',
            '原任者卸任原因' => $record->{'原任者卸任原因'} ?? '',
        ], fn($v) => $v !== '');
        $panels[] = [
            'class' => 'alert-info',
            'title' => htmlspecialchars($election_status),
            'items' => $items,
            'source_url' => $record->{'原任者卸任來源網址'} ?? '',
            'empty_message' => '這一屆是遞補或補選當選，但目前查無原任者的詳細資訊。',
        ];
    }

    $status = $record->{'現況'} ?? '在任';
    if (in_array($status, ['已卸任', '狀態不明'], true)) {
        $items = array_filter([
            '卸任日期' => $record->{'卸任日'} ?? '',
            '卸任原因' => $record->{'卸任原因'} ?? '',
            '繼任人' => $record->{'繼任人姓名'} ?? '',
        ], fn($v) => $v !== '');
        $panels[] = [
            'class' => $status === '狀態不明' ? 'alert-secondary' : 'alert-danger',
            'title' => htmlspecialchars($status),
            'items' => $items,
            'source_url' => $record->{'卸任來源網址'} ?? '',
            'empty_message' => $status === '狀態不明'
                ? '這一屆經比對當選名單後查無在任紀錄，研判中途卸任，但卸任原因與時間尚待人工查證。'
                : '已確認卸任，但目前查無卸任日期/原因等詳細資訊。',
        ];
    }

    if (!$panels) {
        return '';
    }

    $html = '';
    foreach ($panels as $panel) {
        $html .= '<div class="alert ' . $panel['class'] . ' small mb-3">';
        $html .= '<div class="fw-semibold mb-1">' . $panel['title'] . '</div>';
        if ($panel['items']) {
            $html .= '<ul class="mb-0 ps-3">';
            foreach ($panel['items'] as $label => $value) {
                $html .= '<li>' . htmlspecialchars($label) . '：' . htmlspecialchars($value) . '</li>';
            }
            $html .= '</ul>';
        } else {
            $html .= '<div>' . htmlspecialchars($panel['empty_message']) . '</div>';
        }
        if ($panel['source_url'] !== '') {
            $html .= '<div class="mt-1"><a href="' . htmlspecialchars($panel['source_url']) . '" target="_blank" rel="noopener">查看原始來源 ↗</a></div>';
        }
        $html .= '</div>';
    }
    return $html;
}

// 候選人學歷/經歷/政見是否為可用文字：text=公報文字層；text-garbled=文字層是
// 亂碼、缺值=圖片或空白，這兩種不算可用，其餘一律當可用文字。「其餘」目前包含
// cell-image-vision／manifesto-image-vision／page-image-vision 三種 AI 視覺
// 模型辨識來源（分別是：表格裁切後的欄位小圖／政見整欄本身就是一張圖／整頁
// 掃描逐頁辨識），但這裡刻意用「排除法」而不是每種來源各自列舉——這三種都不是
// PDF 文字層，可信度判斷方式一致（見 note 欄位），未來上游如果再新增第四種
// 辨識來源，這裡不用跟著改，不然容易像實際發生過的那樣：新增來源時忘記同步
// 更新這裡的允許清單，導致那批候選人的可用文字被誤判成不可用
function info_candidate_text_ok($source) {
    return $source && $source !== 'text-garbled';
}

// 候選人學歷/經歷/政見欄位的共用渲染：可用文字時顯示文字；有對應的欄位圖片時
// （只有上面說的三種 AI 視覺辨識來源才會有，文字層本身的記錄這個欄位一定是空的，
// 見上游說明)，多顯示一個「查看原圖」切換鈕（跟 .ocr-toggle-btn 的
// click delegation配對，見本檔案下面的 <script>），方便使用者核對辨識文字跟
// 原圖是否一致。$fallback_image_field 只有「政見」會傳（政見圖路徑），沒有可用
// 文字時退回顯示整欄政見圖片，或顯示「無資料」；學歷/經歷沒有這個fallback，
// 沒有可用文字時整段（含標題）都不顯示
function info_candidate_field_html($tag, $label, $c, $field, $fallback_image_field = null) {
    $source = $c->{$field . '來源'} ?? null;
    $text = $c->{$field} ?? null;
    $ocr_image = $c->{'欄位圖片'}->{$field} ?? null;
    // 辨識政見圖得到的文字（例：paddleocr）沒有逐格小圖，原圖就是整張政見圖
    if (!$ocr_image && $fallback_image_field && $source && $source !== 'text') {
        $ocr_image = $c->{$fallback_image_field} ?? null;
    }
    $has_toggle = (bool) $ocr_image;

    if (info_candidate_text_ok($source) && $text) {
        $html = "<div class=\"ocr-field\"><{$tag} class=\"h6 fw-semibold mb-1\">" . htmlspecialchars($label);
        if ($has_toggle) {
            $html .= ' <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 ocr-toggle-btn">查看原圖</button>';
        }
        $html .= "</{$tag}>";
        $html .= '<p class="small ocr-text" style="white-space: pre-wrap;">' . htmlspecialchars($text) . '</p>';
        if ($has_toggle) {
            $html .= '<img class="ocr-image d-none border rounded" style="max-width: 100%; max-height: 240px;" src="' . htmlspecialchars($ocr_image) . '" alt="' . htmlspecialchars($label) . '原圖">';
        }
        return $html . '</div>';
    }

    if (!$fallback_image_field) {
        return '';
    }

    $html = "<{$tag} class=\"h6 fw-semibold mb-1\">" . htmlspecialchars($label) . "</{$tag}>";
    if ($c->{$fallback_image_field} ?? null) {
        $html .= '<img src="' . htmlspecialchars($c->{$fallback_image_field}) . '" alt="' . htmlspecialchars($label) . '" class="img-fluid border rounded">';
    } else {
        $html .= '<p class="small text-body-secondary">（無' . htmlspecialchars($label) . '資料）</p>';
    }
    return $html;
}

// 候選人「來源」欄位（中選會公報官方 PDF 直連網址 + 頁碼，一位候選人資料橫跨多頁時
// 會有多筆）渲染成一串小連結，方便直接跳去原始公報那幾頁核對剖析是否正確。
// #page=N 是瀏覽器內建 PDF 檢視器的慣例寫法（Chrome／Firefox 都支援，其他環境不吃
// 這個 hash 也無害，就是打開檔案第一頁）
function info_candidate_source_links($c) {
    $sources = $c->{'來源'} ?? null;
    if (!$sources || !is_array($sources)) {
        return '';
    }
    $links = [];
    foreach ($sources as $s) {
        $url = $s->{'官方網址'} ?? null;
        if (!$url) continue;
        $page = $s->{'檔案頁碼'} ?? null;
        $label = $page ? "第{$page}頁" : '原始公報';
        $href = $url . ($page ? '#page=' . urlencode($page) : '');
        $links[] = '<a href="' . htmlspecialchars($href) . '" target="_blank" rel="noopener">' . htmlspecialchars($label) . '</a>';
    }
    if (!$links) {
        return '';
    }
    return '<p class="small text-body-secondary mb-2">資料來源（原始公報）：' . implode('、', $links) . '</p>';
}
?>
<script>
// 候選人學歷/經歷/政見「查看原圖」切換鈕共用邏輯（見 info_candidate_field_html()）：
// 用 event delegation 掛在 document 上，不管按鈕是從哪個 partial（candidate.php／
// councilor_elections.php）渲染出來的都能生效，不用每個 partial 各自重複寫一份
document.addEventListener('click', function (e) {
  var btn = e.target.closest('.ocr-toggle-btn');
  if (!btn) return;
  var wrap = btn.closest('.ocr-field');
  var text = wrap.querySelector('.ocr-text');
  var img = wrap.querySelector('.ocr-image');
  var showingImage = !img.classList.contains('d-none');
  text.classList.toggle('d-none');
  img.classList.toggle('d-none');
  btn.textContent = showingImage ? '查看原圖' : '查看文字';
});
</script>
<main>
  <div class="container" style="max-width: 1100px;">

    <?php if (!empty($this->is_search)): ?>
    <?= $this->partial('info/search', $this) ?>
    <?php elseif (!empty($this->is_councilor_profile)): ?>
    <?= $this->partial('info/councilor', $this) ?>
    <?php elseif (!empty($this->is_candidate_profile)): ?>
    <?= $this->partial('info/candidate', $this) ?>
    <?php elseif (!empty($this->is_election_guide)): ?>
    <?= $this->partial('info/election', $this) ?>
    <?php else: ?>

    <form action="/info/search" method="get" class="pt-3 pb-1">
      <input type="hidden" name="tab" value="transcript">
      <div class="input-group">
        <span class="input-group-text">🔍</span>
        <input type="text" name="q" class="form-control" placeholder="搜尋逐字稿關鍵字…">
        <button class="btn btn-outline-primary" type="submit">搜尋逐字稿</button>
      </div>
    </form>

    <?php if ($this->cc_code === 'all'): ?>

    <div class="pt-4 pb-3">
      <h1 class="h3 fw-semibold mb-1">🏛 全國議會資訊</h1>
      <p class="text-body-secondary mb-4">各議會目前的屆期、議長、議員人數與最近會期概況，點進議會名稱看更多資料。</p>

      <?php
        $overviews_by_code = [];
        foreach (($this->overviews ?? []) as $o) {
            $overviews_by_code[$o->{'代碼'}] = $o;
        }
      ?>

      <?php foreach (CouncilHelper::getRegions() as $region_name => $region_codes): ?>
      <h2 class="h5 fw-semibold mb-3"><?= htmlspecialchars($region_name) ?></h2>
      <div class="row g-3 mb-4">
        <?php foreach ($region_codes as $code): ?>
        <?php
          $o = $overviews_by_code[$code] ?? null;
          if (!$o) continue;
          $postfix = getenv('CCAPI_DOMAIN_POSTFIX') ?: '.cc.govapi.tw';
          $council_url = 'https://' . $o->{'代碼'} . $postfix . '/info';
          $session = $o->{'會期'} ?? null;
          $status = $session->{'狀態'} ?? 'none';
        ?>
        <div class="col-md-6 col-lg-4">
          <div class="card h-100 shadow-sm">
            <div class="card-body">
              <h5 class="card-title mb-1">
                <a href="<?= htmlspecialchars($council_url) ?>" class="text-decoration-none"><?= htmlspecialchars($o->{'議會名稱'}) ?></a>
              </h5>
              <p class="text-body-secondary small mb-2">
                <?= $o->{'屆次'} ? htmlspecialchars(CCAPI_Council::termLabel($o->{'代碼'}, (int)$o->{'屆次'}, true)) : '無屆期資料' ?>
              </p>
              <ul class="list-unstyled small mb-3">
                <li>👤 <?= htmlspecialchars(CCAPI_Council::localize('議長', $code)) ?>：<?= htmlspecialchars($o->{'議長姓名'} ?? '—') ?></li>
                <?php // 現存議會本屆有人卸任（遞補、辭職等）才拆成現任／非現任；已廢除的議會整屆都已結束，不拆 ?>
                <?php if (($o->{'現存'} ?? false) && isset($o->{'現任人數'}) && (int)$o->{'現任人數'} !== (int)$o->{'議員人數'}): ?>
                <li>🪑 <?= htmlspecialchars(CCAPI_Council::localize('議員', $code)) ?>人數 現任：<?= (int)$o->{'現任人數'} ?> 非現任：<?= (int)$o->{'議員人數'} - (int)$o->{'現任人數'} ?></li>
                <?php else: ?>
                <li>🪑 <?= htmlspecialchars(CCAPI_Council::localize('議員', $code)) ?>人數：<?= is_null($o->{'議員人數'} ?? null) ? '—' : (int)$o->{'議員人數'} . ' 位' ?></li>
                <?php endif; ?>
              </ul>
              <div class="small">
                <span class="status-dot <?= $status ?>"></span>
                <?php if ($status === 'ongoing' || $status === 'ended'): ?>
                  最新會期：<?= htmlspecialchars(info_strip_term_prefix($session->{'會期名稱'} ?? '')) ?>
                  <?php if ($session->{'開始日期'} ?? null): ?>
                  <span class="text-body-secondary">
                    （<?= htmlspecialchars($session->{'開始日期'}) ?> ~ <?= $status === 'ongoing' ? '進行中' : htmlspecialchars($session->{'結束日期'} ?? '') ?>）
                  </span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-body-secondary">目前無會期資料</span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <?php else: ?>
    <?= $this->partial('info/detail', $this) ?>
    <?php endif; ?>

    <?php endif; ?>

    <?php if (CCAPI::hasLog()): ?>
    <div class="card shadow-sm my-4">
      <div class="card-body">
        <?php
        // 「複製給 AI 的提示詞」：把本頁用到的 API 和用途包成一段 prompt，貼給代理型 AI 接著做資料分析
        $api_logs = CCAPI::getLogs();
        // 第三個元素是外部服務（CCAPI::externalQuery()，例：pcc-api）的使用說明網址，CCAPI 自己的呼叫沒有
        $ccapi_logs = array_values(array_filter($api_logs, fn($l) => !isset($l[2])));
        $external_skills = array_unique(array_filter(array_map(fn($l) => $l[2] ?? null, $api_logs)));
        $api_base = preg_replace('#^(https://[^/]+).*$#', '$1', $ccapi_logs[0][0] ?? '');
        $page_url = 'https://' . ($_SERVER['HTTP_HOST'] ?? '') . urldecode(preg_replace('/[?&]x=\d+$/', '', $_SERVER['REQUEST_URI'] ?? ''));
        $uses_candidate = (bool) array_filter($api_logs, fn($l) => preg_match('#/api/candidates?[/?]#', $l[0]));
        $prompt = "我正在看「" . ($og_title ?? '') . "」這個網頁：\n{$page_url}\n\n"
            . "這頁的資料來自地方議會開放 API（CCAPI）" . ($external_skills ? "與歐噴其他開放資料 API" : '') . "，請你直接呼叫下面這些 API 取得同樣的資料，幫我做進一步的分析。\n\n"
            . "## 這頁用到的 API\n"
            . implode('', array_map(fn($l) => "- {$l[1]}：" . urldecode($l[0]) . "\n", $api_logs))
            . "\n## 使用方式\n"
            . "- 呼叫前請先讀 {$api_base}/skill.md（API 使用說明：篩選、分頁、欄位）和 {$api_base}/knowledge.md（資料的背景知識，例如「議員」「議會」在這裡的精確意思）。欄位定義與可用的篩選條件見 {$api_base}/swagger。\n"
            . "- 回應是 JSON，有 total、total_page、page、limit；資料多時用 page 參數分頁抓完，可以用 output_fields 只取需要的欄位，也可以改用其他篩選欄位查更多資料。\n"
            . "- 不需要 token 也能呼叫，但匿名請求有流量限制，請控制呼叫頻率；不要抓 HTML 網頁，直接呼叫 API。\n"
            . implode('', array_map(fn($u) => "- " . preg_replace('#^https://([^/]+).*$#', '$1', $u) . " 的 API 不是 CCAPI，呼叫前請先讀它自己的使用說明 {$u}。\n", $external_skills))
            . ($uses_candidate ? "\n## 候選人資料的限制\n"
                . "- 選舉公報（學歷、經歷、政見、相片）只回溯到民國 98 年，更早的選舉多半只有得票資料。\n"
                . "- 「學歷來源」「經歷來源」「政見來源」是 paddleocr、cell-image-vision、manifesto-image-vision、page-image-vision 的，是從公報圖片辨識出來的文字，可能有錯字；text-garbled 是亂碼，不能當文字用；沒有來源欄位代表那一欄是圖片或空白（政見圖見「政見圖路徑」）。\n"
                . "- 選舉代碼 ELC- 開頭是正式選舉，BEL- 開頭是補選。「登記階段」為 true 的是還在登記階段的參選人，還沒有號次、學經歷與政見。\n"
                . "- 同一個人跨次選舉用「人物代碼」串連。\n" : '')
            . "\n## 回答時\n"
            . "- 結論請附上你用到的 API 網址，方便我回頭核對。\n"
            . "- 資料不足以下結論的地方請直接說明，不要用一般知識補。\n"
            . "\n我想分析的是：";
        ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <h2 class="h6 fw-semibold mb-0">本頁使用 API</h2>
          <button type="button" class="btn btn-sm btn-outline-primary py-0" id="copy-ai-prompt">📋 複製給 AI 的提示詞</button>
          <button type="button" class="btn btn-sm btn-link py-0" data-bs-toggle="collapse" data-bs-target="#ai-prompt-preview" aria-expanded="false">預覽</button>
        </div>
        <ul class="small mb-0 ps-3">
          <?php foreach ($api_logs as $log): ?>
          <li><a href="<?= htmlspecialchars($log[0]) ?>" target="_blank"><?= htmlspecialchars($log[1]) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <div class="collapse mt-2" id="ai-prompt-preview">
          <p class="small text-body-secondary mb-1">把這段提示詞貼給 ChatGPT、Claude 等能上網呼叫 API 的 AI，在最後補上你想分析的問題。</p>
          <pre class="small border rounded p-2 bg-body-tertiary mb-0" style="white-space: pre-wrap; max-height: 360px; overflow:auto;" id="ai-prompt-text"><?= htmlspecialchars($prompt) ?></pre>
        </div>
        <script>
        document.getElementById('copy-ai-prompt').addEventListener('click', function () {
          var btn = this, text = document.getElementById('ai-prompt-text').textContent;
          var done = function () { btn.textContent = '✅ 已複製'; setTimeout(function () { btn.textContent = '📋 複製給 AI 的提示詞'; }, 2000); };
          if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
          } else {
            var ta = document.createElement('textarea');
            ta.value = text; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove(); done();
          }
        });
        </script>
      </div>
    </div>
    <?php endif; ?>

  </div>
</main>
</body>
</html>
