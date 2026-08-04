<?php
/**
 * Booking endpoint: validates the ticket form, saves it to MySQL,
 * then sends a WhatsApp confirmation via the Meta Cloud API.
 * See config.php for the credentials this needs before it will work.
 */

require __DIR__ . '/config.php';
header('Content-Type: application/json');

function respond(bool $ok, string $message, array $extra = []): void {
    echo json_encode(array_merge(['success' => $ok, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond(false, 'Invalid request method.');
}

$pickup   = trim($_POST['pickup'] ?? '');
$drop     = trim($_POST['drop'] ?? '');
$date     = trim($_POST['date'] ?? '');
$time     = trim($_POST['time'] ?? '');
$tripType = trim($_POST['triptype'] ?? '');
$phone    = trim($_POST['phone'] ?? '');

if ($pickup === '' || $drop === '' || $date === '' || $time === '' || $tripType === '' || $phone === '') {
    respond(false, 'Please fill in all fields.');
}

$cleanPhone = preg_replace('/[\s\-]/', '', $phone);
if (!preg_match('/^\+?[0-9]{10,15}$/', $cleanPhone)) {
    respond(false, 'Please enter a valid phone number.');
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    error_log('Zuway DB connection failed: ' . $e->getMessage());
    respond(false, 'Something went wrong on our end. Please call the dispatch desk instead.');
}

$stmt = $pdo->prepare(
    'INSERT INTO bookings (pickup, drop_location, travel_date, travel_time, trip_type, phone, created_at)
     VALUES (:pickup, :drop, :date, :time, :trip_type, :phone, NOW())'
);
$stmt->execute([
    ':pickup'    => $pickup,
    ':drop'      => $drop,
    ':date'      => $date,
    ':time'      => $time,
    ':trip_type' => $tripType,
    ':phone'     => $phone,
]);

$bookingId = (int) $pdo->lastInsertId();

$details = [
    'pickup'     => $pickup,
    'drop'       => $drop,
    'date'       => $date,
    'time'       => $time,
    'trip_type'  => $tripType,
    'booking_id' => $bookingId,
];

$waSent = send_whatsapp_message($cleanPhone, $details);

if (WA_ADMIN_NUMBER) {
    send_whatsapp_message(WA_ADMIN_NUMBER, $details, true);
}

if ($waSent) {
    $pdo->prepare('UPDATE bookings SET whatsapp_sent = 1 WHERE id = :id')
        ->execute([':id' => $bookingId]);
}

respond(true, "Booking received! We'll confirm your fare on WhatsApp shortly.", [
    'booking_id'    => $bookingId,
    'whatsapp_sent' => $waSent,
]);

/**
 * Sends a WhatsApp message via the Meta Cloud API.
 * Uses an approved template if WA_TEMPLATE_NAME is set (required for
 * business-initiated messages outside the 24h customer-service window);
 * otherwise falls back to a plain text message.
 */
function send_whatsapp_message(string $to, array $details, bool $isAdminCopy = false): bool {
    if (strlen($to) === 10) {
        $to = '91' . $to; // default to India country code if none supplied
    }

    $url = 'https://graph.facebook.com/' . WA_API_VERSION . '/' . WA_PHONE_NUMBER_ID . '/messages';

    if (WA_TEMPLATE_NAME) {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => WA_TEMPLATE_NAME,
                'language' => ['code' => WA_TEMPLATE_LANG],
                'components' => [[
                    'type' => 'body',
                    'parameters' => [
                        ['type' => 'text', 'text' => $details['pickup'] . ' -> ' . $details['drop']],
                        ['type' => 'text', 'text' => $details['date'] . ' ' . $details['time']],
                        ['type' => 'text', 'text' => $details['trip_type']],
                    ],
                ]],
            ],
        ];
    } else {
        $text = $isAdminCopy
            ? "New Zuway booking #{$details['booking_id']}\n"
              . "Trip: {$details['trip_type']}\n"
              . "{$details['pickup']} → {$details['drop']}\n"
              . "{$details['date']} {$details['time']}"
            : "Hi! Your Zuway booking is confirmed.\n"
              . "Trip: {$details['trip_type']}\n"
              . "Pickup: {$details['pickup']}\n"
              . "Drop: {$details['drop']}\n"
              . "Date/Time: {$details['date']} {$details['time']}\n"
              . "Booking ID: #{$details['booking_id']}\n"
              . "We'll share your fare and driver details shortly.";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['body' => $text],
        ];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . WA_ACCESS_TOKEN,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        error_log('Zuway WhatsApp send failed (' . $httpCode . '): ' . $response);
        return false;
    }
    return true;
}
