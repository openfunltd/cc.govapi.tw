<?php

class SwaggerController extends MiniEngine_Controller
{
    public function indexAction()
    {
        header('Content-Type: text/yaml');
        echo $this->generate();
        return $this->noview();
    }

    public function uiAction()
    {
        //
    }

    /**
     * skill.md 拆成主檔＋主題子文件 skill-{topic}.md（主檔只放共用規則與索引，避免超過 MCP 單次 50KB）。
     * types 空陣列＝語意搜尋那份。子文件最多 6 份。
     */
    const SKILL_DOCS = [
        'councilors' => [
            'title' => '議員、候選人與財產申報',
            'types' => ['Councilor', 'Term', 'Candidate', 'Declaration'],
            'question' => '某議員是誰、哪一屆、現況、參選與得票、政見、財產申報',
            'examples' => [
                ['台北市議會第14屆議員名單（姓名、黨籍、選區、現況）', 'https://tpe{postfix}/api/councilors?屆次=14&limit=100&output_fields=姓名&output_fields=黨籍&output_fields=選舉區號&output_fields=現況&output_fields=人物代碼'],
                ['某人歷次參選紀錄（人物代碼從 councilors 取得）', 'https://all{postfix}/api/candidates?人物代碼={人物代碼}&limit=20&output_fields=年份&output_fields=選舉名稱&output_fields=選區別&output_fields=得票數&output_fields=當選'],
            ],
        ],
        'meetings' => [
            'title' => '會期、場次與會議',
            'types' => ['Session', 'Sitting', 'Meet', 'MeetNote', 'MeetTranscript', 'MeetVideo'],
            'question' => '某場會議講了什麼、誰發言、官員答詢次數、會議影片',
            'examples' => [
                ['台北市議會第14屆，各機關在議會被質詢、答詢的發言句數（只要統計；機關代碼對到名稱見 skill-bills.md 的行政機關）', 'https://tpe{postfix}/api/meet_transcripts?limit=0&屆=14&對應代碼類型=機關&agg=對應代碼&agg_size=500'],
                ['某一場會議的逐字稿，依發言順序分頁讀', 'https://tpe{postfix}/api/meet_transcripts?會議代碼={會議代碼}&sort=順序<&limit=30&output_fields=姓名&output_fields=職稱&output_fields=發言內容'],
            ],
        ],
        'bills' => [
            'title' => '議案、委員會與行政機關',
            'types' => ['Bill', 'Committee', 'Agency'],
            'question' => '議員提案、議決結果、委員會職掌、縣市政府機關與首長',
            'examples' => [
                ['全文搜尋議案，依類別分群統計，同時列出最相關的 10 筆案由', 'https://all{postfix}/api/bills?q=公共托育&agg=類別&limit=10&output_fields=代碼&output_fields=議會代碼&output_fields=案由'],
                ['台北市議會監督的行政機關，依縣市政府網站上的順序', 'https://tpe{postfix}/api/agencies?limit=200&sort=排序<&output_fields=代碼&output_fields=名稱&output_fields=分類&output_fields=機關代碼'],
            ],
        ],
        'councils' => [
            'title' => '議會、現況與資料完整度',
            'types' => ['Council', 'Overview', 'Completeness'],
            'question' => '有哪些議會（含已廢除）、各議會目前屆期與議長、各議會收錄了哪些資料',
            'examples' => [
                ['已改制、廢除的議會代碼', 'https://all{postfix}/api/councils?現存=false&output_fields=代碼&output_fields=議會名稱&limit=50'],
            ],
        ],
        'vector' => [
            'title' => '語意搜尋（向量索引）',
            'types' => [],
            'question' => '找意思相近、關鍵字比對不到的質詢／議案（不能透過 MCP）',
        ],
    ];

    const SKILL_TYPE_SUMMARY = [
        'Councilor' => '各屆議員（含立法委員）名單、黨籍、選區、現況',
        'Term' => '各議會的屆期與任期',
        'Candidate' => '各種選舉的候選人、得票、當選、學經歷與政見',
        'Declaration' => '公職人員財產申報',
        'Session' => '會期（定期會、臨時會）',
        'Sitting' => '場次（某天上午／下午的大會或審查會）',
        'Meet' => '一場會議與它有哪些內容（速記、逐字稿、錄影）',
        'MeetNote' => '會議紀錄摘要',
        'MeetTranscript' => '逐句發言逐字稿',
        'MeetVideo' => '會議錄影',
        'Bill' => '議案：案由、提案人、議決、處理進度',
        'Committee' => '委員會與職掌',
        'Agency' => '議會監督的行政機關與首長',
        'Council' => '議會基本資料（含已廢除）',
        'Overview' => '各議會現況快照（屆期、議長、人數、最近會期）',
        'Completeness' => '各議會各類資料的收錄完整度',
    ];

