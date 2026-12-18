<?php

class CCAPI_Type_Councilor extends CCAPI_Type
{
    public static function getTypeSubject()
    {
        return '議員';
    }

    /**
     * ES Document ID：{議會代碼}-{屆次}-{姓名}（例：tpe-14-王大明）
     * 路徑：/{cc_code}/{term}/{name}
     */
    public static function getIdFieldsInfo()
    {
        return [
            '議會代碼' => [
                'path_name' => 'cc_code',
                'type' => 'string',
                'example' => 'tpe',
            ],
            '屆次' => [
                'path_name' => 'term',
                'type' => 'integer',
                'example' => 13,
            ],
            '姓名' => [
                'path_name' => 'name',
                'type' => 'string',
                'example' => '王大明',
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
            '代碼' => [
                'es_field' => '代碼',
                'description' => '候選人登記代碼（例: 574-ER10712NB00021-REP-KND0002），跟「人物代碼」是不同格式的兩組代碼',
                'type' => 'string',
            ],
            '參選代碼' => [
                'es_field' => '參選代碼',
                'description' => '該屆參選時的候選人代碼（例: ELC-T1-111:63000-1:1），跟 candidate 的「候選人代碼」是同一組代碼體系，可用來比對某次選舉是否當選',
                'type' => 'string',
            ],
            '議會代碼' => [
                'es_field' => '議會代碼',
                'description' => '議會代碼（例: tpe）',
                'type' => 'string',
            ],
            '屆次' => [
                'es_field' => '屆次',
                'description' => '屆期（例: 13）',
                'type' => 'integer',
            ],
            '屆代碼' => [
                'es_field' => '屆代碼',
                'description' => '屆代碼（例: tpe-14）',
                'type' => 'string',
            ],
            '姓名' => [
                'es_field' => '姓名.keyword',
                'description' => '議員姓名',
                'type' => 'string',
            ],
            '職稱' => [
                'es_field' => '職稱',
                'description' => '職稱（例: 議長、副議長、議員）',
                'type' => 'string',
            ],
            '性別' => [
                'es_field' => '性別',
                'description' => '性別',
                'type' => 'string',
                'enum' => ['男', '女'],
            ],
            '黨籍' => [
                'es_field' => '黨籍.keyword',
                'description' => '政黨名稱',
                'type' => 'string',
            ],
            '區域' => [
                'es_field' => '區域.keyword',
                'description' => '所屬縣市（例: 基隆市）',
                'type' => 'string',
            ],
            '選區別' => [
                'es_field' => '選區別.keyword',
                'description' => '選舉區名稱（例: 基隆市第3選舉區）',
                'type' => 'string',
            ],
            '選區範圍' => [
                'es_field' => '選區範圍',
                'description' => '選舉區包含的鄉鎮市區（例: 南港區、內湖區；只含部分村里的標「（部分）」，原住民選區例: 平地原住民）；目前只有 111 年選出的議員有',
                'type' => 'string',
            ],
            '選舉區號' => [
                'es_field' => '選舉區號',
                'description' => '選舉區號',
                'type' => 'string',
            ],
            '當選狀態' => [
                'es_field' => '當選狀態',
                'description' => '當選狀態（當選、遞補、補選當選；較舊的資料可能沒有這個欄位）',
                'type' => 'string',
                'enum' => ['當選', '遞補', '補選當選'],
            ],
            '身分別' => [
                'es_field' => '身分別',
                'description' => '身分別',
                'type' => 'string',
            ],
            '人物代碼' => [
                'es_field' => '人物代碼',
                'description' => '同一人跨屆連任時共用的代碼，可用來查詢某人所有屆期的記錄',
                'type' => 'string',
            ],
            '現況' => [
                'es_field' => '現況',
                'description' => '這一屆任期內的任職狀況，查無異動記錄的人預設為在任（過去屆次也是，不代表現在還在任；較舊的資料可能沒有這個欄位）',
                'type' => 'string',
                'enum' => ['在任', '已卸任', '狀態不明'],
            ],
            '卸任日' => [
                'es_field' => '卸任日',
                'description' => '卸任日期（ISO格式，查無資料時為空字串）',
                'type' => 'string',
            ],
            '卸任原因' => [
                'es_field' => '卸任原因',
                'description' => '卸任原因（例: 轉任立法委員、當選無效、死亡；查無資料時為空字串）',
                'type' => 'string',
            ],
            '繼任人姓名' => [
                'es_field' => '繼任人姓名',
                'description' => '遞補/補選繼任人姓名，查無資料時為空字串',
                'type' => 'string',
            ],
            '卸任來源網址' => [
                'es_field' => '卸任來源網址',
                'description' => '卸任/遞補資訊的中選會罷免補選公告原文連結，查無資料時為空字串',
                'type' => 'string',
            ],
            '原任者姓名' => [
                'es_field' => '原任者姓名',
                'description' => '當選狀態為遞補/補選當選時，被取代的原任者姓名，查無資料時為空字串',
                'type' => 'string',
            ],
            '原任者卸任日' => [
                'es_field' => '原任者卸任日',
                'description' => '原任者卸任日期（ISO格式，查無資料時為空字串）',
                'type' => 'string',
            ],
            '原任者卸任原因' => [
                'es_field' => '原任者卸任原因',
                'description' => '原任者卸任原因，查無資料時為空字串',
                'type' => 'string',
            ],
            '原任者卸任來源網址' => [
                'es_field' => '原任者卸任來源網址',
                'description' => '原任者卸任資訊的中選會罷免補選公告原文連結，查無資料時為空字串',
                'type' => 'string',
            ],
        ];
    }

    public static function queryFields()
    {
        return ['姓名', '黨籍', '區域', '選區別', '簡歷'];
    }

    public static function sortFields()
    {
        return ['屆次>', '姓名<'];
    }

    /** skill.md 這個型別的「使用提示」（給 AI agent 的查詢注意事項） */
    public static function skillNotes()
    {
        return [
            '某一屆的列表包含這一屆中途卸任的人（轉任、辭職、解職、死亡），也包含遞補的人；問「現在有哪些議員」「各黨幾席」時加 `現況=在任`，或用 `agg=現況` 區分',
            '`現況` 是「這一屆任期內有沒有中途卸任」，過去屆次沒有異動的人也是「在任」，不代表現在還在任；要知道目前在任與否，先用 `/terms?現任=true` 找出現任屆次再篩選',
            '`黨籍` 沒有政黨的寫法不統一（「無」「無黨籍」），統計時要合併；部分已卸任的議員沒有 `黨籍`，`agg=現況,黨籍` 會看不到他們',
            '`人物代碼` 跨屆、跨議會、跨中央地方都相同，`all` 查詢 `/councilors?人物代碼=…` 會一併找到立法院的紀錄；再用 `/candidates?人物代碼=…` 查歷次參選（含落選）',
        ];
    }

    public static function defaultLimit()
    {
        return 100;
    }

    public static function getReturnKey()
    {
        return 'councilors';
    }
}
