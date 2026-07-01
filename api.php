<?php
/**
 * ========================================================
 * GRAND IMPERIAL HOTEL - BACKEND REST API
 * Target Platform: PHP 7.4 - PHP 8.x + PDO
 * ========================================================
 */

// Sertakan file koneksi database
require_once 'config.php';

// Ambil parameter action dari query string (GET)
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Jika request mengirim JSON payload, decode isinya
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

// Jika action tidak ada di GET, coba ambil dari JSON payload
if (empty($action) && isset($input['action'])) {
    $action = $input['action'];
}

// Router API berdasarkan parameter "action"
switch ($action) {

    // ========================================================
    // 1. AUTENTIKASI LOGIN
    // ========================================================
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, "Metode HTTP harus POST", null, 405);
        }

        $email = isset($input['email']) ? trim($input['email']) : '';
        $password = isset($input['password']) ? trim($input['password']) : '';

        if (empty($email) || empty($password)) {
            sendResponse(false, "Email dan password wajib diisi!");
        }

        try {
            // Prepared statement untuk mencegah SQL Injection
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && $user['password'] === $password) { // Catatan: Untuk real-prod disarankan password_verify()
                sendResponse(true, "Login berhasil!", [
                    "email" => $user['email'],
                    "name" => $user['name'],
                    "role" => $user['role']
                ]);
            } else {
                sendResponse(false, "Email atau password salah!");
            }
        } catch (PDOException $e) {
            sendResponse(false, "Terjadi kesalahan sistem: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 2. AMBIL DAFTAR KAMAR (GET)
    // ========================================================
    case 'get_rooms':
        try {
            $stmt = $pdo->query("SELECT * FROM rooms ORDER BY room_number ASC");
            $rooms = $stmt->fetchAll();
            
            // Map keys agar sesuai dengan format frontend JS camelCase
            $formattedRooms = [];
            foreach ($rooms as $row) {
                $formattedRooms[] = [
                    "id" => (string)$row['id'],
                    "roomNumber" => $row['room_number'],
                    "type" => $row['type'],
                    "price" => (int)$row['price'],
                    "status" => $row['status']
                ];
            }

            sendResponse(true, "Data kamar berhasil diambil", $formattedRooms);
        } catch (PDOException $e) {
            sendResponse(false, "Gagal mengambil data kamar: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 3. TAMBAH ATAU EDIT DATA KAMAR (POST)
    // ========================================================
    case 'save_room':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, "Metode HTTP harus POST", null, 405);
        }

        $id = isset($input['id']) ? $input['id'] : '';
        $roomNumber = isset($input['roomNumber']) ? trim($input['roomNumber']) : '';
        $type = isset($input['type']) ? trim($input['type']) : '';
        $price = isset($input['price']) ? (int)$input['price'] : 0;
        $status = isset($input['status']) ? trim($input['status']) : 'Available';

        if (empty($roomNumber) || empty($type) || $price <= 0) {
            sendResponse(false, "Seluruh field data kamar wajib diisi dengan benar!");
        }

        try {
            if (!empty($id)) {
                // UPDATE kamar yang sudah ada
                $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, type = ?, price = ?, status = ? WHERE id = ?");
                $stmt->execute([$roomNumber, $type, $price, $status, $id]);
                sendResponse(true, "Kamar {$roomNumber} berhasil diperbarui!");
            } else {
                // Periksa apakah nomor kamar sudah digunakan sebelumnya
                $checkStmt = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ?");
                $checkStmt->execute([$roomNumber]);
                if ($checkStmt->fetch()) {
                    sendResponse(false, "Nomor kamar {$roomNumber} sudah terdaftar di sistem!");
                }

                // INSERT kamar baru
                $stmt = $pdo->prepare("INSERT INTO rooms (room_number, type, price, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$roomNumber, $type, $price, $status]);
                sendResponse(true, "Kamar {$roomNumber} berhasil ditambahkan!");
            }
        } catch (PDOException $e) {
            sendResponse(false, "Gagal menyimpan data kamar: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 4. HAPUS DATA KAMAR (POST)
    // ========================================================
    case 'delete_room':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, "Metode HTTP harus POST", null, 405);
        }

        $id = isset($input['id']) ? $input['id'] : '';

        if (empty($id)) {
            sendResponse(false, "ID kamar yang akan dihapus tidak valid!");
        }

        try {
            // Dapatkan info kamar sebelum dihapus untuk respon pesan
            $infoStmt = $pdo->prepare("SELECT room_number FROM rooms WHERE id = ?");
            $infoStmt->execute([$id]);
            $room = $infoStmt->fetch();

            if (!$room) {
                sendResponse(false, "Kamar tidak ditemukan!");
            }

            // Lakukan penghapusan (akan men-cascade baris reservasi terkait)
            $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
            $stmt->execute([$id]);

            sendResponse(true, "Kamar " . $room['room_number'] . " berhasil dihapus dari sistem!", [
                "roomNumber" => $room['room_number']
            ]);
        } catch (PDOException $e) {
            sendResponse(false, "Gagal menghapus kamar: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 5. CEPAT TOGGLE STATUS KAMAR (POST)
    // ========================================================
    case 'toggle_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, "Metode HTTP harus POST", null, 405);
        }

        $id = isset($input['id']) ? $input['id'] : '';

        if (empty($id)) {
            sendResponse(false, "ID kamar tidak valid!");
        }

        try {
            $stmt = $pdo->prepare("SELECT status, room_number FROM rooms WHERE id = ?");
            $stmt->execute([$id]);
            $room = $stmt->fetch();

            if (!$room) {
                sendResponse(false, "Kamar tidak ditemukan!");
            }

            // Tentukan status berikutnya
            $oldStatus = $room['status'];
            $newStatus = "Available";
            if ($oldStatus === "Available") {
                $newStatus = "Maintenance";
            } elseif ($oldStatus === "Maintenance" || $oldStatus === "Booked") {
                $newStatus = "Available";
            }

            $updateStmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
            $updateStmt->execute([$newStatus, $id]);

            sendResponse(true, "Status Kamar " . $room['room_number'] . " diubah ke {$newStatus}", [
                "id" => $id,
                "status" => $newStatus
            ]);
        } catch (PDOException $e) {
            sendResponse(false, "Gagal mengubah status kamar: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 6. AMBIL DAFTAR RIWAYAT RESERVASI (GET)
    // ========================================================
    case 'get_reservations':
        try {
            $stmt = $pdo->query("SELECT * FROM reservations ORDER BY created_at DESC");
            $rsv = $stmt->fetchAll();

            $formattedRsv = [];
            foreach ($rsv as $row) {
                $formattedRsv[] = [
                    "id" => $row['id'],
                    "roomNumber" => $row['room_number'],
                    "customerName" => $row['customer_name'],
                    "checkIn" => $row['check_in'],
                    "checkOut" => $row['check_out'],
                    "guests" => (int)$row['guests'],
                    "totalPrice" => (int)$row['total_price']
                ];
            }

            sendResponse(true, "Data reservasi berhasil diambil", $formattedRsv);
        } catch (PDOException $e) {
            sendResponse(false, "Gagal mengambil data reservasi: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 7. SIMPAN RESERVASI BARU & SET KAMAR BOOKED (POST)
    // ========================================================
    case 'save_reservation':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, "Metode HTTP harus POST", null, 405);
        }

        $id = isset($input['id']) ? trim($input['id']) : '';
        $roomNumber = isset($input['roomNumber']) ? trim($input['roomNumber']) : '';
        $customerName = isset($input['customerName']) ? trim($input['customerName']) : '';
        $checkIn = isset($input['checkIn']) ? trim($input['checkIn']) : '';
        $checkOut = isset($input['checkOut']) ? trim($input['checkOut']) : '';
        $guests = isset($input['guests']) ? (int)$input['guests'] : 1;
        $totalPrice = isset($input['totalPrice']) ? (int)$input['totalPrice'] : 0;

        if (empty($id) || empty($roomNumber) || empty($customerName) || empty($checkIn) || empty($checkOut) || $totalPrice <= 0) {
            sendResponse(false, "Seluruh field data reservasi wajib diisi dengan benar!");
        }

        try {
            // Mulai database transaction agar kedua operasi konsisten
            $pdo->beginTransaction();

            // 1. Simpan Reservasi Baru
            $stmt = $pdo->prepare("INSERT INTO reservations (id, room_number, customer_name, check_in, check_out, guests, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $roomNumber, $customerName, $checkIn, $checkOut, $guests, $totalPrice]);

            // 2. Set status kamar menjadi 'Booked'
            $updateStmt = $pdo->prepare("UPDATE rooms SET status = 'Booked' WHERE room_number = ?");
            $updateStmt->execute([$roomNumber]);

            $pdo->commit();
            sendResponse(true, "Reservasi {$id} berhasil dikonfirmasi dan kamar {$roomNumber} telah terpesan!", [
                "id" => $id,
                "roomNumber" => $roomNumber
            ]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            sendResponse(false, "Gagal memproses reservasi: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 8. BATALKAN RESERVASI & SET KAMAR AVAILABLE (POST)
    // ========================================================
    case 'cancel_booking':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, "Metode HTTP harus POST", null, 405);
        }

        $id = isset($input['id']) ? trim($input['id']) : '';

        if (empty($id)) {
            sendResponse(false, "ID reservasi tidak valid!");
        }

        try {
            // Cari data nomor kamar terkait reservasi ini
            $stmt = $pdo->prepare("SELECT room_number FROM reservations WHERE id = ?");
            $stmt->execute([$id]);
            $res = $stmt->fetch();

            if (!$res) {
                sendResponse(false, "Data reservasi tidak ditemukan!");
            }

            $roomNumber = $res['room_number'];

            $pdo->beginTransaction();

            // 1. Hapus reservasi
            $deleteStmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
            $deleteStmt->execute([$id]);

            // 2. Set status kamar kembali menjadi 'Available'
            $updateStmt = $pdo->prepare("UPDATE rooms SET status = 'Available' WHERE room_number = ?");
            $updateStmt->execute([$roomNumber]);

            $pdo->commit();
            sendResponse(true, "Reservasi {$id} berhasil dibatalkan dan status kamar {$roomNumber} kembali tersedia.", [
                "id" => $id,
                "roomNumber" => $roomNumber
            ]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            sendResponse(false, "Gagal membatalkan reservasi: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // 9. RESET DATABASE KE DEFAULT (POST) - Untuk Keperluan QA Testing
    // ========================================================
    case 'reset_data':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, "Metode HTTP harus POST", null, 405);
        }

        try {
            $pdo->beginTransaction();

            // Hapus semua data
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
            $pdo->exec("TRUNCATE TABLE reservations;");
            $pdo->exec("TRUNCATE TABLE rooms;");
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

            // Seed data baru
            $pdo->exec("INSERT INTO rooms (id, room_number, type, price, status) VALUES
                (1, '101', 'Standard', 350000, 'Available'),
                (2, '202', 'Deluxe', 600000, 'Available'),
                (3, '303', 'Suite', 1200000, 'Available'),
                (4, '404', 'Family', 950000, 'Available'),
                (5, '505', 'Suite', 1500000, 'Maintenance')
            ");

            $pdo->exec("INSERT INTO reservations (id, room_number, customer_name, check_in, check_out, guests, total_price) VALUES
                ('RSV-9842', '202', 'Najwa Dewi', '2026-07-01', '2026-07-03', 2, 1200000)
            ");

            $pdo->exec("UPDATE rooms SET status = 'Booked' WHERE room_number = '202';");

            $pdo->commit();
            sendResponse(true, "Database berhasil direset ke data default uji coba!");
        } catch (PDOException $e) {
            $pdo->rollBack();
            sendResponse(false, "Gagal melakukan reset database: " . $e->getMessage(), null, 500);
        }
        break;

    // ========================================================
    // DEFAULT ROUTE (Action Tidak Dikenal)
    // ========================================================
    default:
        sendResponse(false, "Endpoint API tidak ditemukan / parameter action salah!", null, 404);
        break;
}

/**
 * Helper function untuk mengirim respon JSON yang seragam
 */
function sendResponse($success, $message, $data = null, $httpCode = 200) {
    http_response_code($httpCode);
    $response = [
        "success" => $success,
        "message" => $message
    ];
    if ($data !== null) {
        $response["data"] = $data;
    }
    echo json_encode($response);
    exit();
}
