<?php
session_start();

// CONFIG
$secretKey = "sk_live_2e8448eabb60e1842d6d963edbf30d7919f2410d"; // Replace with your Paystack secret key

// Check required data
if (!isset($_GET['reference']) || !isset($_GET['amount'])) {
    die("Invalid parameters");
}

$reference = $_GET['reference'];
$rawAmount = $_GET['amount']; // in Naira

// Connect to DB
$conn = new mysqli("localhost", "root", "", "pecunia");
if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

// Check if already verified
$check = $conn->prepare("SELECT id FROM deposits WHERE reference = ?");
$check->bind_param("s", $reference);
$check->execute();
$res = $check->get_result();
if ($res->num_rows > 0) {
    die("Payment already verified.");
}

// === VERIFY FROM PAYSTACK ===
$curl = curl_init();
curl_setopt_array($curl, array(
  CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . $reference,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER => [
    "Authorization: Bearer $secretKey",
    "Cache-Control: no-cache"
  ],
));

$response = curl_exec($curl);
$err = curl_error($curl);
curl_close($curl);

if ($err) {
    die("cURL Error: $err");
}

$result = json_decode($response, true);

if (!$result['status'] || $result['data']['status'] !== 'success') {
    die("Payment verification failed.");
}

// === Payment Verified ===
$verifiedAmount = $result['data']['amount'] / 100; // Convert from kobo
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) die("User not logged in");

// === DETERMINE DASHBOARD REFLECTION ===
$credited = 0;
if ($verifiedAmount >= 5000 && $verifiedAmount <= 6000) $credited = 1000;
else if ($verifiedAmount >= 7000 && $verifiedAmount <= 10000) $credited = 5000;
else $credited = $verifiedAmount; // Default: full

// === SAVE TO deposits TABLE ===
$stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, credited, reference, status) VALUES (?, ?, ?, ?, 'success')");
$stmt->bind_param("iids", $user_id, $verifiedAmount, $credited, $reference);
$stmt->execute();

// === UPDATE USER BALANCE ===
$update = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
$update->bind_param("di", $credited, $user_id);
$update->execute();

// Redirect or show success
echo "<h2 style='color:lime;background:#111;padding:20px;border-radius:10px;'>✅ Deposit of ₦" . number_format($verifiedAmount) . " verified!<br>
Dashboard credited: ₦" . number_format($credited) . "</h2>";
echo "<a href='dashboard.php' style='color:#0ff;font-size:18px; background:#111; width:100%;height:100vh; padding:5px;'>← Go back to Dashboard</a>";
?>
