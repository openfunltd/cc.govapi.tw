<?php

class CCAPI_Type_MeetVideo extends CCAPI_Type
{
    public static function getTypeSubject()
    {
        return '會議錄影';
    }

    /**
     * 議會的會議錄影，一支影片（或一個發言片段）一筆，與 meet 多對一（透過「會議代碼」）。
     * 對不到會議的影片也會收錄（會議代碼為 null，對應方式說明原因）。
     * ES Document ID：{影片代碼}（例：tnn-yt-dQw4w9WgXcQ）
     * 路徑：/meet_video/{影片代碼}
     */
    public static function getIdFieldsInfo()
    {
        return [
            '影片代碼' => [
                'path_name' => 'code',
                'type' => 'string',
                'example' => 'ttt-yt-yqX0uYYQRjU',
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
                'description' => '議會代碼（例: tnn）',
                'type' => 'string',
            ],
            '屆' => [
                'es_field' => '屆',
                'description' => '屆次（有對到會議時取會議的場次，否則依日期推）',
                'type' => 'integer',
            ],
            '會議代碼' => [
                'es_field' => '會議代碼',
                'description' => '對應的會議代碼（meet 的「代碼」），對不到會議時沒有值',
                'type' => 'string',
            ],
            '日期' => [
                'es_field' => '日期',
                'description' => '會議日期',
                'type' => 'string',
            ],
            '平台' => [
                'es_field' => '平台',
                'description' => '影片平台（youtube、vod、facebook…）',
                'type' => 'string',
            ],
            '會議類別' => [
                'es_field' => '會議類別',
                'description' => '大會、委員會、審查會、程序委員會、其他',
                'type' => 'string',
            ],
            '片段' => [
                'es_field' => '片段',
                'description' => 'false＝整場錄影；true＝單一議員發言片段',
                'type' => 'boolean',
            ],
            '對應信心' => [
                'es_field' => '對應信心',
                'description' => '對應到會議的信心：高、中、低',
                'type' => 'string',
            ],
        ];
    }

    public static function queryFields()
    {
        return ['標題', '會議名稱'];
    }

    public static function sortFields()
    {
        return [];
    }

    public static function defaultLimit()
    {
        return 20;
    }

    public static function getReturnKey()
    {
        return 'meet_videos';
    }
}
