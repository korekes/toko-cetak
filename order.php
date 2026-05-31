<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

 $midtrans = null;
if (file_exists(__DIR__ . '/config/midtrans.php')) {
    require_once __DIR__ . '/config/midtrans.php';
}

 $pageTitle = 'Pesan Cetak - Arafah Printing';
 $selected_product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
 $error   = '';
 $success = '';
 $snapToken   = null;
 $newOrderId  = null;
 $orderTotal  = 0;

 $ONGKIR_RUMAH = 00;

 $stmt = $pdo->query("SELECT * FROM products ORDER BY nama ASC");
 $products = $stmt->fetchAll();

 $allSizes = [];
 $stmtSizes = $pdo->query("SELECT * FROM product_sizes ORDER BY product_id, is_default DESC, id ASC");
while ($row = $stmtSizes->fetch()) {
    $allSizes[$row['product_id']][] = $row;
}

 $allTiers = [];
try {
    $stmtTiers = $pdo->query("SELECT * FROM product_size_tiers ORDER BY product_size_id, min_qty ASC");
    if ($stmtTiers) {
        while ($tier = $stmtTiers->fetch()) {
            $allTiers[$tier['product_size_id']][] = $tier;
        }
    }
} catch (Exception $e) {
    // Tabel belum ada, biarkan $allTiers kosong
}

