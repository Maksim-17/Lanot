<?php
// onesignal-send.php — отправка push-уведомлений через REST API
function send_push_notification($headings, $contents, $url = null, $external_id = null) {
    $app_id = '491080aa-d4af-49df-88ad-6ae941207205';
    $rest_api_key = 'os_v2_app_jeiibkwuv5e57cfnnluucidsau2ncaddresum6mzt5kkez6kdadpfwputufke3bybiy4b47e6nsl74vlzlko4zoei4dlpvtiqlq6c6i';
if (!$rest_api_key) {
    error_log('ONESIGNAL_API_KEY не задан');
} → Keys & IDs → REST API Key

    $fields = [
        'app_id' => $app_id,
        'headings' => ['en' => $headings],
        'contents' => ['en' => $contents],
        'url' => $url,
    ];

    if ($external_id) {
        $fields['include_external_user_ids'] = [$external_id];
    } else {
        $fields['included_segments'] = ['All'];
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://onesignal.com/api/v1/notifications');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json; charset=utf-8',
        'Authorization: Basic ' . $rest_api_key,
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);

    return $response;
}