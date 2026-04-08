<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'user') {
    header("Location: ../Auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$transaction_id = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;

// PERBAIKAN: Menghapus u.phone & u.address dari query agar tidak error fatal
// Data alamat & no telp diambil dari tabel transactions (biasanya disimpan saat checkout)
$transaction = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT t.*, u.username, u.email
    FROM transactions t
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.id='$transaction_id' AND t.user_id='$user_id'
"));

if (!$transaction) {
    header("Location: user_transaksi.php");
    exit;
}

// Get Transaction Items
$items = mysqli_query($conn, "
    SELECT ti.*, p.name, p.image, p.price
    FROM transaction_items ti
    JOIN products p ON ti.product_id = p.id
    WHERE ti.transaction_id='$transaction_id'
");

$subtotal = 0;
$items_array = [];
while($item = mysqli_fetch_assoc($items)) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $subtotal += $item['subtotal'];
    $items_array[] = $item;
}
mysqli_data_seek($items, 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Detail Transaksi #<?php echo $transaction['id']; ?> - Invoice</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Spinnaker:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400&display=swap" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Tajawal', sans-serif; background: #f9f9f9; padding: 20px; }
        
        .invoice-container {
            max-width: 900px; margin: 0 auto; background: white; border-radius: 15px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1); overflow: hidden;
        }
        .invoice-header {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white; padding: 30px; display: flex; justify-content: space-between; align-items: center;
        }
        .invoice-title { font-family: 'Tilt Warp', sans-serif; font-size: 1.8rem; }
        .invoice-id { font-size: 1.2rem; opacity: 0.9; }
        
        .invoice-body { padding: 30px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        .info-section h4 { color: #e67e22; margin-bottom: 10px; font-family: 'Source Serif Pro', sans-serif; }
        .info-section p { color: #555; line-height: 1.8; }
        
        .items-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .items-table th { background: #f8f9fa; padding: 15px; text-align: left; font-weight: bold; color: #2c3e50; border-bottom: 2px solid #e67e22; }
        .items-table td { padding: 15px; border-bottom: 1px solid #eee; }
        .item-image { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; background: #f0f0f0; }
        
        .totals-table { width: 100%; margin-top: 20px; }
        .totals-table tr td { padding: 10px 0; }
        .totals-table tr:last-child td { font-weight: bold; font-size: 1.3rem; color: #e67e22; border-top: 2px solid #e67e22; padding-top: 15px; }
        .totals-table .label { text-align: right; color: #666; }
        .totals-table .value { text-align: right; font-weight: 500; }
        
        .status-badge { display: inline-block; padding: 8px 20px; border-radius: 20px; font-weight: bold; font-size: 0.9rem; }
        .status-pending { background: #f39c12; color: white; }
        .status-paid { background: #3498db; color: white; }
        .status-shipped { background: #9b59b6; color: white; }
        .status-completed { background: #27ae60; color: white; }
        
        .action-buttons { display: flex; gap: 10px; padding: 20px 30px; background: #f8f9fa; border-top: 1px solid #eee; justify-content: flex-end; }
        .btn { padding: 12px 25px; border: none; border-radius: 8px; cursor: pointer; font-family: 'Tajawal', sans-serif; font-weight: bold; text-decoration: none; display: inline-block; transition: 0.3s; }
        .btn-primary { background: #e67e22; color: white; }
        .btn-primary:hover { background: #d35400; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-outline { background: transparent; border: 2px solid #e67e22; color: #e67e22; }
        .btn-outline:hover { background: #e67e22; color: white; }
        
        .back-link { display: inline-block; margin: 20px 0; color: #e67e22; text-decoration: none; font-weight: bold; }
        .back-link:hover { text-decoration: underline; }
        
        @media print {
            body { background: white; padding: 0; }
            .invoice-container { box-shadow: none; border-radius: 0; }
            .action-buttons, .back-link { display: none !important; }
            .invoice-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
        
        @media (max-width: 768px) {
            .invoice-header { flex-direction: column; text-align: center; gap: 10px; }
            .info-grid { grid-template-columns: 1fr; }
            .items-table { font-size: 0.9rem; }
            .items-table th, .items-table td { padding: 10px; }
            .action-buttons { flex-direction: column; }
            .btn { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>
    <a href="user_transaksi.php" class="back-link">← Kembali ke Riwayat</a>
    
    <div class="invoice-container" id="invoice">
        <div class="invoice-header">
            <div>
                <div class="invoice-title">🛍️ E-Commerce Store</div>
                <div style="opacity: 0.9; margin-top: 5px;">Jl. Contoh No. 123, Kota Anda</div>
            </div>
            <div style="text-align: right;">
                <div class="invoice-id">Invoice #<?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?></div>
                <div style="opacity: 0.9; margin-top: 5px;"><?php echo date('d M Y H:i', strtotime($transaction['created_at'])); ?></div>
            </div>
        </div>
        
        <div class="invoice-body">
            <div class="info-grid">
                <div class="info-section">
                    <h4>👤 Informasi Pelanggan</h4>
                    <p>
                        <strong><?php echo htmlspecialchars($transaction['username'] ?? 'User'); ?></strong><br>
                        📧 <?php echo htmlspecialchars($transaction['email'] ?? '-'); ?><br>
                        📱 <?php echo htmlspecialchars($transaction['phone'] ?? 'Belum diisi'); ?>
                    </p>
                </div>
                <div class="info-section">
                    <h4>📦 Alamat Pengiriman</h4>
                    <p><?php echo nl2br(htmlspecialchars($transaction['shipping_address'] ?? 'Alamat tidak tersedia')); ?></p>
                </div>
            </div>
            
            <div style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 10px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong>Status Pesanan:</strong>
                    <span class="status-badge status-<?php echo $transaction['status']; ?>">
                        <?php echo strtoupper($transaction['status']); ?>
                    </span>
                </div>
                <div>
                    <strong>Metode Pembayaran:</strong> <?php echo str_replace('_', ' ', ucfirst($transaction['payment_method'] ?? 'Transfer Bank')); ?>
                </div>
            </div>
            
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items_array as $item): ?>
                    <tr>
                        <td style="display: flex; align-items: center; gap: 15px;">
                            <?php if(!empty($item['image'])): ?>
                                <img src="../uploads/<?php echo $item['image']; ?>" class="item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <?php else: ?>
                                <div class="item-image" style="display:flex;align-items:center;justify-content:center;background:#ddd;">No Img</div>
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($item['name']); ?></span>
                        </td>
                        <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <table class="totals-table">
                <tr><td class="label">Subtotal:</td><td class="value">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td></tr>
                <tr><td class="label">Ongkos Kirim:</td><td class="value">Rp <?php echo number_format($transaction['shipping_cost'] ?? 15000, 0, ',', '.'); ?></td></tr>
                <?php if(($transaction['discount'] ?? 0) > 0): ?>
                <tr><td class="label">Diskon:</td><td class="value" style="color: #e74c3c;">- Rp <?php echo number_format($transaction['discount'], 0, ',', '.'); ?></td></tr>
                <?php endif; ?>
                <tr><td class="label"><strong>TOTAL:</strong></td><td class="value"><strong>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></strong></td></tr>
            </table>
            
            <div style="margin-top: 30px; padding: 15px; background: #fff3cd; border-left: 4px solid #f39c12; border-radius: 0 8px 8px 0;">
                <strong>📝 Catatan:</strong>
                <p style="margin-top: 5px; font-size: 0.9rem; color: #666;">
                    Terima kasih telah berbelanja! Pesanan akan diproses dalam 1-2 hari kerja. 
                    Untuk pertanyaan, hubungi kami di support@ecommerce.com
                </p>
            </div>
        </div>
        
        <div class="action-buttons">
            <button class="btn btn-outline" onclick="window.print()">🖨️ Cetak Invoice</button>
            <button class="btn btn-secondary" onclick="downloadPDF()">📄 Download PDF</button>
            <a href="user_transaksi.php" class="btn btn-primary">← Kembali</a>
        </div>
    </div>

    <script>
        function downloadPDF() {
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF('p', 'mm', 'a4');
            
            pdf.setFontSize(18);
            pdf.text('INVOICE #' + '<?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?>', 20, 20);
            pdf.setFontSize(12);
            pdf.text('Tanggal: <?php echo date('d M Y H:i', strtotime($transaction['created_at'])); ?>', 20, 30);
            pdf.text('Pelanggan: <?php echo htmlspecialchars($transaction['username'] ?? 'User'); ?>', 20, 40);
            pdf.text('Total: Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?>', 20, 50);
            
            let y = 70;
            <?php foreach($items_array as $item): ?>
            pdf.text('<?php echo addslashes(htmlspecialchars($item['name'])); ?> x<?php echo $item['quantity']; ?> = Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>', 20, y);
            y += 10;
            <?php endforeach; ?>
            
            pdf.save('Invoice_<?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?>.pdf');
        }
    </script>
</body>
</html>