function getTierPrice($tiers, $sizeId, $qty, $basePrice) {
    if (empty($tiers[$sizeId])) return $basePrice;
    $applicable = $basePrice;
    foreach ($tiers[$sizeId] as $t) {
        if ($qty >= $t['min_qty']) {
            $applicable = $t['price'];
        }
    }
    return $applicable;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id        = (int)($_POST['product_id'] ?? 0);
    $size_id           = (int)($_POST['size_id'] ?? 0);
    $qty               = max(1, (int)($_POST['qty'] ?? 1));
    $catatan           = trim($_POST['catatan'] ?? '');
    $metode_pengiriman = $_POST['metode_pengiriman'] ?? 'ambil_tempat';
    $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? 'cash';

    $stmtP = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmtP->execute([$product_id]);
    $product = $stmtP->fetch();

    $stmtSz = $pdo->prepare("SELECT * FROM product_sizes WHERE id = ? AND product_id = ?");
    $stmtSz->execute([$size_id, $product_id]);
    $sizeInfo = $stmtSz->fetch();

    $requireFile = (int)($product['require_file'] ?? 1);
    $hasFile     = isset($_FILES['desain']) && $_FILES['desain']['error'] !== UPLOAD_ERR_NO_FILE;

    // 1. Validasi Input
    if (!$product)  { $error = 'Produk tidak ditemukan.'; }
    elseif (!$sizeInfo) { $error = 'Ukuran tidak valid.'; }
    elseif ($requireFile && !$hasFile) { $error = 'File desain wajib diupload untuk produk ini.'; }
    elseif (!in_array($metode_pengiriman, ['ambil_tempat', 'kirim_rumah'])) { $error = 'Metode pengiriman tidak valid.'; }
    elseif (!in_array($metode_pembayaran, ['cash', 'midtrans'])) { $error = 'Metode pembayaran tidak valid.'; }
    elseif ($metode_pengiriman === 'kirim_rumah' && empty($alamat_pengiriman)) { $error = 'Alamat pengiriman wajib diisi.'; }

    // 2. Proses Upload File (Jika tidak ada error validasi)
    $new_filename = ''; // Default kosong agar tidak error NULL di Database
    if (empty($error) && $hasFile) {
        $allowed_ext = ['pdf', 'ai', 'psd', 'jpg', 'jpeg', 'png', 'cdr', 'eps', 'svg'];
        $file     = $_FILES['desain'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_ext)) { 
            $error = 'Format file tidak didukung.'; 
        } elseif ($file['size'] > 10 * 1024 * 1024) { 
            $error = 'Ukuran file maks 10MB.'; 
        } else {
            $new_filename = uniqid('desain_') . '.' . $file_ext;
            $upload_path  = __DIR__ . '/uploads/' . $new_filename;
            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                $error = 'Gagal mengupload file. Pastikan folder uploads/ sudah ada dan bisa ditulis.';
                $new_filename = '';
            }
        }
    }

    // 3. Proses Simpan ke Database (Jika tidak ada error sama sekali)
    if (empty($error)) {
        try {
            $base_price = $sizeInfo['price'];
            $unit_price = getTierPrice($allTiers, $size_id, $qty, $base_price);
            $size_name  = $sizeInfo['size_name'];
            $subtotal   = $unit_price * $qty;
            $ongkir     = ($metode_pengiriman === 'kirim_rumah') ? $ONGKIR_RUMAH : 0;
            $total      = $subtotal + $ongkir;

            $is_paid = 0;
            $status  = 'menunggu';

            $stmtIns = $pdo->prepare("INSERT INTO orders
                (user_id, product_id, size_name, unit_price, qty, total, file_path, catatan,
                 metode_pengiriman, alamat_pengiriman, ongkir, biaya_admin, metode_pembayaran, is_paid, status)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,0,?,?,?)");
            $stmtIns->execute([
                $_SESSION['user_id'], $product_id, $size_name, $unit_price, $qty, $total,
                $new_filename, $catatan, $metode_pengiriman, $alamat_pengiriman,
                $ongkir, $metode_pembayaran, $is_paid, $status
            ]);
            
            $newOrderId  = $pdo->lastInsertId();
            $orderTotal  = $total;

            // 4. Proses Pembayaran
            if ($metode_pembayaran === 'cash') {
                $success = 'Pesanan berhasil! Silakan bayar saat mengambil pesanan.';
                $selected_product_id = 0;
            } elseif ($metode_pembayaran === 'midtrans') {
                if ($midtrans) {
                    $itemDetails = [
                        [
                            'id'       => 'PROD-' . $product_id,
                            'price'    => (int)$unit_price,
                            'quantity' => $qty,
                            'name'     => substr($product['nama'] . ' (' . $size_name . ')', 0, 50),
                        ]
                    ];
                    if ($ongkir > 0) {
                        $itemDetails[] = [
                            'id'       => 'ONGKIR',
                            'price'    => (int)$ongkir,
                            'quantity' => 1,
                            'name'     => 'Ongkos Kirim',
                        ];
                    }

                    $snapToken = $midtrans->getSnapToken([
                        'transaction_details' => [
                            'order_id'     => 'ORDER-' . $newOrderId . '-' . time(),
                            'gross_amount' => (int)$total,
                        ],
                        'customer_details' => [
                            'first_name' => $_SESSION['nama'] ?? 'Customer',
                            'email'      => $_SESSION['email'] ?? 'customer@example.com',
                        ],
                        'item_details' => $itemDetails
                    ]);
                } else {
                    $error = 'Sistem pembayaran online (Midtrans) belum dikonfigurasi.';
                }
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan sistem saat menyimpan pesanan: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

    <script>
        window.PRODUCT_SIZES      = <?= json_encode($allSizes, JSON_UNESCAPED_UNICODE) ?>;
        window.PRODUCT_TIERS      = <?= json_encode($allTiers, JSON_UNESCAPED_UNICODE) ?>;
        window.PRODUCT_REQUIRE_FILE = <?= json_encode(array_column(array_map(function($p){return['id'=>$p['id'],'rf'=>(int)($p['require_file']??1)];},$products),'rf','id')) ?>;
        window.SELECTED_PRODUCT_ID = <?= $selected_product_id ?>;
        window.ONGKIR_RUMAH       = <?= $ONGKIR_RUMAH ?>;
        window.MIDTRANS_SNAP_TOKEN = <?= $snapToken ? json_encode($snapToken) : 'null' ?>;
        window.NEW_ORDER_ID        = <?= $newOrderId ?? 'null' ?>;
    </script>

    <!-- Ditambahkan transition-colors duration-300 -->
    <div class="min-h-screen bg-gray-50 dark:bg-slate-900 py-8 px-4 transition-colors duration-300">
        <div class="max-w-6xl mx-auto">
            <div class="mb-6 fade-up">
                <a href="services.php" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-primary mb-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
                </a>
                <h1 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white">Form Pemesanan</h1>
            </div>

            <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 text-sm rounded-xl flex items-center gap-2 fade-up transition-colors duration-300">
                <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i> <?= $error ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 text-sm rounded-xl flex items-center gap-2 fade-up transition-colors duration-300">
                <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i> <?= $success ?>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="orderForm">
                <div class="flex flex-col lg:flex-row gap-6">

                    <!-- ===== KOLOM KIRI ===== -->
                    <div class="flex-1 min-w-0 space-y-5 fade-up">

                        <!-- Detail Pesanan -->
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-surface-border dark:border-slate-700 p-5 sm:p-6 shadow-sm dark:shadow-none transition-colors duration-300">
                            <h2 class="font-bold text-gray-900 dark:text-white mb-5 flex items-center gap-2 text-base">
                                <span class="w-7 h-7 bg-primary text-white rounded-lg flex items-center justify-center text-xs font-black">1</span>
                                Detail Pesanan
                            </h2>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pilih Produk <span class="text-primary">*</span></label>
                                    <select name="product_id" id="productSelect" required class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 bg-white dark:bg-slate-700 dark:text-white transition-colors">
                                        <option value="">-- Pilih produk --</option>
                                        <?php foreach ($products as $p): ?>
                                            <option value="<?= $p['id'] ?>" <?= $p['id'] == $selected_product_id ? 'selected' : '' ?>><?= htmlspecialchars($p['nama']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pilih Ukuran <span class="text-primary">*</span></label>
                                    <div id="sizeOptionsContainer" class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                        <div class="text-center py-8 text-gray-400 dark:text-gray-500 text-sm col-span-full">Pilih produk terlebih dahulu</div>
                                    </div>
                                    <input type="hidden" name="size_id" id="sizeIdInput" value="">
                                </div>
                                
                                <!-- Tier diskon info box (DITAMBAHKAN) -->
                                <div id="tierInfoBox" class="hidden mt-3 p-3 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl transition-colors duration-300"></div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jumlah Cetak <span class="text-primary">*</span></label>
                                    <div class="flex items-center gap-2">
                                        <button type="button" id="btnMinus" class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-gray-300 hover:bg-primary hover:text-white transition-all text-lg font-bold">-</button>
                                        <input type="number" name="qty" id="qtyInput" value="1" min="1" class="w-20 text-center py-2 border border-gray-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <button type="button" id="btnPlus" class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-gray-300 hover:bg-primary hover:text-white transition-all text-lg font-bold">+</button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center">
                                    Upload Desain
                                    <span id="uploadBadge" class="ml-1.5 text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400">Wajib</span>
                                </label>
                                    <div id="dropZone" class="file-drop-zone rounded-xl px-4 py-5 cursor-pointer hover:border-primary-dark min-h-[80px] flex items-center justify-center transition-colors duration-300">
                                        <input type="file" name="desain" id="fileInput" class="hidden">
                                        <div id="filePlaceholder" class="flex items-center gap-3">
                                            <i data-lucide="cloud-upload" class="w-7 h-7 text-primary/40"></i>
                                            <div class="text-left">
                                                <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Pilih file desain</p>
                                                <p id="uploadHint" class="text-[11px] text-gray-400 dark:text-gray-500">PDF, AI, PSD, JPG, PNG, CDR (Max 10MB)</p>
                                            </div>
                                        </div>
                                        <div id="filePreview" class="hidden flex items-center justify-between w-full">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <i data-lucide="file-check" class="w-7 h-7 text-green-500"></i>
                                                <div class="text-left min-w-0">
                                                    <p id="fileName" class="text-sm font-semibold text-gray-800 dark:text-gray-200 truncate"></p>
                                                    <p id="fileSize" class="text-[11px] text-gray-400 dark:text-gray-500"></p>
                                                </div>
                                            </div>
                                            <button type="button" id="removeFile" class="p-1 hover:bg-gray-100 dark:hover:bg-slate-700 rounded-lg text-gray-400 dark:text-gray-500 hover:text-red-500">
                                                <i data-lucide="x" class="w-5 h-5"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pengiriman -->
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-surface-border dark:border-slate-700 p-5 sm:p-6 shadow-sm dark:shadow-none transition-colors duration-300">
                            <h2 class="font-bold text-gray-900 dark:text-white mb-5 flex items-center gap-2 text-base">
                                <span class="w-7 h-7 bg-primary text-white rounded-lg flex items-center justify-center text-xs font-black">2</span>
                                Pengiriman
                            </h2>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <label class="delivery-option flex items-start gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all border-primary bg-primary/5 dark:border-primary dark:bg-primary/10">
                                    <input type="radio" name="metode_pengiriman" value="ambil_tempat" checked class="mt-0.5 accent-[#E57373]">
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-900 dark:text-white text-sm flex items-center gap-1.5"><i data-lucide="store" class="w-4 h-4 text-primary"></i> Ambil di Tempat</span>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">1-3 hari kerja</span>
                                            <span class="text-[10px] font-bold text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/30 px-1.5 py-0.5 rounded">GRATIS</span>
                                        </div>
                                    </div>
                                </label>
                                <label class="delivery-option flex items-start gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all border-gray-200 dark:border-slate-600 hover:border-primary/40 dark:hover:border-primary/40">
                                    <input type="radio" name="metode_pengiriman" value="kirim_rumah" class="mt-0.5 accent-[#E57373]">
                                    <div class="flex-1">
                                        <span class="font-bold text-gray-900 dark:text-white text-sm flex items-center gap-1.5"><i data-lucide="truck" class="w-4 h-4 text-primary"></i> Kirim ke Rumah</span>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">2-5 hari kerja</span>
                                            <span class="text-[10px] font-bold text-primary dark:text-primary bg-primary/10 dark:bg-primary/20 px-1.5 py-0.5 rounded">+Rp 15.000</span>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div id="addressField" class="mt-3 hidden">
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Alamat Lengkap <span class="text-primary">*</span></label>
                                <textarea name="alamat_pengiriman" id="alamatInput" rows="2"
                                    class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 resize-none transition-colors"
                                    placeholder="Nama penerima, No HP, Alamat lengkap, Kota, Kode Pos"></textarea>
                            </div>
                        </div>

                        <!-- Pembayaran -->
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-surface-border dark:border-slate-700 p-5 sm:p-6 shadow-sm dark:shadow-none transition-colors duration-300">
                            <h2 class="font-bold text-gray-900 dark:text-white mb-5 flex items-center gap-2 text-base">
                                <span class="w-7 h-7 bg-primary text-white rounded-lg flex items-center justify-center text-xs font-black">3</span>
                                Metode Pembayaran
                            </h2>
                            <div class="space-y-3">
                                <label class="pay-option flex items-start gap-4 p-4 border-2 rounded-xl cursor-pointer transition-all border-primary bg-primary/5 dark:border-primary dark:bg-primary/10">
                                    <input type="radio" name="metode_pembayaran" value="cash" class="mt-1 accent-[#E57373]" checked>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-gray-900 dark:text-white text-sm flex items-center gap-1.5"><i data-lucide="hand-coins" class="w-4 h-4 text-green-600 dark:text-green-400"></i> Bayar di Tempat</span>
                                            <span class="text-[10px] font-bold text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/30 px-2 py-0.5 rounded">GRATIS</span>
                                        </div>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Bayar tunai saat mengambil pesanan.</p>
                                    </div>
                                </label>
                                <label class="pay-option flex items-start gap-4 p-4 border-2 rounded-xl cursor-pointer transition-all border-gray-200 dark:border-slate-600 hover:border-primary/40 dark:hover:border-primary/40">
                                    <input type="radio" name="metode_pembayaran" value="midtrans" class="mt-1 accent-[#E57373]">
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between flex-wrap gap-2">
                                            <span class="font-bold text-gray-900 dark:text-white text-sm flex items-center gap-1.5"><i data-lucide="credit-card" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i> Bayar Online</span>
                                            <span class="text-[10px] font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 px-2 py-0.5 rounded">via Midtrans</span>
                                        </div>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 mb-2">Transfer bank, QRIS, GoPay, OVO, kartu kredit & lebih.</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            <?php
                                            $methods = [
                                                ['BCA','#003f8f','#fff'],['Mandiri','#003d7c','#f5a623'],
                                                ['BNI','#f15a22','#fff'],['BRI','#00529b','#fff'],
                                                ['QRIS','#6c3fc5','#fff'],['GoPay','#00ae4d','#fff'],
                                                ['OVO','#4c2a86','#fff'],['Dana','#1a8fe3','#fff'],
                                            ];
                                            foreach ($methods as $m):
                                            ?>
                                            <span class="px-2 py-0.5 rounded text-[9px] font-black" style="background:<?= $m[1] ?>;color:<?= $m[2] ?>"><?= $m[0] ?></span>
                                            <?php endforeach; ?>
                                            <span class="px-2 py-0.5 rounded text-[9px] font-black bg-gray-100 dark:bg-slate-600 text-gray-500 dark:text-gray-300">+lainnya</span>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div id="midtransInfoBox" class="mt-3 p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl text-xs text-blue-700 dark:text-blue-400 flex items-start gap-2 hidden transition-colors duration-300">
                                <i data-lucide="shield-check" class="w-4 h-4 flex-shrink-0 mt-0.5 text-blue-500 dark:text-blue-400"></i>
                                <span>Pembayaran diproses secara aman oleh <strong>Midtrans</strong>. Pesanan otomatis dikonfirmasi setelah pembayaran berhasil.</span>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-surface-border dark:border-slate-700 p-5 sm:p-6 shadow-sm dark:shadow-none transition-colors duration-300">
                            <h2 class="font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2 text-base">
                                <i data-lucide="message-square" class="w-5 h-5 text-primary"></i> Catatan
                            </h2>
                            <textarea name="catatan" rows="2"
                                class="w-full px-4 py-2.5 border border-gray-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 resize-none transition-colors"
                                placeholder="Contoh: cetak 2 sisi, kertas glossy, warna sesuai file..."></textarea>
                        </div>
                    </div>

                    <!-- ===== KOLOM KANAN: Ringkasan ===== -->
                    <div class="w-full lg:w-80 flex-shrink-0 fade-up" style="transition-delay:0.1s">
                        <div class="lg:sticky lg:top-24 space-y-4">
                            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-surface-border dark:border-slate-700 p-5 shadow-sm dark:shadow-none transition-colors duration-300">
                                <h2 class="font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2 text-base">
                                    <i data-lucide="receipt" class="w-5 h-5 text-primary"></i> Ringkasan
                                </h2>
                                <div class="space-y-2.5 text-sm">
                                    <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Produk</span><span id="summaryProduct" class="font-medium text-gray-800 dark:text-gray-200 text-right max-w-[55%] truncate">-</span></div>
                                    <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Ukuran</span><span id="summarySize" class="font-medium text-gray-800 dark:text-gray-200">-</span></div>
                                    <div class="flex justify-between text-gray-600 dark:text-gray-400 items-start"><span>Harga Satuan</span><span id="summaryPrice" class="font-medium text-gray-800 dark:text-gray-200 text-right">-</span></div>
                                    <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Jumlah</span><span id="summaryQty" class="font-medium text-gray-800 dark:text-gray-200">1</span></div>
                                    <hr class="border-gray-100 dark:border-slate-600">
                                    <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Subtotal</span><span id="summarySubtotal" class="font-semibold text-gray-800 dark:text-gray-200">Rp 0</span></div>
                                    <div class="flex justify-between text-gray-600 dark:text-gray-400"><span>Ongkir</span><span id="summaryShipping" class="font-semibold text-gray-800 dark:text-gray-200">Gratis</span></div>
                                    <hr class="border-dashed border-gray-200 dark:border-slate-600">
                                    <div class="flex justify-between items-center pt-1">
                                        <span class="font-bold text-gray-900 dark:text-white">Total</span>
                                        <span id="summaryTotal" class="text-xl font-black text-primary">Rp 0</span>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" id="submitBtn"
                                class="w-full py-3.5 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all shadow-lg shadow-primary/30 text-sm flex items-center justify-center gap-2">
                                <i data-lucide="send" class="w-4 h-4"></i>
                                <span id="submitLabel">Kirim Pesanan</span>
                            </button>

                            <p class="text-[11px] text-gray-400 dark:text-gray-500 text-center">
                                <i data-lucide="shield" class="w-3 h-3 inline"></i>
                                Data & pembayaran kamu aman dan terenkripsi
                            </p>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ===== Refs =====
    var productSelect   = document.getElementById('productSelect');
    var sizeContainer   = document.getElementById('sizeOptionsContainer');
    var sizeIdInput     = document.getElementById('sizeIdInput');
    var qtyInput        = document.getElementById('qtyInput');
    var btnMinus        = document.getElementById('btnMinus');
    var btnPlus         = document.getElementById('btnPlus');
    var deliveryOptions = document.querySelectorAll('input[name="metode_pengiriman"]');
    var addressField    = document.getElementById('addressField');
    var alamatInput     = document.getElementById('alamatInput');
    var paymentOptions  = document.querySelectorAll('input[name="metode_pembayaran"]');
    var midtransInfoBox = document.getElementById('midtransInfoBox');

    var summaryProduct  = document.getElementById('summaryProduct');
    var summarySize     = document.getElementById('summarySize');
    var summaryPrice    = document.getElementById('summaryPrice');
    var summaryQty      = document.getElementById('summaryQty');
    var summarySubtotal = document.getElementById('summarySubtotal');
    var summaryShipping = document.getElementById('summaryShipping');
    var summaryTotal    = document.getElementById('summaryTotal');
    var submitLabel     = document.getElementById('submitLabel');

    var currentPrice  = 0;
    var currentSizeId = null;

    function formatRp(n) {
        return 'Rp ' + parseInt(n).toLocaleString('id-ID');
    }

    function updateFileUploadUI() {
        var pid         = productSelect.value;
        var rf          = (window.PRODUCT_REQUIRE_FILE || {});
        var requireFile = pid && rf[pid] !== undefined ? rf[pid] : 1;
        var fileInput   = document.getElementById('fileInput');
        var badge       = document.getElementById('uploadBadge');
        var hint        = document.getElementById('uploadHint');

        if (requireFile) {
            fileInput.setAttribute('required', '');
            if (badge) { badge.textContent = 'Wajib'; badge.className = 'ml-1.5 text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400'; }
            if (hint)  { hint.textContent = 'PDF, AI, PSD, JPG, PNG, CDR (Max 10MB)'; hint.className = 'text-[11px] text-gray-400 dark:text-gray-500'; }
        } else {
            fileInput.removeAttribute('required');
            if (badge) { badge.textContent = 'Opsional'; badge.className = 'ml-1.5 text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-slate-600 text-gray-500 dark:text-gray-400'; }
            if (hint)  { hint.textContent = 'Boleh dikosongkan jika tidak punya desain'; hint.className = 'text-[11px] text-amber-500 dark:text-amber-400'; }
        }
    }

    function getTierPrice(sizeId, qty) {
        var tiers = (window.PRODUCT_TIERS || {})[sizeId] || [];
        var price = currentPrice; 
        tiers.forEach(function(t) {
            if (qty >= t.min_qty) price = t.price;
        });
        return price;
    }

    // ===== Sizes =====
    function updateSizes() {
        var pid   = productSelect.value;
        var sizes = window.PRODUCT_SIZES[pid] || [];
        sizeContainer.innerHTML = '';
        sizeIdInput.value = '';
        currentPrice  = 0;
        currentSizeId = null;
        hideTierInfo();

        if (!sizes.length) {
            sizeContainer.innerHTML = '<div class="text-sm text-gray-400 dark:text-gray-500 text-center py-6 col-span-full">Tidak ada ukuran tersedia</div>';
            updateSummary(); return;
        }

        sizes.forEach(function (s, idx) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'size-btn p-3 border-2 rounded-xl text-center transition-all cursor-pointer ' +
                (idx === 0 ? 'border-primary bg-primary/5 dark:bg-primary/20' : 'border-gray-200 dark:border-slate-600 hover:border-primary/40 dark:hover:border-primary/40');
            btn.setAttribute('data-id', s.id);
            btn.setAttribute('data-price', s.price);
            btn.setAttribute('data-name', s.size_name);
            
            btn.innerHTML = '<div class="font-bold text-gray-900 dark:text-white text-sm">' + s.size_name + '</div>';
            
            btn.addEventListener('click', function () { selectSize(this); });
            sizeContainer.appendChild(btn);
        });

        selectSize(sizeContainer.querySelector('.size-btn'));
    }

    function selectSize(btn) {
        sizeContainer.querySelectorAll('.size-btn').forEach(function (b) {
            b.classList.remove('border-primary', 'bg-primary/5', 'dark:bg-primary/20');
            b.classList.add('border-gray-200', 'dark:border-slate-600');
        });
        btn.classList.remove('border-gray-200', 'dark:border-slate-600');
        btn.classList.add('border-primary', 'bg-primary/5', 'dark:bg-primary/20');
        sizeIdInput.value = btn.getAttribute('data-id');
        currentPrice      = parseFloat(btn.getAttribute('data-price'));
        currentSizeId     = parseInt(btn.getAttribute('data-id'));
        renderTierInfo(currentSizeId, currentPrice);
        updateSummary();
    }

    // ===== Tier Info Box =====
    function renderTierInfo(sizeId, basePrice) {
        var tiers = (window.PRODUCT_TIERS || {})[sizeId] || [];
        var box = document.getElementById('tierInfoBox');
        if (!box) return;
        if (!tiers.length) { box.classList.add('hidden'); return; }

        var rows = '<div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 pb-1.5 mb-1.5 border-b border-green-200 dark:border-green-800">' +
                   '<span>1 - ' + (tiers[0].min_qty - 1) + ' pcs</span>' +
                   '<span class="font-semibold text-gray-700 dark:text-gray-300">' + formatRp(basePrice) + ' / pcs</span></div>';
                   
        tiers.forEach(function(t, i) {
            var nextMin = tiers[i + 1] ? tiers[i + 1].min_qty - 1 : '∞';
            var rangeLabel = (nextMin === '∞') ? t.min_qty + ' pcs ke atas' : t.min_qty + ' - ' + nextMin + ' pcs';
            var pct = Math.round((1 - t.price / basePrice) * 100);
            rows += '<div class="flex items-center justify-between text-xs" data-min="'+t.min_qty+'">' +
                    '<span class="text-gray-600 dark:text-gray-400">' + rangeLabel + '</span>' +
                    '<div class="flex items-center gap-2">' +
                    '<span class="font-bold text-green-700 dark:text-green-400">' + formatRp(t.price) + ' / pcs</span>' +
                    '<span class="bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 font-bold px-1.5 py-0.5 rounded text-[10px]">-' + pct + '%</span>' +
                    '</div></div>';
        });

        box.innerHTML =
            '<div class="flex items-center gap-2 mb-2">' +
            '<i data-lucide="tag" class="w-3.5 h-3.5 text-green-600 dark:text-green-400"></i>' +
            '<span class="text-xs font-bold text-green-700 dark:text-green-400">Harga makin hemat makin banyak!</span>' +
            '</div>' + rows;
        box.classList.remove('hidden');
        lucide.createIcons({ nodes: [box] });
    }

    function hideTierInfo() {
        var box = document.getElementById('tierInfoBox');
        if (box) { box.innerHTML = ''; box.classList.add('hidden'); }
    }

    // ===== Summary =====
    function updateSummary() {
        var option  = productSelect.options[productSelect.selectedIndex];
        var qty     = Math.max(1, parseInt(qtyInput.value) || 1);
        var selDel  = document.querySelector('input[name="metode_pengiriman"]:checked');
        var ongkir  = (selDel && selDel.value === 'kirim_rumah') ? window.ONGKIR_RUMAH : 0;
        var selPay  = document.querySelector('input[name="metode_pembayaran"]:checked');

        var activePrice = currentSizeId ? getTierPrice(currentSizeId, qty) : currentPrice;
        var sub   = activePrice * qty;
        var total = sub + ongkir;

        summaryProduct.textContent  = option && option.value ? option.text : '-';
        
        var activeSizeBtn = sizeContainer.querySelector('.size-btn.border-primary');
        summarySize.textContent = activeSizeBtn ? activeSizeBtn.getAttribute('data-name') : '-';

        if (currentSizeId && activePrice < currentPrice) {
            var matchedTierMin = 0;
            var tiers = (window.PRODUCT_TIERS || {})[currentSizeId] || [];
            tiers.forEach(function(t) { if (qty >= t.min_qty) matchedTierMin = t.min_qty; });

            summaryPrice.innerHTML = '<div class="flex flex-col items-end">' +
                '<span class="line-through text-gray-400 dark:text-gray-500 text-xs">' + formatRp(currentPrice) + '</span>' +
                '<span class="text-green-600 dark:text-green-400 font-black text-sm">' + formatRp(activePrice) + '</span>' +
                '<span class="text-[10px] text-green-500 dark:text-green-400 font-medium">(Diskon ≥' + matchedTierMin + ' lbr)</span>' +
            '</div>';
        } else {
            summaryPrice.textContent = currentPrice > 0 ? formatRp(currentPrice) : '-';
        }

        summaryQty.textContent      = qty;
        summarySubtotal.textContent = sub > 0 ? formatRp(sub) : 'Rp 0';
        summaryShipping.textContent = ongkir > 0 ? formatRp(ongkir) : 'Gratis';
        summaryTotal.textContent    = total > 0 ? formatRp(total) : 'Rp 0';

        submitLabel.textContent = (selPay && selPay.value === 'midtrans') ? 'Lanjut ke Pembayaran' : 'Kirim Pesanan';
    }

    // ===== Events =====
    productSelect.addEventListener('change', function(){ updateSizes(); updateFileUploadUI(); });
    qtyInput.addEventListener('input', updateSummary);
    btnMinus.addEventListener('click', function () {
        var c = parseInt(qtyInput.value) || 1;
        if (c > 1) qtyInput.value = c - 1;
        updateSummary();
    });
    btnPlus.addEventListener('click', function () {
        qtyInput.value = (parseInt(qtyInput.value) || 1) + 1;
        updateSummary();
    });

    deliveryOptions.forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.delivery-option').forEach(function (l) {
                l.classList.remove('border-primary', 'bg-primary/5', 'dark:border-primary', 'dark:bg-primary/10');
                l.classList.add('border-gray-200', 'dark:border-slate-600');
            });
            this.closest('.delivery-option').classList.remove('border-gray-200', 'dark:border-slate-600');
            this.closest('.delivery-option').classList.add('border-primary', 'bg-primary/5', 'dark:border-primary', 'dark:bg-primary/10');
            if (this.value === 'kirim_rumah') {
                addressField.classList.remove('hidden');
                alamatInput.setAttribute('required', '');
            } else {
                addressField.classList.add('hidden');
                alamatInput.removeAttribute('required');
                alamatInput.value = '';
            }
            updateSummary();
        });
    });

    paymentOptions.forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.pay-option').forEach(function (l) {
                l.classList.remove('border-primary', 'bg-primary/5', 'dark:border-primary', 'dark:bg-primary/10');
                l.classList.add('border-gray-200', 'dark:border-slate-600');
            });
            this.closest('.pay-option').classList.remove('border-gray-200', 'dark:border-slate-600');
            this.closest('.pay-option').classList.add('border-primary', 'bg-primary/5', 'dark:border-primary', 'dark:bg-primary/10');
            midtransInfoBox.classList.toggle('hidden', this.value !== 'midtrans');
            updateSummary();
        });
    });

    // ===== File Upload =====
    var dropZone      = document.getElementById('dropZone');
    var fileInput     = document.getElementById('fileInput');
    var filePlaceholder = document.getElementById('filePlaceholder');
    var filePreview   = document.getElementById('filePreview');
    var fileName      = document.getElementById('fileName');
    var fileSize      = document.getElementById('fileSize');
    var removeFile    = document.getElementById('removeFile');

    dropZone.addEventListener('click', function () { fileInput.click(); });
    dropZone.addEventListener('dragover', function (e) { e.preventDefault(); dropZone.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', function () { dropZone.classList.remove('dragover'); });
    dropZone.addEventListener('drop', function (e) {
        e.preventDefault(); dropZone.classList.remove('dragover');
        if (e.dataTransfer.files.length) { fileInput.files = e.dataTransfer.files; showFilePreview(e.dataTransfer.files[0]); }
    });
    fileInput.addEventListener('change', function () { if (this.files.length) showFilePreview(this.files[0]); });

    function showFilePreview(f) {
        fileName.textContent = f.name;
        fileSize.textContent = (f.size / 1024 / 1024).toFixed(2) + ' MB';
        filePlaceholder.classList.add('hidden');
        filePreview.classList.remove('hidden');
        filePreview.classList.add('flex');
    }

    removeFile.addEventListener('click', function (e) {
        e.stopPropagation();
        fileInput.value = '';
        filePlaceholder.classList.remove('hidden');
        filePreview.classList.add('hidden');
        filePreview.classList.remove('flex');
    });

    // ===== Init =====
    if (productSelect.value) updateSizes();
    updateFileUploadUI();
    updateSummary();

    // ===== Midtrans Snap (auto-trigger jika ada token) =====
    if (window.MIDTRANS_SNAP_TOKEN) {
        setTimeout(function () {
            snap.pay(window.MIDTRANS_SNAP_TOKEN, {
                onSuccess: function (result) {
                    window.location.href = 'my_orders.php?paid=1&order_id=' + window.NEW_ORDER_ID;
                },
                onPending: function (result) {
                    window.location.href = 'my_orders.php?pending=1&order_id=' + window.NEW_ORDER_ID;
                },
                onError: function (result) {
                    alert('Pembayaran gagal. Silakan coba lagi dari halaman Pesanan Saya.');
                    window.location.href = 'my_orders.php';
                },
                onClose: function () {
                    window.location.href = 'my_orders.php?cancelled=1&order_id=' + window.NEW_ORDER_ID;
                },
            });
        }, 400);
    }
});
</script>

<script>lucide.createIcons();</script>