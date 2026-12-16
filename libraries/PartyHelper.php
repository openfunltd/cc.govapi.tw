<?php

/**
 * 政黨黨徽：歐噴資料庫整理的內政部政黨黨徽（32×32 透明背景 PNG），檔名是內政部政黨編號
 * （tw.gov.moi~ref~party 的「政黨編號」）。黨徽著作權、商標權屬各政黨，只用來標示黨籍、不修改圖形；
 * 頁面要標「CC-BY 歐噴資料庫, 內政部」（見 SOURCE_LABEL）。
 */
class PartyHelper
{
    const ICON_URL = 'https://lydata.ronny-s3.click/party-icon/%d.png';
    const SOURCE_LABEL = '黨徽來源：CC-BY 歐噴資料庫, 內政部';

    // 議員資料「黨籍」寫法 → 內政部政黨編號；只列有黨徽的政黨（農民黨、建國黨、工教聯盟沒有黨徽）。
    // 內政部名稱跟議員資料不一定一樣：台灣團結聯盟在內政部叫「台聯黨」，綠黨是「台灣綠黨」
    const ID = [
        '中國國民黨' => 1,
        '民主進步黨' => 16,
        '台灣民眾黨' => 350,
        '親民黨' => 90,
        '新黨' => 74,
        '台灣團結聯盟' => 95,
        '臺灣團結聯盟' => 95,
        '台聯黨' => 95,
        '無黨團結聯盟' => 106,
        '時代力量' => 267,
        '台灣基進' => 303,
        '民國黨' => 268,
        '勞動黨' => 15,
        '綠黨' => 79,
        '台灣綠黨' => 79,
        '社會民主黨' => 269,
        '中國民眾黨' => 10,
        '公民黨' => 73,
        '正神名黨' => 375,
    ];

    public static function iconUrl(?string $party): ?string
    {
        $id = self::ID[trim((string) $party)] ?? null;
        return $id ? sprintf(self::ICON_URL, $id) : null;
    }

    // 黨籍文字前面的小黨徽；沒有黨徽的政黨（含無黨籍）回傳空字串
    public static function icon(?string $party, int $size = 16): string
    {
        $url = self::iconUrl($party);
        if (!$url) {
            return '';
        }
        return sprintf('<img src="%s" alt="" title="%s" width="%d" height="%d" loading="lazy" style="vertical-align:-0.15em" class="me-1">',
            htmlspecialchars($url), htmlspecialchars(trim((string) $party)), $size, $size);
    }

    // 頁面上有沒有出現任何黨徽（決定要不要顯示來源標示）
    public static function anyIcon(iterable $records): bool
    {
        foreach ($records as $r) {
            if (self::iconUrl($r->{'黨籍'} ?? null)) {
                return true;
            }
        }
        return false;
    }
}
