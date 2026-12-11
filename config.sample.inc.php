<?php

putenv('ELASTIC_PASSWORD=');          // ES 密碼（必填）
putenv('ELASTIC_URL=');               // ES URL（必填）
putenv('ELASTIC_USER=');              // ES 使用者（必填）
putenv('ELASTIC_PREFIX=ccv1_');       // index 前綴，例如 ccv1_councilor
putenv('CCAPI_DOMAIN_POSTFIX=.cc.govapi.tw');  // 子網域後綴
// 正式站務必設定：MiniEngine::defaultErrorHandler() 靠這個判斷要不要隱藏錯誤細節。
// 沒設定時，路由找不到 controller（例如打到已移除的舊版無 /api/ 前綴路徑）或其他例外
// 會回傳 200/完整檔案路徑＋stack trace（開發時方便除錯，正式站會洩漏伺服器路徑），
// 設定後才會改成乾淨的 404 / 500，不外洩任何細節
putenv('ENV=production');
// /info、/viewer 頁面渲染時對自己 API 發出的內部請求（CCAPI::apiQuery()）用的
// token，繞過 nginx gateway 對匿名流量的 rate limit（見 CCAPI.php 說明）；
// 只有伺服器內部呼叫會帶，不會透過任何頁面/log 外流給瀏覽器端
putenv('CCAPI_TOKEN=');

// 向量（embedding）index，只有跑 scripts/build-vectors.php 的主機需要，網站本身不用（見 libraries/VectorIndex.php）
putenv('VEC_ELASTIC_URL=');           // 向量 index 所在的 ES URL（可以跟 ELASTIC_URL 不同台）
putenv('VEC_ELASTIC_USER=');          // 要有 VEC_ELASTIC_PREFIX 開頭 index 的寫入與建立權限
putenv('VEC_ELASTIC_PASSWORD=');
putenv('VEC_ELASTIC_PREFIX=cc-vec_'); // index 前綴，例如 cc-vec_bill-bge-m3-v1，alias cc-vec_bill
putenv('VEC_EMBED_URLS=http://localhost:11434');  // 相容 ollama /api/embed 的服務（要有 bge-m3），多台用逗號分隔
putenv('VEC_EMBED_API_KEY=');         // embedding 服務需要的話放這裡（Authorization: Bearer），不需要就留空
putenv('VEC_STORE_DIR=');             // 本地向量備份（SQLite）放哪，預設 {project}/.import-state
putenv('IMPORT_VEC_MEET_NOTE_SQLITE=');  // 會議紀錄摘要算好的向量檔（SQLite，表 units），scripts/import-vectors.php 匯入

// 匯入資料來源路徑（可指定絕對路徑，供不同主機使用）
putenv('IMPORT_COUNCIL_CSV=');        // 議會.csv 路徑，預設 {project}/議會.csv
putenv('IMPORT_TERM_CSV=');           // 屆.csv 路徑，預設 {project}/屆.csv
putenv('IMPORT_COUNCILOR_JSONL=');    // 議員.jsonl 路徑，預設 {project}/議員.jsonl
putenv('IMPORT_SESSION_CSV=');        // 會期.csv 路徑，預設 {project}/會期.csv
putenv('IMPORT_LY_TERM_CSV=');        // 立法院 屆.csv 路徑（import-ly-term-session.php）
putenv('IMPORT_LY_SESSION_CSV=');     // 立法院 會期.csv 路徑（import-ly-term-session.php）
putenv('IMPORT_LY_COUNCILOR_JSONL='); // 立法院歷屆委員 JSONL 路徑（import-ly-councilor.php）
putenv('IMPORT_LY_CANDIDATE_VOTE_CSV=');  // 中選會候選人得票數 vote.csv 路徑（import-ly-candidate.php）
putenv('IMPORT_LY_PARTY_VOTES_CSV=');     // 中選會不分區政黨得票數 CSV 路徑（import-ly-candidate.php）
putenv('IMPORT_LY_PARTY_MANIFESTO_JSONL='); // 不分區公報政黨政見 JSONL 路徑（import-ly-candidate.php）
putenv('IMPORT_LY_COMMITTEE_CSV=');      // 立法院開放資料委員會 CSV 路徑（import-ly-committee.php）
putenv('IMPORT_LY_MEET_DIR=');           // 立法院會議資料目錄，每場一個 JSON（import-ly-meet.php）
putenv('IMPORT_COMMITTEE_CSV=');      // 委員會 data.csv 路徑，預設 {project}/data.csv
putenv('IMPORT_AGENCY_ORG_DIR=');       // 各縣市政府組織架構目錄（每縣市一個 JSON，import-agency.php）
putenv('IMPORT_AGENCY_UNITS_JSONL=');   // 政府機關代碼階層 JSONL（import-agency.php）
putenv('IMPORT_SITTING_CSV=');        // 場次.csv 路徑，預設 {project}/場次.csv
putenv('IMPORT_BILL_JSONL=');         // 議案.jsonl 路徑，預設 {project}/議案.jsonl
putenv('IMPORT_MEET_CSV=');           // meet.csv 路徑，預設 {project}/meet.csv
putenv('IMPORT_MEET_NOTE_CSV=');      // meet_notes.csv 路徑，預設 {project}/meet_notes.csv
putenv('IMPORT_MEET_VIDEO_JSONL=');  // meet_videos.jsonl 路徑（會議錄影，已對應會議代碼）
putenv('IMPORT_MEET_TRANSCRIPT_CSV=');// meet_transcripts.csv 路徑，預設
                                       // {project}/meet_transcripts.csv
