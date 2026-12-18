<!DOCTYPE html>
<html lang="zh-tw">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+TC:wght@100..900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" integrity="sha512-jnSuA4Ss2PkkikSOLtYs8BlYIeeIK1h99ty4YfvRPAlzr377vr3CXDb7sb7eEEBYjDtcYj+AjBH3FLv5uSJuXg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js" integrity="sha512-7Pi/otdlbbCR+LnW+F7PwFcSDJOuUJB3OxtEHbg4vSMvzvJjde4Po1v4BR9Gdc9aXNUNFVUY+SK51wWT8WF0Gg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <title>使用 AI MCP — CCAPI 地方議會開放 API</title>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="cc.govapi.tw">
  <meta property="og:title" content="使用 AI MCP 查地方議會">
  <meta property="og:description" content="把歐噴資料庫接進你的 AI，直接用問的查各縣市議會的議員、會議發言、議案、行政機關與選舉。">
  <meta property="og:url" content="https://all.cc.govapi.tw/about/mcp">
  <meta name="twitter:card" content="summary">
  <meta name="description" content="把歐噴資料庫接進你的 AI，直接用問的查各縣市議會的議員、會議發言、議案、行政機關與選舉。">
  <style>
    body { font-family: 'Noto Sans TC', sans-serif; }
    .mcp-tips li { margin-bottom: .6rem; }
  </style>
</head>
<body class="bg-light">
<?php
  $active = 'mcp';
  $cc_code = $this->cc_code;
  $council_name = $this->council_name;
  include(__DIR__ . '/../nav/top.php');
?>

<main>
  <div class="container" style="max-width: 760px;">

    <div class="pt-4 pb-2 mb-4">
      <h1 class="h3 fw-semibold mb-1">🤖 使用 AI MCP</h1>
      <p class="text-body-secondary mb-0">把歐噴資料庫接進你的 AI，直接用問的查各縣市議會的議員、會議發言、議案、行政機關與選舉。</p>
    </div>

    <section class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h5 fw-semibold mb-3">1. 先安裝歐噴資料庫 MCP</h2>
        <p>MCP 是讓 AI 工具連上外部資料的方式。本站的議員、會議逐字稿、議案、行政機關、候選人資料，都來自歐噴資料庫的地方議會 API；在 Claude、ChatGPT、Gemini 或 Claude Code、Cursor 等工具裝好歐噴資料庫 MCP，AI 就能直接查同一份資料。</p>
        <p>安裝步驟依你用的工具不同，請照歐噴資料庫的串接指引操作：用歐噴帳號授權一次，不用處理 Token。</p>
        <p class="mb-0"><a class="btn btn-primary" href="https://data.openfun.tw/mcp" target="_blank" rel="noopener">到歐噴資料庫 MCP 串接指引 ↗</a></p>
      </div>
    </section>

    <section class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h5 fw-semibold mb-3">2. 裝好之後，可以這樣用</h2>
        <ul class="mcp-tips mb-0">
          <li><strong>認識一位議員</strong>：「高雄市議員黃捷的經歷，以及她歷屆參選的紀錄」。AI 會附上本站的議員頁，可以點進來看發言與提案。</li>
          <li><strong>找誰談過某個議題</strong>：「最近一年哪些縣市議員在議會談過社會住宅？誰談最多？」可以請 AI 多用幾種說法一起找（社會住宅、社宅、公共住宅），比較不會漏。</li>
          <li><strong>整理一場會議</strong>：從本站會議頁網址複製會議代碼（例如 <code>tpe-fc22f37e64</code>），問 AI「幫我整理這場會議的重點，誰問了什麼、官員怎麼回答」。</li>
          <li><strong>看議案</strong>：「各縣市議會有哪些跟公共托育有關的議案？哪個議會最多？挑兩件說明議決結果」。</li>
          <li><strong>看官員答詢</strong>：「臺北市議會這一屆，市府哪些局處被質詢、答詢最多次？」</li>
          <li><strong>查選舉與候選人</strong>：「115 年臺南市議員第一選區有哪些候選人？誰當選、各得幾票？」縣市長、鄉鎮市長、村里長選舉也可以查。</li>
          <li><strong>跟其他資料一起看</strong>：本站也收錄立法委員，可以問「這位立法委員以前當過哪裡的議員？」；歐噴資料庫還有立法院會議、法律、預算等資料，可以請 AI 對照，例如「這位議員常質詢的局處，今年預算編了多少？」。</li>
        </ul>
      </div>
    </section>

    <section class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h5 fw-semibold mb-3">使用前請知道</h2>
        <ul class="mcp-tips mb-0">
          <li>AI 的整理可能遺漏或說錯，重要內容請回本站看逐字稿、議案原文，或點連結看議會網站上的原始檔案。</li>
          <li>各議會公開的資料不一樣：有些議會沒有逐字稿、只有會議紀錄摘要，收錄的年份也不同，查不到不代表沒有發生。可以在本站各議會頁面的資料完整度確認收錄範圍。</li>
          <li>「誰談最多」這類統計是 AI 依關鍵字算出來的近似值：關鍵字可能對到機關或計畫名稱，同一段發言也可能被切成好幾則。</li>
          <li>MCP 只能查資料，不會修改任何資料；查詢次數受你的歐噴帳號額度限制。</li>
        </ul>
      </div>
    </section>

    <footer class="py-4 border-top text-center text-body-secondary">
      <p class="small">&copy; <?= date('Y') ?> CCAPI — 由 <a href="https://openfun.tw" target="_blank">歐噴有限公司</a> 開發</p>
    </footer>

  </div>
</main>
</body>
</html>