    public function skillDocAction($topic = '')
    {
        $md = $this->generateSkillDocMd((string) $topic);
        if (is_null($md)) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            echo "找不到子文件 skill-{$topic}.md\n";
            return $this->noview();
        }
        header('Content-Type: text/markdown; charset=utf-8');
        echo $md;
        return $this->noview();
    }

    public function skillAction()
    {
        header('Content-Type: text/markdown; charset=utf-8');
        echo $this->generateSkillMd();
        return $this->noview();
    }

    protected function pascal2Underscore(string $pascal): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $pascal));
    }

    protected function underscore2Pascal(string $underscore): string
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $underscore)));
    }

    protected function getEndPointPath(string $entity, string $class_name, string $endpoint_type, ?string $relation_name = null): string
    {
        // 複數：子音+y → ies（agency → agencies）、s/x 結尾 → es（completeness → completenesses），
        // 跟 CCAPI_Helper::getApiType() 認得的寫法一致
        $singular = $this->pascal2Underscore($entity);
        if (preg_match('/[^aeiou]y$/', $singular)) {
            $resource = substr($singular, 0, -1) . 'ies';
        } elseif (preg_match('/(s|x)$/', $singular)) {
            $resource = $singular . 'es';
        } else {
            $resource = $singular . 's';
        }
        $id_fields = array_column($class_name::getIdFieldsInfo(), 'path_name');
        $id_fields_string = implode('/', array_map(fn($field) => '{' . $field . '}', $id_fields));
        switch ($endpoint_type) {
        case 'list':
            return "/api/{$resource}";
        case 'item':
            return "/api/{$resource}/{$id_fields_string}";
        case 'relation':
            return "/api/{$resource}/{$id_fields_string}/{$relation_name}";
        }
    }

    protected function getOperationId(string $entity, string $endpoint_type, ?string $relation_name = null): string
    {
        switch ($endpoint_type) {
        case 'list':
            return "list{$entity}s";
        case 'item':
            return "get{$entity}";
        case 'relation':
            return "get{$entity}" . $this->underscore2Pascal($relation_name);
        }
    }

    protected function getEndpointSummary(string $type_subject, string $endpoint_type): string
    {
        switch ($endpoint_type) {
        case 'list':
            return "取得{$type_subject}列表";
        case 'item':
            return "取得特定{$type_subject}資訊";
        }
    }

    protected function getFilterParameters(string $class_name): array
    {
        $parameters = [];
        foreach ($class_name::getFilterFieldsInfo() as $field => $info) {
            $param = [
                'name' => $field,
                'in' => 'query',
                'description' => $info['description'],
                'required' => false,
                'schema' => [
                    'type' => $info['type'],
                ],
            ];
            if (!empty($info['enum'])) {
                $param['schema']['enum'] = $info['enum'];
            }
            $parameters[] = $param;
        }
        $parameters[] = [
            'name' => 'agg',
            'in' => 'query',
            'description' => '統計欄位（可用欄位：' . implode('、', array_keys($class_name::getFilterFieldsInfo())) . '）',
            'required' => false,
            'schema' => ['type' => 'string'],
        ];
        $parameters[] = [
            'name' => 'sort',
            'in' => 'query',
            'description' => '排序欄位，欄位名後加 > 為降冪、< 為升冪',
            'required' => false,
            'schema' => ['type' => 'string'],
        ];
        $parameters[] = [
            'name' => 'q',
            'in' => 'query',
            'description' => '全文搜尋關鍵字',
            'required' => false,
            'schema' => ['type' => 'string'],
        ];
        $parameters[] = [
            'name' => 'page',
            'in' => 'query',
            'description' => '頁數',
            'required' => false,
            'schema' => ['type' => 'integer'],
            'example' => 1,
        ];
        $parameters[] = [
            'name' => 'limit',
            'in' => 'query',
            'description' => '每頁筆數',
            'required' => false,
            'schema' => ['type' => 'integer'],
            'example' => 20,
        ];
        return $parameters;
    }

    protected function getOutputFieldsParameters(string $class_name): array
    {
        return [[
            'name' => 'output_fields',
            'in' => 'query',
            'description' => '輸出欄位',
            'required' => false,
            'schema' => ['type' => 'array', 'items' => ['type' => 'string']],
            'example' => array_keys($class_name::getIdFieldsInfo()),
        ]];
    }

    protected function getIdParameters(string $class_name): array
    {
        $parameters = [];
        foreach ($class_name::getIdFieldsInfo() as $name => $info) {
            $parameters[] = [
                'name' => $info['path_name'],
                'description' => $name,
                'in' => 'path',
                'required' => true,
                'schema' => ['type' => $info['type']],
                'example' => $info['example'],
            ];
        }
        return $parameters;
    }

    protected function getParameters(string $class_name, string $endpoint_type, ?string $relation_type = null): array
    {
        switch ($endpoint_type) {
        case 'list':
            return array_merge(
                $this->getFilterParameters($class_name),
                $this->getOutputFieldsParameters($class_name),
            );
        case 'item':
            return $this->getIdParameters($class_name);
        case 'relation':
            $relation_entity = $this->underscore2Pascal($relation_type);
            $relation_class_name = $this->getClassNameByEntity($relation_entity);
            if (class_exists($relation_class_name)) {
                return array_merge(
                    $this->getIdParameters($class_name),
                    $this->getFilterParameters($relation_class_name),
                    $this->getOutputFieldsParameters($class_name),
                );
            } else {
                return $this->getIdParameters($class_name);
            }
        }
    }

    protected function getResponses(string $subject, ?string $schema_ref = null): stdClass
    {
        $response_200 = [
            'description' => sprintf('%s資料', $subject),
        ];
        if ($schema_ref) {
            $response_200['content'] = [
                'application/json' => [
                    'schema' => ['$ref' => $schema_ref],
                ],
            ];
        }
        return (object)[
            '200' => $response_200,
            '404' => [
                'description' => sprintf('找不到%s資料', $subject),
                'content' => [
                    'application/json' => [
                        'schema' => ['$ref' => '#/components/schemas/Error'],
                    ],
                ],
            ],
        ];
    }

    protected function getClassNameByEntity(string $entity): string
    {
        return 'CCAPI_Type_' . $entity;
    }

    protected function generatePathsFromFile(string $file): array
    {
        $paths = [];
        $entity = basename($file, '.php');
        $class_name = $this->getClassNameByEntity($entity);
        if (!class_exists($class_name)) {
            return [];
        }
        $endpoint_types = $class_name::getEndpointTypes();
        if (empty($endpoint_types)) {
            return [];
        }
        $group = $entity;

        foreach ($endpoint_types as $endpoint_type) {
            $base_path = $this->getEndPointPath($entity, $class_name, $endpoint_type);
            $paths[$base_path] = [
                'get' => [
                    'tags' => [$group],
                    'summary' => $this->getEndpointSummary($class_name::getTypeSubject(), $endpoint_type),
                    'operationId' => $this->getOperationId($entity, $endpoint_type),
                    'parameters' => $this->getParameters($class_name, $endpoint_type),
                    'responses' => $this->getResponses($class_name::getTypeSubject(), $this->getSchemaRef($entity, $endpoint_type)),
                ],
            ];
        }

        foreach ($class_name::getRelations() as $relation_name => $info) {
            $base_path = $this->getEndPointPath($entity, $class_name, 'relation', $relation_name);
            $paths[$base_path] = [
                'get' => [
                    'tags' => [$group],
                    'summary' => $this->getEndpointSummary($info['subject'], 'list'),
                    'operationId' => $this->getOperationId($entity, 'relation', $relation_name),
                    'parameters' => $this->getParameters($class_name, 'relation', $info['type']),
                    'responses' => $this->getResponses($info['subject'] ?? '', $this->getSchemaRef($info['type'], 'relation')),
                ],
            ];
        }

        return $paths;
    }

    protected function getSchemaRef(string $entity, string $endpoint_type): ?string
    {
        $class_name = $this->getClassNameByEntity($entity);
        switch ($endpoint_type) {
        case 'item':
            if (!empty($class_name::getItemProperties())) {
                return "#/components/schemas/{$entity}";
            }
            break;
        case 'list':
            if (!empty($class_name::getEntryProperties())) {
                return "#/components/schemas/{$entity}List";
            }
            break;
        }
        return null;
    }

    protected function generateSchemasFromFile(string $file): array
    {
        $entity = basename($file, '.php');
        $class_name = $this->getClassNameByEntity($entity);
        if (!class_exists($class_name)) {
            return [];
        }
        $schemas = [];

        if (!empty($class_name::getItemProperties())) {
            $schemas[$entity] = [
                'type' => 'object',
                'properties' => $class_name::getItemProperties(),
            ];
        }

        if (!empty($class_name::getEntryProperties())) {
            $items_key = sprintf('%ss', strtolower($entity));
            $schemas["{$entity}List"] = [
                'type' => 'object',
                'properties' => [
                    'total'        => ['type' => 'integer'],
                    'total_pages'  => ['type' => 'integer'],
                    'page'         => ['type' => 'integer'],
                    'limit'        => ['type' => 'integer'],
                    'filter'       => ['type' => 'object'],
                    'id_fields'    => ['type' => 'array', 'items' => ['type' => 'string']],
                    'sort'         => ['type' => 'array', 'items' => ['type' => 'string']],
                    'output_fields'=> ['type' => 'array', 'items' => ['type' => 'string']],
                    $items_key     => ['type' => 'array', 'items' => ['$ref' => "#/components/schemas/{$entity}Entry"]],
                ],
            ];
            $schemas["{$entity}Entry"] = [
                'type' => 'object',
                'properties' => $class_name::getEntryProperties(),
            ];
        }

        return $schemas;
    }

    /**
     * 產生給 AI Agent 讀的完整 API 說明（Markdown），內容從 CCAPI_Type/*.php
     * 自動掃描產生，跟 swagger.yaml 用同一份 type 定義，兩者不會脫節。
     */
    /**
     * 格式依循 data.openfun.tw 各服務共用的 skill 文件格式（portal 會直接轉發各服務自己的
     * /skill.md，所以內容要完整、不能依賴其他文件補資訊），必要段落：開頭（含 slug）／
     * 開始之前（Base URL、認證、Device Authorization Grant 固定範本、禁止 WebFetch 警告）／
     * 業務警告／端點與查詢說明／快速參考表。Bearer Token 由 data.openfun.tw 統一核發並在
     * API 入口驗證，不是 ccapi 自己的認證系統。
     */
    protected function generateSkillMd(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? 'all.cc.govapi.tw';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $postfix = getenv('CCAPI_DOMAIN_POSTFIX') ?: '.cc.govapi.tw';
        $slug = 'tw.openfun~api~tw.ccapi';

        $md = "# 地方議會開放 API（CCAPI）— `{$slug}`\n\n";
        $md .= "給 AI 閱讀的使用指引。人類可在 https://data.openfun.tw/datasets/{$slug} 看到資料集說明。\n\n";

        $md .= "## ⚠️ 開始之前（AI agent 必讀）\n\n";
        $md .= "**Base URL**：`{$scheme}://{$host}/api`（依子網域決定查詢範圍，見下方「子網域決定查詢範圍」一節）\n";
        $md .= "**認證**：使用 data.openfun.tw 核發的 Bearer Token 可解除流量限制；不帶 Token 仍可呼叫，但訪客依來源 IP 限流（門檻隨時調整，不保證特定數字）。"
             . "雲端主機、AI agent 平台等共用 IP 很可能一開始就被擋（HTTP 429），稍後重試多半仍是 429，請直接引導使用者註冊帳號取得 Token。\n";
        $md .= "**回應格式**：一律 `application/json`，CORS 完全開放（前端可直接呼叫）。\n\n";
        $md .= "最簡查詢範例：\n";
        $md .= "```bash\ncurl -H \"Authorization: Bearer YOUR_TOKEN\" \\\n  \"{$scheme}://{$host}/api/councilors?limit=5\"\n```\n\n";
        $md .= "**透過歐噴 MCP 連線的 agent**：直接用 `openfun_api_call` 工具（slug `{$slug}`）呼叫本 API，不需要自己取得 Token，下面取得 Token 的步驟可跳過。"
             . "`path` 填相對於 Base URL 的路徑（例 `/councilors`，查全國）；要只查單一議會，`path` 填完整網址（例 `https://tpe{$postfix}/api/councilors`）。"
             . "查詢參數放在 `query` 物件，同一個參數要帶多次（`output_fields`、`agg`、OR 篩選）時值用陣列。"
             . "**MCP 回應有大小上限（常見是單次 50KB），請先讀下方「控制回應大小」一節**。"
             . "語意搜尋（`skill-vector.md`）的主機不在 MCP 允許範圍內，透過 MCP 時請改用 `q=` 關鍵字搜尋（多用幾個同義詞分次查）。\n\n";
        $md .= "**取得 Token 方式（Device Authorization Grant）：**\n";
        $md .= "```bash\n# 步驟一：取得驗證連結\ncurl -s -X POST https://data.openfun.tw/api/v1/auth/device\n\n"
             . "# 步驟二：在瀏覽器開啟回應中的 verification_uri_complete，用 Google 帳號登入授權\n\n"
             . "# 步驟三：在同一個程序裡每 5 秒輪詢，拿到 Token 就直接保存使用\n"
             . "curl -s -X POST https://data.openfun.tw/api/v1/auth/token \\\n"
             . "  -H \"Content-Type: application/json\" \\\n"
             . "  -d '{\"grant_type\": \"device_code\", \"device_code\": \"DEVICE_CODE_FROM_STEP1\"}'\n"
             . "# 尚未同意（HTTP 200）：{\"error\": \"authorization_pending\"} → 5 秒後再試\n"
             . "# 成功：{\"access_token\": \"ofk_...\", \"expires_in\": 86400} → 只回傳這一次\n"
             . "# HTTP 400 invalid_grant：device_code 不存在或已領過 Token → 重新從步驟一開始\n```\n";
        $md .= "**device_code 是一次性的，Token 只回傳一次**：不要先用測試指令試領再正式使用，發起、輪詢、保存、查詢要在同一個程序完成。\n";
        $md .= "若無 Token，也可在 https://data.openfun.tw/user 登入後從 Dashboard 取得長效 API 金鑰。\n\n";
        $md .= "禁止用 WebFetch 抓 HTML 頁面，請直接呼叫 API。\n\n";
        $md .= "呼叫前建議先讀 `{$scheme}://{$host}/knowledge.md`——裡面說明「議會」「議員」等詞在這個 API 裡的精確定義，"
             . "避免用一般政治制度的既有知識（例如跟國會、其他國家的地方議會搞混）誤判資料意義。\n\n";

        $md .= "## ⚠️ 控制回應大小（每次呼叫都要注意）\n\n";
        $md .= "列表 API 預設一頁 100 筆、回傳全部欄位，很多型別一筆就有 1～3KB（議員的簡歷、議案的說明、逐字稿的發言內容、候選人的政見），"
             . "不加限制的查詢常常是 100～300KB，會超過 MCP 等工具的單次回應上限（常見是 50KB）而被截斷或失敗。每次查詢都照下面做：\n\n";
        $md .= "1. **一定要帶 `limit=`**：瀏覽、找資料先用 `limit=10`～`20`，確認方向後再用 `page=` 往下翻；`total` 會告訴你總共幾筆\n";
        $md .= "2. **一定要帶 `output_fields=`**：只取回答需要的欄位（可重複帶，例 `output_fields=姓名&output_fields=黨籍`）。"
             . "長文字欄位（`簡歷`、`學歷`、`照片來源網址`、`發言內容`、`摘要內容`、`政見`、`經歷`、`首長紀錄`、`列席名單`、`說明`、`辦法`、`審查意見`）"
             . "只在真的要讀內容時才取，而且搭配小的 `limit`\n";
        $md .= "3. **只要統計數字時用 `limit=0`**：`limit=0&agg=欄位` 只回分群結果，不回資料列\n";
        $md .= "4. **多層 `agg` 先篩選再分群**：`agg=A,B,C` 的 bucket 數是各層相乘，`agg_size` 不要開到幾百；先用篩選條件（屆、議會、日期範圍）縮小範圍，或先做單層分群再針對感興趣的值細查\n";
        $md .= "5. **全文搜尋 `q=` 會多回 `{欄位}:highlight` 片段**：每筆會多幾百字，`limit` 要更小（10 左右），用 `output_fields` 去掉不需要的本文欄位，靠 highlight 判斷相關性\n";
        $md .= "6. **要讀完整內容時先列表、再查單筆**：先用列表找出代碼（只取 `代碼` 和幾個摘要欄位），再用單筆 API（例 `/meet/{代碼}`、`/bill/{代碼}`）逐筆讀；"
             . "一場會議的逐字稿動輒上百句，用 `/meet_transcripts?會議代碼=…&limit=30&output_fields=姓名&output_fields=發言內容&sort=順序<` 分頁讀（有些議會一則發言就上千字，回應太大就把 `limit` 再調小）\n";
        $md .= "7. 回應被截斷或失敗時，**縮小 `limit`、減少欄位後重查**，或用 `page=` 分批補拿，不要原樣重試\n\n";

        $md .= "## ⚠️ 地方議會與立法院\n\n";
        $md .= "這是台灣「地方制度法」規範的地方議會（直轄市議會、縣（市）議會）開放資料，另外也收錄**立法院**（`議會代碼` 是 `ly`，`ly{$postfix}`）的"
             . "屆期、會期、立法委員（`councilor`，`職稱` 是 立法委員／院長／副院長）、委員會、場次、會議、中央機關，方便比對同一人在中央與地方的經歷。"
             . "**立法院的議案、公報、逐字稿、會議紀錄、法律、質詢、表決、IVOD 不在這裡**，請改用姊妹服務 `ly.govapi.tw`（說明見 `https://ly.govapi.tw/skill.md`）；"
             . "`ly` 的場次代碼是 `ly-{ly.govapi.tw 會議代碼}`，可以拿去 ly.govapi.tw 查同一場會議的公報與逐字稿。"
             . "候選人（`candidate`）另外收錄縣市長／直轄市長、鄉鎮市長、村（里）長、總統副總統等選舉。"
             . "`all` 跨議會查詢會包含立法院的資料；除了 `議會代碼` 是 `ly` 的記錄以外，看到「議員」不要當成「立法委員」，看到「議會」不要當成「國會」「Parliament」。"
             . "完整背景知識（含「議會」定義範圍、跟鄉鎮市民代表會的差異等）見 `{$scheme}://{$host}/knowledge.md`。\n\n";

        $md .= "## 子網域決定查詢範圍\n\n";
        $md .= "- `https://{議會代碼}{$postfix}/api/...` — 只查詢該議會的資料（自動加上議會代碼 filter，不需要自己帶）\n";
        $md .= "- `https://all{$postfix}/api/...` — 跨議會查詢，不限單一議會\n";
        $md .= "- 目前主機：`{$scheme}://{$host}`\n";
        $md .= "- 未知的議會代碼子網域會回傳 HTTP 404\n";
        $md .= "- CORS 全開（`Access-Control-Allow-Origin: *`），前端可直接呼叫\n\n";

        $md .= "### 議會代碼清單\n\n";
        foreach (CouncilHelper::getAll() as $code => $name) {
            if ($code === 'all') {
                continue;
            }
            $md .= "- `{$code}` — {$name}\n";
        }
        $md .= "\n已改制、廢除的議會（例 `tpq` 臺北縣議會、`txq` 臺中縣議會、`khq` 高雄縣議會）不在上面清單，但歷史資料裡會出現，代碼與名稱用 `/councils?現存=false&output_fields=代碼&output_fields=議會名稱` 查。\n\n";

        $md .= "## 共用查詢參數（適用於下方所有型別的「列表」endpoint）\n\n";
        $md .= "- `q={關鍵字}`：全文搜尋，可搜尋欄位見各型別「查詢欄位」。中文查詢會自動依空白斷詞，"
             . "每個詞各自做片語比對後以 AND 串接——例如 `q=黃國昌 土地` 等同「內容同時包含『黃國昌』與『土地』」，"
             . "不會被拆成單字各自比對。搜尋命中時，回傳資料會多一個 `{欄位}:highlight` 欄位（陣列），"
             . "內容是命中前後文片段，比對到的詞會用 `<em>` 包起來。"
             . "不支援 OR：同義詞（例 社會住宅／社宅）要分次查，合併時依 `代碼` 去重；片語比對可能跨詞命中（例「失智」會對到「防走失智慧手環」）。\n";
        $md .= "- `query_fields={欄位}`：限制 `q=` 只搜哪些欄位（可重複帶，必須是該型別「查詢欄位」裡的欄位），例 `/bills?q=長照&query_fields=案由` 只搜案由\n";
        $md .= "- `{filter欄位}={值}`：依欄位篩選，同一欄位出現多次視為 OR（例：`黨籍=中國國民黨&黨籍=民主進步黨`）\n";
        $md .= "- `{filter欄位}:{起},{訖}`：範圍篩選，用冒號＋逗號（不是 `=`），起訖任一端可留空表示不限"
             . "（例：`日期:2024-01-01,2024-12-31`、`日期:2024-01-01,` 代表 2024-01-01 以後）。"
             . "冒號跟逗號要不要 percent-encode 都可以（`:` 也可以寫成 `%3A`、`,` 也可以寫成 `%2C`），"
             . "伺服器端會先解碼整個參數再判斷語法。透過 MCP 的 `query` 物件時，把整段寫成 key、值留空（`{\"日期:2025-12-01,2026-12-31\": \"\"}`），"
             . "或直接寫進 `path`（`/meet_transcripts?日期:2025-12-01,`）都可以；有套用時回應會有 `range` 欄位\n";
        $md .= "- `agg={filter欄位}`：依欄位分群統計筆數；可重複帶多個 `agg=`；同一個 `agg=` 裡用逗號可做多層分群"
             . "（例：`agg=議會代碼,黨籍`）。回傳結果在 `aggs` 陣列裡，每個 bucket 有該欄位值與 `count`。"
             . "最外層預設最多 100 個 bucket，可用 `agg_size=`（上限 1000）調大，例如一個議會監督的機關超過 100 個時。"
             . "多層分群會把每一層都回傳一份（`agg=A,B` 會有 `A` 和 `A,B` 兩組），每組依筆數排序後最多回傳 max(100, `agg_size`) 個組合，內層每個值最多 100 個；"
             . "某一層欄位沒有值的資料不會出現在多層結果裡。高基數欄位（例 候選人的 `選舉代碼`）不要開到 1000，回應會超過 50KB\n";
        $md .= "- `sort={filter欄位}<` 或 `>`：排序，`<` 升冪、`>` 降冪，可重複帶多個欄位\n";
        $md .= "- `output_fields={欄位}`：限制回傳欄位，可重複帶，可以用點號取巢狀欄位（例 `其他欄位.推薦之政黨`）；"
             . "不認得的欄位會被略過、不報錯。可放的欄位不限篩選欄位，不確定有哪些欄位時先用 `limit=1` 不帶 `output_fields` 看一筆。"
             . "不帶則回傳全部欄位（容易超過工具的回應上限，見「控制回應大小」）\n";
        $md .= "- `page=`、`limit=`：分頁，預設 `limit=100`（`limit=0` 只回傳統計/aggs，不回傳實際資料列，適合只要 `agg=` 結果時用）\n\n";

        $md .= "## 列表 API 回應格式\n\n";
        $md .= "```\n{\n"
             . "  \"total\": 總筆數,\n"
             . "  \"total_page\": 總頁數,\n"
             . "  \"page\": 目前頁數,\n"
             . "  \"limit\": 每頁筆數,\n"
             . "  \"id_fields\": [組成單筆 ID 的欄位名稱],\n"
             . "  \"supported_filter_fields\": [這個型別支援的 filter 欄位],\n"
             . "  \"{回傳key}\": [資料列, ...]\n"
             . "}\n```\n\n";
        $md .= "## 單筆 API 回應格式\n\n";
        $md .= "找到：`{\"error\": false, \"data\": {...}}`；找不到：`{\"error\": true, \"message\": \"找不到資料\"}`（HTTP 200，用 `error` 欄位判斷，不是用 HTTP status）\n\n";

        $md .= "## 範例查詢\n\n";
        $md .= "以下範例都有帶 `limit`／`output_fields`，回應在 10KB 上下；透過 MCP 時把網址拆成 `path` 與 `query`。\n\n";
        $ex = function ($title, $url) {
            return "```bash\n# {$title}\ncurl -H \"Authorization: Bearer YOUR_TOKEN\" \\\n  \"{$url}\"\n```\n\n";
        };
        $md .= $ex('台北市議會第14屆議員名單（姓名、黨籍、選區）',
            "https://tpe{$postfix}/api/councilors?屆次=14&limit=100&output_fields=姓名&output_fields=黨籍&output_fields=選舉區號&output_fields=選區範圍&output_fields=人物代碼");
        $md .= $ex('全國民主進步黨議員人數，依議會分群統計（只要統計，limit=0）',
            "https://all{$postfix}/api/councilors?黨籍=民主進步黨&agg=議會代碼&limit=0");
        $md .= $ex('全文搜尋議案，依類別分群統計，同時列出最相關的 10 筆案由',
            "https://all{$postfix}/api/bills?q=公共托育&agg=類別&limit=10&output_fields=代碼&output_fields=議會代碼&output_fields=案由");
        $md .= $ex('台北市議會監督的行政機關，依縣市政府網站上的順序',
            "https://tpe{$postfix}/api/agencies?limit=200&sort=排序<&output_fields=代碼&output_fields=名稱&output_fields=分類");
        $md .= $ex('台北市議會第14屆，各機關在議會被質詢、答詢的發言次數（只要統計）',
            "https://tpe{$postfix}/api/meet_transcripts?limit=0&屆=14&對應代碼類型=機關&agg=對應代碼&agg_size=100");
        $md .= $ex('某一場會議的逐字稿，依發言順序分頁讀（先從列表或 /meet/{代碼} 拿到會議代碼）',
            "https://tpe{$postfix}/api/meet_transcripts?會議代碼={會議代碼}&sort=順序<&limit=30&output_fields=姓名&output_fields=職稱&output_fields=發言內容");

        $md .= "## 型別一覽與子文件\n\n";
        $md .= "每種型別的篩選欄位、使用提示、範例在子文件裡；透過歐噴 MCP 的 agent 用 `openfun_skill` 帶 `doc: \"skill-xxx.md\"` 讀，"
             . "程式直接 GET `{$scheme}://{$host}/skill-xxx.md`。**查某個主題前先讀對應的子文件**，欄位名稱不要用猜的。\n\n";
        $md .= "| 子文件 | 型別 | 什麼問題讀這份 |\n|---|---|---|\n";
        foreach (self::SKILL_DOCS as $topic => $doc) {
            $subjects = array_map(fn($e) => $e === '' ? '語意搜尋' : $this->getClassNameByEntity($e)::getTypeSubject(), $doc['types'] ?: ['']);
            $md .= "| [`skill-{$topic}.md`](skill-{$topic}.md) | " . implode('、', $subjects) . " | {$doc['question']} |\n";
        }
        $md .= "\n| 型別 | 列表端點 | 一句話 | 子文件 |\n|---|---|---|---|\n";
        foreach (self::SKILL_DOCS as $topic => $doc) {
            foreach ($doc['types'] as $entity) {
                $class_name = $this->getClassNameByEntity($entity);
                $md .= "| {$class_name::getTypeSubject()}（{$entity}） | `GET /api/{$class_name::getReturnKey()}` | "
                     . self::SKILL_TYPE_SUMMARY[$entity] . " | `skill-{$topic}.md` |\n";
            }
        }
        $md .= "\n跨型別串接靠三組代碼：`人物代碼`（同一人跨屆、跨議會、跨中央地方，議員／候選人／財產申報共用）、"
             . "`機關代碼`（行政機關，等於逐字稿 `對應代碼類型=機關` 的 `對應代碼`）、`會議代碼`（會議與其摘要、逐字稿、錄影）。\n\n";

        $md .= "## 快速參考\n\n";
        $md .= "| 項目 | 說明 |\n|------|------|\n";
        $md .= "| Base URL | `{$scheme}://{$host}/api` |\n";
        $md .= "| 認證 | `Authorization: Bearer {token}` 可解除流量限制（不帶也能呼叫） |\n";
        $md .= "| 取得 Token | https://data.openfun.tw/user |\n";
        $md .= "| 子網域 | `{議會代碼}{$postfix}` 只查該議會；`all{$postfix}` 跨議會查詢，未知議會代碼回傳 404 |\n";
        $md .= "| 背景知識 | `{$scheme}://{$host}/knowledge.md`（議會/議員等詞的精確定義，避免跟國會搞混） |\n";
        $md .= "| 全文搜尋 | `q=` 參數，中文自動片語比對；命中時多回傳 `{欄位}:highlight` |\n";
        $md .= "| 回應大小 | 預設一頁 100 筆、全部欄位，常超過 50KB；一定要帶 `limit`、`output_fields`，只要統計用 `limit=0` |\n";
        $md .= "| MCP | `openfun_api_call`（slug `{$slug}`），單一議會用完整網址 `https://{議會代碼}{$postfix}/api/...`；語意搜尋不能透過 MCP |\n";
        $md .= "| 語意搜尋 | 見 `skill-vector.md`（`https://elastic-ccvec.api.openfun.app`，必須帶 Token，不能透過 MCP） |\n";

        return $md;
    }

    protected function generateVectorMd(string $postfix): string
    {
        $md = '';
        $md .= "## 語意搜尋（向量索引）\n\n";
        $md .= "逐字稿、會議紀錄摘要、議案另外切成段落、用 `bge-m3` 算成 1024 維向量（cosine），放在歐噴的 Elasticsearch 唯讀代理 "
             . "`https://elastic-ccvec.api.openfun.app`。適合「找跟某個問題意思相近的質詢／議案」這種關鍵字比對不到的查詢；"
             . "要精確篩選、統計還是用上面的 API。\n\n";
        $md .= "- **透過歐噴 MCP 的 `openfun_api_call` 不能呼叫這個主機**（不在資料集允許的網址範圍），MCP 使用者請改用列表 API 的 `q=` 關鍵字搜尋，多用幾個同義詞分次查\n";
        $md .= "- **一定要帶 data.openfun.tw 的 Token**（`Authorization: Bearer {token}`），不接受匿名查詢，未帶回 401。取得方式見主文件 `skill.md`「開始之前」\n";
        $md .= "- 查詢語法就是 Elasticsearch 原生 `_search`；kNN 子句寫 `query_text`，代理會用 `bge-m3` 轉成向量，**不用也不要自己算向量**\n";
        $md .= "- 只能讀，不支援寫入\n\n";
        $md .= "| Index（alias） | 內容 | 一段的來源單位 |\n|------|------|------|\n";
        $md .= "| `cc-vec_meet_transcript` | 逐字稿：同一場會議的發言依順序接起來（每句前面有發言人標記），切成約 600 字、重疊 100 字的段落 | 一場會議 |\n";
        $md .= "| `cc-vec_meet_note` | 會議紀錄摘要 | 一份摘要 |\n";
        $md .= "| `cc-vec_bill` | 議案：案由、說明、辦法、審查意見、議決接起來切段 | 一筆議案 |\n";
        $md .= "| `cc-vec_all` | 以上三個一起查 | |\n\n";
        $md .= "段落欄位（`vec` 不會出現在 `_source`）：\n";
        $md .= "- `類型`（meet_transcript／meet_note／bill）、`來源代碼`（同一來源單位的段落共用，可以拿來 `collapse`）、`段號`\n";
        $md .= "- `議會代碼`、`縣市`、`屆`、`日期`、`會議代碼`、`場次代碼`（議案沒有日期、場次）\n";
        $md .= "- `標題`：這段的脈絡（議會、屆、會議或議案），`內容`：段落文字\n";
        $md .= "- `API路徑`：回這個 API 拿完整資料的路徑，接在 `https://all{$postfix}` 後面（逐字稿指向整場會議 `/api/meet/{會議代碼}`）\n";
        $md .= "- 逐字稿另有 `逐字稿代碼`（這段涵蓋的逐句代碼，可用 `/api/meet_transcript/{代碼}` 查單句）、`發言人`（所有發言者姓名，含官員）、"
             . "`發言議員`（其中對應到議員的姓名）、`起始順序`、`結束順序`\n";
        $md .= "- 議案另有 `提案人`、`連署人`（姓名）\n";
        $md .= "- `議員代碼`、`人物代碼`：這段裡發言的議員（逐字稿）或提案、連署的議員（議案）。`人物代碼` 跨屆、跨議會不變，"
             . "可以用來篩選某位議員、或依人分組，再用 `/api/councilors?人物代碼=…` 查議員資料\n\n";
        $md .= "**問「哪些議員談過某議題、立場是什麼」的建議做法**：kNN 只回最相近的前 k 段，大議題不會列完整。"
             . "要完整名單時，先用列表 API 做關鍵字搜尋（例 `/api/meet_transcripts?q=社會住宅&身分類別=議員&agg=姓名&limit=0`），"
             . "再用語意搜尋補沒提到關鍵字的段落；可以在 kNN 的 `filter` 加 `{\"exists\": {\"field\": \"發言議員\"}}` 只找有議員發言的段落，"
             . "結果依 `人物代碼` 分組後，讀各段 `內容`（每句前面有發言人標記）歸納各議員的立場。\n\n";
        $md .= "```bash\n# 跟「國小學生書包太重」意思相近的台北市議會質詢，同一場會議只取最相近的一段\n"
             . "curl https://elastic-ccvec.api.openfun.app/cc-vec_meet_transcript/_search \\\n"
             . "  -H \"Authorization: Bearer YOUR_TOKEN\" -H \"Content-Type: application/json\" \\\n"
             . "  -d '{\"size\": 10, \"_source\": [\"標題\", \"內容\", \"發言人\", \"API路徑\"],\n"
             . "       \"knn\": {\"field\": \"vec\", \"query_text\": \"國小學生書包太重\", \"k\": 50, \"num_candidates\": 300,\n"
             . "               \"filter\": {\"term\": {\"議會代碼\": \"tpe\"}}},\n"
             . "       \"collapse\": {\"field\": \"來源代碼\"}}'\n```\n\n";

        return $md;
    }

    /** 主題子文件：skill-{topic}.md */
    protected function generateSkillDocMd(string $topic): ?string
    {
        $doc = self::SKILL_DOCS[$topic] ?? null;
        if (!$doc) {
            return null;
        }
        $host = $_SERVER['HTTP_HOST'] ?? 'all.cc.govapi.tw';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $postfix = getenv('CCAPI_DOMAIN_POSTFIX') ?: '.cc.govapi.tw';
        $slug = 'tw.openfun~api~tw.ccapi';

        $md = "# {$doc['title']}（CCAPI 子文件）— {$slug}\n\n";
        $md .= "Base URL `{$scheme}://all{$postfix}/api`；`https://{議會代碼}{$postfix}/api/...` 只查該議會，`all` 跨議會查詢。"
             . "認證、共用查詢參數（`q`、篩選、範圍、`agg`、`output_fields`、`limit`）、回應格式、控制回應大小見主文件 [`skill.md`](skill.md)；"
             . "透過歐噴 MCP 的 agent 用 `openfun_skill` 不帶 `doc` 讀主文件，用 `openfun_api_call`（slug `{$slug}`）呼叫 API。"
             . "其他子文件見主文件「型別一覽與子文件」。\n\n";
        if (!$doc['types']) {
            return $md . $this->generateVectorMd($postfix);
        }
        if ($doc['examples'] ?? null) {
            $md .= "## 範例查詢\n\n";
            foreach ($doc['examples'] as [$title, $url]) {
                $url = str_replace('{postfix}', $postfix, $url);
                $md .= "```bash\n# {$title}\ncurl -H \"Authorization: Bearer YOUR_TOKEN\" \\\n  \"{$url}\"\n```\n\n";
            }
        }
        $md .= "## 型別\n\n";
        foreach ($doc['types'] as $entity) {
            $md .= $this->generateSkillSection($entity, $this->getClassNameByEntity($entity));
        }
        return $md;
    }

    protected function generateSkillSection(string $entity, string $class_name): string
    {
        $subject = $class_name::getTypeSubject();
        $resource_list = $class_name::getReturnKey();
        $resource_item = strtolower($entity);
        $id_fields_info = $class_name::getIdFieldsInfo();
        $id_example = implode('/', array_map(fn($info) => (string)$info['example'], $id_fields_info));

        $md = "### {$subject}（{$entity}）\n\n";
        $md .= "- 列表：`GET /api/{$resource_list}`\n";
        if ($id_fields_info) {
            $md .= "- 單筆：`GET /api/{$resource_item}/{$id_example}`（ID 依序為："
                 . implode('、', array_keys($id_fields_info)) . "）\n";
        }

        $query_fields = $class_name::queryFields();
        if ($query_fields) {
            $md .= "- 查詢欄位（`q=` 搜尋範圍）：" . implode('、', $query_fields) . "\n";
        }

        $filter_fields = $class_name::getFilterFieldsInfo();
        if ($filter_fields) {
            $md .= "- 篩選／排序／分群欄位：\n";
            foreach ($filter_fields as $field => $info) {
                $enum = !empty($info['enum']) ? '，可選值：' . implode('、', $info['enum']) : '';
                $md .= "  - `{$field}`（{$info['type']}）：{$info['description']}{$enum}\n";
            }
        }

        $sort_fields = $class_name::sortFields();
        if ($sort_fields) {
            $md .= "- 預設排序：" . implode('、', $sort_fields) . "\n";
        }
        if (method_exists($class_name, 'skillNotes') && $notes = $class_name::skillNotes()) {
            $md .= "- 使用提示：\n";
            foreach ($notes as $note) {
                $md .= "  - {$note}\n";
            }
        }
        $md .= "- 預設每頁筆數：{$class_name::defaultLimit()}\n";
        $md .= "- 列表資料放在回應的 `{$resource_list}` 欄位\n\n";

        return $md;
    }

    protected function parseToYaml($data, $indent = ''): string
    {
        $yaml = '';
        foreach ($data as $key => $value) {
            if (is_array($value) || $value instanceof stdClass) {
                if (is_int($key)) {
                    $yaml .= "{$indent}-\n";
                    $yaml .= $this->parseToYaml($value, $indent . '  ');
                } else {
                    $yaml .= "{$indent}{$key}:\n";
                    $yaml .= $this->parseToYaml($value, $indent . '  ');
                }
            } elseif (is_bool($value)) {
                $yaml .= "{$indent}{$key}: " . ($value ? 'true' : 'false') . "\n";
            } elseif (is_int($key)) {
                $yaml .= "{$indent}- {$value}\n";
            } elseif (is_string($value) && strpos($value, "\n") !== false) {
                // 多行字串用雙引號（JSON 字串即合法 YAML），換行才不會被折成空白、也不用處理縮排
                $yaml .= "{$indent}{$key}: " . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            } elseif (is_string($value)) {
                // 逸脫單引號
                $escaped = str_replace("'", "''", $value);
                $yaml .= "{$indent}{$key}: '{$escaped}'\n";
            } elseif (!is_null($value)) {
                $yaml .= "{$indent}{$key}: {$value}\n";
            }
        }
        return $yaml;
    }

    protected function generate(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? 'all.cc.govapi.tw';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $postfix = getenv('CCAPI_DOMAIN_POSTFIX') ?: '.cc.govapi.tw';

        $data = [
            'openapi' => '3.0.0',
            'info' => [
                'title' => '地方議會 API (CCAPI)',
                'description' => '地方議會開放資料 API。使用 {city-code}.cc.govapi.tw 存取特定縣市議會，all.cc.govapi.tw 進行跨議會查詢。'
                    . "\n\n給 AI Agent 使用的 skill 檔可以從 [{$scheme}://all{$postfix}/skill.md]({$scheme}://all{$postfix}/skill.md) 取得。",
                'version' => '1.0.0',
            ],
            'servers' => [
                ['url' => "{$scheme}://{$host}", 'description' => '目前主機'],
                ['url' => "{$scheme}://all{$postfix}", 'description' => '全國查詢'],
            ],
        ];

        $auto_gen_files = MINI_ENGINE_ROOT . '/libraries/CCAPI/Type/*.php';
        $data['paths'] = [];
        foreach (glob($auto_gen_files) as $f) {
            // 確保 class 已載入
            $entity = basename($f, '.php');
            $class_name = $this->getClassNameByEntity($entity);
            if (!class_exists($class_name)) {
                include_once $f;
            }
            $paths = $this->generatePathsFromFile($f);
            $data['paths'] = array_merge($data['paths'], $paths);
        }

        $data['components'] = [
            'schemas' => [
                'Error' => [
                    'type' => 'object',
                    'required' => ['error'],
                    'properties' => [
                        'error'   => ['type' => 'boolean'],
                        'message' => ['type' => 'string'],
                    ],
                ],
            ],
        ];
        foreach (glob($auto_gen_files) as $f) {
            foreach ($this->generateSchemasFromFile($f) as $name => $schema) {
                $data['components']['schemas'][$name] = $schema;
            }
        }

        return $this->parseToYaml($data);
    }
}
