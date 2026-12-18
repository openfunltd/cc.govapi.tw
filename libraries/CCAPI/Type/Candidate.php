<?php

class CCAPI_Type_Candidate extends CCAPI_Type
{
    public static function getTypeSubject()
    {
        return '候選人';
    }

    /**
     * ES Document ID：{代碼}（衍生欄位，見 import-candidate.php 說明）
     * 路徑：/candidate/{代碼}
     */
    public static function getIdFieldsInfo()
    {
        return [
            '代碼' => [
                'path_name' => 'code',
                'type' => 'string',
                'example' => 'ELC-T1-99:63000-1:1',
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
                'description' => '議會代碼（例: tpe），從縣市名稱解析；查不到對應議會時沒有這個欄位',
                'type' => 'string',
            ],
            '年份' => [
                'es_field' => '年份',
                'description' => '選舉年份（民國年，例: 111）',
                'type' => 'integer',
            ],
            '縣市' => [
                'es_field' => '縣市.keyword',
                'description' => '候選人所屬縣市（來源原始名稱，較舊資料可能是改制前的舊縣名，例: 桃園縣）',
                'type' => 'string',
            ],
            '姓名' => [
                'es_field' => '姓名.keyword',
                'description' => '候選人姓名（少數是依名單補正過的，原文見 note）',
                'type' => 'string',
            ],
            '候選人代碼' => [
                'es_field' => '候選人代碼',
                'description' => '對應中選會選舉資料庫的候選人代碼，可跟 councilor 的「參選代碼」／「人物代碼」比對是否當選；查無此代碼代表沒有比對到候選人名單（仍有學經歷/政見等內容，只是不能 join）',
                'type' => 'string',
            ],
            '人物代碼' => [
                'es_field' => '人物代碼',
                'description' => '同一人歷次參選（不限選舉類型，也不限有沒有當選）共用的代碼，可用來查詢某人所有屆期的候選人紀錄，包含落選的次數；跟 councilor 的「人物代碼」是同一套代碼體系，當選過的人兩邊代碼相同；查無此代碼代表沒有比對到候選人名單（同「候選人代碼」缺值的情況）',
                'type' => 'string',
            ],
            '選舉代碼' => [
                'es_field' => '選舉代碼',
                'description' => '選舉代碼（例: ELC-T1-111）。要定位同一場選舉的所有候選人，需搭配「行政區代碼」「選區別」一起查（單一縣市可能有多個選舉區）',
                'type' => 'string',
            ],
            '行政區代碼' => [
                'es_field' => '行政區代碼',
                'description' => '候選人所屬縣市的行政區代碼（例: 63000）',
                'type' => 'string',
            ],
            '選區別' => [
                'es_field' => '選區別',
                'description' => '選舉區名稱（例: 第01選舉區），同一個縣市通常有多個同名選舉區跨不同選舉代碼，定位選區請用「選舉代碼＋行政區代碼＋選區別」三個欄位一起查',
                'type' => 'string',
            ],
            'code_match' => [
                'es_field' => 'code_match',
                'description' => '候選人代碼比對方式（可信度）：exact、name_only、subsequence、cjk 是高或中高；cell-image-row-anchor 是靠 OCR 姓名當錨點依列序推算，可信度較低；沒有這個欄位代表沒比對到',
                'type' => 'string',
                'enum' => ['exact', 'name_only', 'subsequence', 'cjk', 'cell-image-row-anchor'],
            ],
            '學歷來源' => [
                'es_field' => '學歷來源',
                'description' => '「學歷」欄位內容是否可用：text=PDF 文字層；text-garbled=亂碼、不可用；cell-image-vision、paddleocr=從圖片辨識出的文字（可用，準確度略低）；沒有這個欄位代表學歷是圖片或空白',
                'type' => 'string',
                'enum' => ['text', 'text-garbled', 'cell-image-vision', 'paddleocr'],
            ],
            '經歷來源' => [
                'es_field' => '經歷來源',
                'description' => '「經歷」欄位內容是否可用，規則同「學歷來源」',
                'type' => 'string',
                'enum' => ['text', 'text-garbled', 'cell-image-vision', 'paddleocr'],
            ],
            '政見來源' => [
                'es_field' => '政見來源',
                'description' => '「政見」欄位內容是否可用：text=PDF 文字層；text-garbled=亂碼、不可用；cell-image-vision、manifesto-image-vision（整欄是圖，最常見）、page-image-vision（整頁掃描）、paddleocr=從圖片辨識出的文字（可用，準確度略低）；沒有這個欄位代表政見是圖片或空白（見「政見圖路徑」）',
                'type' => 'string',
                'enum' => ['text', 'text-garbled', 'cell-image-vision', 'manifesto-image-vision', 'page-image-vision', 'paddleocr'],
            ],
            '得票排名' => [
                'es_field' => '得票排名',
                'description' => '候選人在自己選區的得票排名（1 為最高票）；沒有個人得票資料的（例如不分區政黨名單）沒有這個欄位',
                'type' => 'integer',
            ],
            '參選職位' => [
                'es_field' => '參選職位',
                'description' => '總統副總統、縣市首長、鄉鎮市長、代表、村里長選舉的參選職位（總統／副總統／省長／直轄市長／縣市長／鄉鎮市長／鄉鎮市民代表／山地原住民區長／山地原住民區民代表／村里長）；議員、立委、國大代表、省議員候選人沒有這個欄位。總統副總統的議會代碼是 ly，省長是 tpg',
                'type' => 'string',
                'enum' => ['總統', '副總統', '省長', '直轄市長', '縣市長', '鄉鎮市長', '鄉鎮市民代表', '山地原住民區長', '山地原住民區民代表', '村里長'],
            ],
            '鄉鎮市區' => [
                'es_field' => '鄉鎮市區',
                'description' => '鄉鎮市長、鄉鎮市民代表、山地原住民區長、區民代表、村里長候選人所屬鄉鎮市區（例: 中山區）；其他選舉沒有這個欄位',
                'type' => 'string',
            ],
            '鄉鎮市區代碼' => [
                'es_field' => '鄉鎮市區代碼',
                'description' => '鄉鎮市長、鄉鎮市民代表、山地原住民區長、區民代表、村里長候選人所屬鄉鎮市區的行政區代碼（8 碼，例: 63000040）；其他選舉沒有這個欄位',
                'type' => 'string',
            ],
            '村里' => [
                'es_field' => '村里',
                'description' => '村里長候選人參選的村里（例: 下埤里）；其他選舉沒有這個欄位',
                'type' => 'string',
            ],
            '選區範圍' => [
                'es_field' => '選區範圍',
                'description' => '議員選區包含的鄉鎮市區（例: 北投區、士林區；只含部分村里的標「（部分）」，原住民選區例: 平地原住民）；目前只有 115 年登記參選人有',
                'type' => 'string',
            ],
            '登記階段' => [
                'es_field' => '登記階段',
                'description' => '是否為選前「候選人登記名冊」階段的資料（true＝中選會公告的登記名單，還沒有候選人代碼、號次、政見，代碼以 REG- 開頭；正式候選人名冊公布後換成正式資料）',
                'type' => 'boolean',
            ],
            '當選' => [
                'es_field' => '當選',
                'description' => '是否當選（來自中選會 cand.csv 的當選註記，選舉當下的正式結果，不受議員後續離職/辭職影響——這比「查得到 councilor 記錄」更可靠，因為 councilor 資料若議員中途離職會直接消失整筆記錄）',
                'type' => 'boolean',
            ],
        ];
    }

