<?php

class CCAPI_Type_Agency extends CCAPI_Type
{
    public static function getTypeSubject()
    {
        return '行政機關';
    }

    public static function getIdFieldsInfo()
    {
        return [
            '代碼' => [
                'path_name' => 'code',
                'type' => 'string',
                'example' => 'tpe-379020000A',
            ],
        ];
    }

    public static function getCCCodeField()
    {
        return '議會代碼';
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
                'description' => '監督這個機關的議會代碼（例: tpe）',
                'type' => 'string',
            ],
            '分類' => [
                'es_field' => '分類',
                'description' => '縣市政府／一級內部單位（縣市政府的內部單位）／一級外部單位（縣市政府直屬的獨立機關）／二級機關／其他單位（學校、戶政所、區公所等）；立法院另有院（總統府、國家安全會議與各院）、三級機關（中央二級機關所屬的署、局等）、國營事業',
                'type' => 'string',
                'enum' => ['縣市政府', '一級內部單位', '一級外部單位', '二級機關', '其他單位', '院', '三級機關', '國營事業'],
            ],
            '機關代碼' => [
                'es_field' => '機關代碼',
                'description' => '行政院人事行政總處機關代碼（例: 379020000A），跟會議逐字稿的「對應代碼」同一套',
                'type' => 'string',
            ],
            '上層代碼' => [
                'es_field' => '上層代碼',
                'description' => '上層機關的代碼（二級機關才有）',
                'type' => 'string',
            ],
        ];
    }

    public static function queryFields()
    {
        return ['名稱', '全名'];
    }

    public static function sortFields()
    {
        return ['排序<'];
    }

    /** skill.md 這個型別的「使用提示」（給 AI agent 的查詢注意事項） */
    public static function skillNotes()
    {
        return [
            '使用者說的「一級機關」＝ `分類` 是「一級內部單位」或「一級外部單位」（有些縣市只有其中一種，可帶兩個值）；縣市長本人在 `分類=縣市政府` 那筆的 `歷任首長`',
            '`首長紀錄`：從議會逐字稿的發言者推出來的首長與副首長（姓名、職稱、屆、首次、最後、次數），可能有辨識錯字；「現任首長」看職稱是首長（局長、處長、主委…）、`最後` 日期最近、而且 `次數` 夠多的那筆，只出現 1～2 次的多半是辨識錯誤或歸錯機關；代理者職稱會標代理。一筆機關的首長紀錄可能有 2～4KB，帶這個欄位時 `limit` 最多 10',
            '`歷任首長`：只有 `分類=縣市政府` 有，是歷屆縣市長選舉的當選人',
            '逐字稿的 `對應代碼` 就是這裡的 `機關代碼`：統計出來的代碼可以用 `/agencies?機關代碼=A&機關代碼=B&output_fields=名稱&output_fields=機關代碼` 換成名稱；二級機關、內部單位會分開計數：代碼帶 `-` 後綴的（例 `379120000J-U060000`、`379210000A--給與科`）`-` 前面就是所屬機關，二級機關用這裡的 `上層代碼` 對到局處；統計時 `agg_size` 開到 500 才不會漏掉排名後面的二級機關',
            '逐字稿的欄位與分群方式見 `skill-meetings.md`',
        ];
    }

    public static function defaultLimit()
    {
        return 100;
    }

    public static function getReturnKey()
    {
        return 'agencies';
    }
}
