<?php

class CCAPI_Type_MeetTranscript extends CCAPI_Type
{
    public static function getTypeSubject()
    {
        return '會議逐字稿';
    }

    /**
     * meet 底下的逐句發言，與 meet 多對一（透過「會議代碼」）。取代舊的
     * speech（透過議程代碼連 sitting_agenda 那條pipeline）。
     * ES Document ID：{代碼}（例：tpe-8320eaa898-0）
     * 路徑：/meet_transcript/{代碼}
     */
    public static function getIdFieldsInfo()
    {
        return [
            '代碼' => [
                'path_name' => 'code',
                'type' => 'string',
                'example' => 'tpe-8320eaa898-0',
            ],
        ];
    }

    public static function getFieldMap()
    {
        return [];
    }

    public static function getFilterFieldsInfo(): array
    {
        return [
            '議會代碼' => [
                'es_field' => '議會代碼',
                'description' => '議會代碼（例: tpe）',
                'type' => 'string',
            ],
            '屆' => [
                'es_field' => '屆',
                'description' => '屆次（從場次代碼查詢既有場次資料取得，場次代碼缺值時這個欄位也會缺值）',
                'type' => 'integer',
            ],
            '場次代碼' => [
                'es_field' => '場次代碼',
                'description' => '所屬場次代碼',
                'type' => 'string',
            ],
            '會期代碼' => [
                'es_field' => '會期代碼',
                'description' => '所屬會期代碼（例: tpe-14-r8），從場次代碼查詢既有場次資料取得',
                'type' => 'string',
            ],
            '會議代碼' => [
                'es_field' => '會議代碼',
                'description' => '所屬會議代碼，對應 meet 的「代碼」',
                'type' => 'string',
            ],
            '對應代碼' => [
                'es_field' => '對應代碼',
                'description' => '發言者對應到的代碼；身分類別為「議員」時對應 councilor 的「代碼」欄位',
                'type' => 'string',
            ],
            '對應代碼類型' => [
                'es_field' => '對應代碼類型',
                'description' => '「對應代碼」的類型（例: 議員、機關）',
                'type' => 'string',
            ],
            '姓名' => [
                'es_field' => '姓名.keyword',
                'description' => '發言者姓名（例: 湯志民）；身分類別為「程序文字」或解析不出姓名的「其他」時是 null，看「原始標記」',
                'type' => 'string',
            ],
            '職稱' => [
                'es_field' => '職稱',
                'description' => '發言者職稱（例: 局長）',
                'type' => 'string',
            ],
            '身分類別' => [
                'es_field' => '身分類別',
                'description' => '發言者身分（例: 主席、議員、政府機關首長、其他）；「程序文字」是休息、散會等程序紀錄（內容是時間），不是任何人的發言',
                'type' => 'string',
            ],
            '日期' => [
                'es_field' => '日期',
                'description' => '發言當天日期',
                'type' => 'string',
            ],
            '年' => [
                'es_field' => '年',
                'description' => '發言當天日期的西元年（例: 2024），從日期衍生，供搜尋頁年份篩選用',
                'type' => 'integer',
            ],
        ];
    }

    public static function queryFields()
    {
        return ['發言內容'];
    }

    public static function sortFields()
    {
        return ['順序<'];
    }

    /**
     * 單一場會議可能有數百筆逐句發言，list 預設筆數故意偏小
     */
    /** skill.md 這個型別的「使用提示」（給 AI agent 的查詢注意事項） */
    public static function skillNotes()
    {
        return [
            '每一筆是一句發言（一段連續發言），`agg` 算出來的是「發言句數」，不是場次或質詢次數；要算場次用 `agg=姓名,會議代碼` 再自己數，bucket 數會相乘，先縮小範圍',
            '依姓名統計請用 `agg=議會代碼,姓名`，避免不同議會的同名者混在一起',
            '讀一場會議：`/meet_transcripts?會議代碼=…&sort=順序<&limit=30&output_fields=姓名&output_fields=職稱&output_fields=發言內容`，用 `page=` 往下讀',
            '同義詞分次查再相加時，同一句同時命中兩個詞會被算兩次，句數只是近似值',
            '`對應代碼類型=議員` 時 `對應代碼` 對到議員的 `代碼`（議員欄位見 `skill-councilors.md`）；`對應代碼類型=機關` 時對到行政機關的 `機關代碼`（見 `skill-bills.md`）',
        ];
    }

    public static function defaultLimit()
    {
        return 20;
    }

    public static function getReturnKey()
    {
        return 'meet_transcripts';
    }
}