putenv('IMPORT_MEET_TRANSCRIPT_DIR=');// 各議會一份 {議會代碼}.csv 的資料夾，有設時優先於 IMPORT_MEET_TRANSCRIPT_CSV
putenv('IMPORT_CANDIDATE_JSONL=');    // bulletin.jsonl 路徑，預設 {project}/bulletin.jsonl
putenv('IMPORT_CANDIDATE_VILLAGE_JSONL=');  // 村里長選舉公報萃取結果 jsonl 路徑（import-village-candidate.php，選填，可用逗號列多個）
putenv('IMPORT_CANDIDATE_TOWNSHIP_JSONL=');  // 鄉鎮市長、代表選舉公報萃取結果 jsonl 路徑（import-township-candidate.php，選填，可用逗號列多個）
putenv('IMPORT_CANDIDATE_MANIFESTO_SUPPLEMENT_JSONL=');  // 政見圖 OCR 補充檔 jsonl（import-candidate.php，選填；只補政見不是可用文字的候選人）
putenv('IMPORT_REGISTRATION_CANDIDATE_JSONL=');  // 即將舉行選舉的登記參選人名冊 jsonl（import-registration-candidate.php，選舉指南用）
putenv('IMPORT_CANDIDATE_VOTES_JSONL=');// 得票數.jsonl 路徑（已篩選縣市/直轄市議員、
                                       // 縣市層級得票數的子集），預設 {project}/得票數.jsonl
putenv('IMPORT_CANDIDATE_PERSON_JSONL=');// 人物代碼.jsonl 路徑（候選人代碼→人物代碼
                                       // 對照表子集），預設 {project}/人物代碼.jsonl
putenv('IMPORT_CANDIDATE_ELECTED_JSONL=');// 當選註記.jsonl 路徑（候選人代碼→中選會
                                       // 當選註記對照表子集），預設 {project}/當選註記.jsonl

// 以下三個是「得票數.jsonl／人物代碼.jsonl／當選註記.jsonl」對照表子集的原始來源
// （scripts/prepare-candidate-lookups.php 讀這三個、重新產生上面三個子集），
// 只有要重新產生對照表子集時才需要設定，平常匯入候選人資料不會用到
putenv('IMPORT_CANDIDATE_PERSON_SOURCE_JSONL=');  // person.jsonl（人物代碼原始來源，39MB）
putenv('IMPORT_CANDIDATE_ELECTED_SOURCE_CSV=');   // cand.csv（當選註記原始來源）
putenv('IMPORT_CANDIDATE_VOTES_SOURCE_JSONL=');   // 候選人得票數原始來源（1.7GB）
putenv('VERIFY_TOKEN_SECRET='); // portal verify_token 的 secret，設了才採用 portal MCP 轉送的呼叫端 IP
