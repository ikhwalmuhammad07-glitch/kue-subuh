
<?php
require_once "midtrans_config.php";

$orderId = "TES-VA-" . time();

$params = [
    "payment_type" => "bank_transfer",

    "transaction_details" => [
        "order_id" => $orderId,
        "gross_amount" => 5000
    ],

    "bank_transfer" => [
        "bank" => "bca"
    ],

    "customer_details" => [
        "first_name" => "Tes Kue Subuh",
        "email" => "test@kuesubuh.com"
    ]
];

try {
    $response = \Midtrans\CoreApi::charge($params);

    echo "<h2>Virtual Account Berhasil Dibuat</h2>";

    echo "<p>Order ID: " . htmlspecialchars($orderId) . "</p>";

    if (!empty($response->va_numbers[0]->va_number)) {
        echo "<p>Bank: BCA</p>";
        echo "<h3>Nomor VA: " .
            htmlspecialchars($response->va_numbers[0]->va_number) .
            "</h3>";
    } else {
        echo "<pre>" .
            htmlspecialchars(json_encode($response, JSON_PRETTY_PRINT)) .
            "</pre>";
    }

} catch (Throwable $e) {
    echo "Gagal membuat VA: " .
        htmlspecialchars($e->getMessage());
}
