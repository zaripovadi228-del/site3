<?php
header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    echo json_encode([
        'success' => false,
        'message' => 'Пустые или некорректные данные'
    ]);
    exit;
}

$clientName = trim($data['clientName'] ?? '');
$clientPhone = trim($data['clientPhone'] ?? '');
$clientComment = trim($data['clientComment'] ?? '');
$order = $data['order'] ?? null;

if ($clientName === '' || $clientPhone === '' || !$order || empty($order['items'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Не заполнены обязательные поля'
    ]);
    exit;
}

// === НАСТРОЙКИ TELEGRAM ===
$botToken = '8775867056:AAGcIq5gqzEi4kFfCByHWVwnY09alNn8KP4';
$chatId   = '625782547';

// Номер заявки
$orderNumber = 'KF-' . date('Ymd-His') . '-' . random_int(100, 999);

function money_ru($value) {
    return number_format((float)$value, 2, ',', ' ') . ' ₽';
}

function escape_html($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Формируем красивое сообщение
$message = '';
$message .= "🪵 <b>Новый заказ на крашеные фасады</b>\n";
$message .= "━━━━━━━━━━━━━━━━━━\n";
$message .= "📌 <b>Номер заявки:</b> " . escape_html($orderNumber) . "\n";
$message .= "👤 <b>Клиент:</b> " . escape_html($clientName) . "\n";
$message .= "📞 <b>Телефон:</b> " . escape_html($clientPhone) . "\n";

if ($clientComment !== '') {
    $message .= "💬 <b>Комментарий:</b> " . escape_html($clientComment) . "\n";
}

$message .= "━━━━━━━━━━━━━━━━━━\n";
$message .= "📋 <b>Состав заказа:</b>\n\n";

foreach ($order['items'] as $index => $item) {
    $num = $index + 1;

    $w = escape_html($item['w'] ?? '');
    $h = escape_html($item['h'] ?? '');
    $qty = escape_html($item['qty'] ?? '');
    $sidesLabel = escape_html($item['sidesLabel'] ?? ($item['sides'] ?? ''));
    $typeLabel = escape_html($item['typeLabel'] ?? ($item['type'] ?? ''));
    $millingName = escape_html($item['millingName'] ?? '');
    $area = number_format((float)($item['area'] ?? 0), 3, ',', ' ');
    $paintRate = money_ru($item['paintRate'] ?? 0) . '/м²';
    $millingRate = money_ru($item['millingPrice'] ?? 0) . '/м²';
    $paintSum = money_ru($item['paintSum'] ?? 0);
    $millingSum = money_ru($item['millingSum'] ?? 0);
    $lineTotal = money_ru($item['lineTotal'] ?? 0);

    $message .= "🔹 <b>Позиция {$num}</b>\n";
    $message .= "Размер: {$w} × {$h} мм\n";
    $message .= "Количество: {$qty} шт.\n";
    $message .= "Покраска: {$sidesLabel}\n";
    $message .= "Тип: {$typeLabel}\n";
    $message .= "Ставка покраски: {$paintRate}\n";
    $message .= "Фрезеровка: {$millingName}\n";
    $message .= "Ставка фрезеровки: {$millingRate}\n";
    $message .= "Площадь: {$area} м²\n";
    $message .= "Покраска: {$paintSum}\n";
    $message .= "Фрезеровка: {$millingSum}\n";
    $message .= "➡️ <b>Итого по позиции: {$lineTotal}</b>\n\n";
}

$totalArea = number_format((float)($order['totalArea'] ?? 0), 3, ',', ' ');
$sumBase = money_ru($order['sumBase'] ?? 0);
$sumMilling = money_ru($order['sumMilling'] ?? 0);
$sumPacking = money_ru($order['sumPacking'] ?? 0);
$total = money_ru($order['total'] ?? 0);

$message .= "━━━━━━━━━━━━━━━━━━\n";
$message .= "📊 <b>Итоги:</b>\n";
$message .= "Площадь: {$totalArea} м²\n";
$message .= "Покраска: {$sumBase}\n";
$message .= "Фрезеровка: {$sumMilling}\n";
$message .= "Упаковка: {$sumPacking}\n";
$message .= "💰 <b>К оплате: {$total}</b>\n";

// Отправка в Telegram
$url = "https://api.telegram.org/bot{$botToken}/sendMessage";

$postFields = [
    'chat_id' => $chatId,
    'text' => $message,
    'parse_mode' => 'HTML',
    'disable_web_page_preview' => true
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo json_encode([
        'success' => false,
        'message' => 'Ошибка cURL: ' . $curlError
    ]);
    exit;
}

$responseData = json_decode($response, true);

if ($httpCode === 200 && !empty($responseData['ok'])) {
    echo json_encode([
        'success' => true,
        'orderNumber' => $orderNumber
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Telegram API error',
        'telegram_response' => $responseData
    ]);
}