    public static function queryFields()
    {
        return ['姓名', '學歷', '經歷', '政見'];
    }

    public static function sortFields()
    {
        return ['年份>'];
    }

    /** skill.md 這個型別的「使用提示」（給 AI agent 的查詢注意事項） */
    public static function skillNotes()
    {
        return [
            '`選舉代碼` 格式是 `ELC-{種類}-{年}`：C1 直轄市長、C2 縣市長、T1 直轄市議員、T2 縣市議員、D1 直轄市山地原住民區長、D2 鄉鎮市長、R1 直轄市山地原住民區民代表、R2 鄉鎮市民代表、V0 村里長、L0 立法委員、P0 總統副總統、P9 省長、T9 省議員、N0 國大代表。年是民國年，但 L0、P0 是屆次（例 `ELC-L0-11` 是 113 年立委選舉）；`BEL-` 開頭是補選。也可以取 `選舉名稱` 欄位看中文名稱',
            '查某選區開票結果：用議會子網域加 `選舉代碼＋選區別`，例 `https://tnn.cc.govapi.tw/api/candidates?選舉代碼=ELC-T1-115&選區別=第01選舉區&sort=得票排名<&limit=20&output_fields=姓名&output_fields=得票數&output_fields=得票率&output_fields=當選&output_fields=其他欄位.推薦之政黨`',
            '常用回傳欄位（不能篩選，但可以放進 `output_fields`）：`選舉名稱`、`號次`、`得票數`、`得票率`、`學歷`、`經歷`、`政見`；政黨在 `其他欄位.推薦之政黨`，性別、出生年月日也在 `其他欄位` 底下（`output_fields` 可以用點號取巢狀欄位）',
            '議員、立委、國大代表、省議員候選人沒有 `參選職位`；多層 `agg` 某一層缺值的文件不會出現在結果裡，所以 `agg=選舉代碼,參選職位` 會漏掉議員選舉，請先單層分群',
            '選舉代碼還有兩種變體：重行選舉在後面加行政區代碼（例 111 年嘉義市長是 `ELC-C2-111-10020`）；補選是 `BEL-{種類}-{原選舉年}:{投票日}:{行政區代碼}`（例 `BEL-V0-111:20240928:64000050084`），**補選的 `年份` 是原選舉年，不是投票年**，查某段期間的補選要用原選舉年篩選再看代碼裡的投票日。跨年比較縣市長等職位時，用 `參選職位=縣市長&參選職位=直轄市長&年份=111&年份=115&當選=true` 比用選舉代碼不容易漏',
            '`其他欄位.推薦之政黨` 沒有政黨的寫法不統一（「無」「無黨籍及未經政黨推薦」），比較時要合併',
        ];
    }

    public static function defaultLimit()
    {
        return 100;
    }

    public static function getReturnKey()
    {
        return 'candidates';
    }
}
