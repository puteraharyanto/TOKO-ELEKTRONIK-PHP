<?php
require_once __DIR__ . '/includes/functions.php';

$orderCode = $_GET['order'] ?? '';
$format = strtolower($_GET['format'] ?? '');
$order = getOrderByCode($orderCode);

if (!$order || !in_array($format, ['pdf', 'word', 'excel'], true)) {
    header('Location: index.php');
    exit;
}

function escapePdfText(string $text): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
}

function generatePdfReceipt(array $order): string
{
    $lines = [
        'VOLTNODE - Toko Elektronik',
        'Nota Pesanan ' . $order['order_code'],
        'Tanggal: ' . date('d M Y, H:i', strtotime($order['created_at'])),
        'Metode Pembayaran: ' . ($order['payment_method'] === 'qris' ? 'QRIS' : 'Tunai'),
        'Status: ' . $order['status'],
        '----------------------------------------',
    ];

    foreach ($order['items'] as $item) {
        $lines[] = sprintf('%s x%d (Stok: %d)', normalizeProductName($item['product_name']), $item['qty'], (int)$item['stock']);
        $lines[] = sprintf('Harga: %s | Subtotal: %s', rupiah((int)$item['price']), rupiah((int)$item['price'] * $item['qty']));
    }

    $lines[] = '----------------------------------------';
    $lines[] = 'Total: ' . rupiah((int)$order['total']);
    $lines[] = '';
    $lines[] = 'Terima kasih telah berbelanja di VOLTNODE.';
    $lines[] = 'Semoga Anda puas dengan produk dan layanan kami.';

    $content = "BT\n/F1 16 Tf\n50 760 Td\n";
    $content .= '(' . escapePdfText($lines[0]) . ") Tj\n";

    $content .= "0 -18 Td\n(" . escapePdfText($lines[1]) . ") Tj\n";
    $content .= "0 -18 Td\n(" . escapePdfText($lines[2]) . ") Tj\n";
    $content .= "0 -18 Td\n(" . escapePdfText($lines[3]) . ") Tj\n";
    $content .= "0 -18 Td\n(" . escapePdfText($lines[4]) . ") Tj\n";
    $content .= "0 -18 Td\n(" . escapePdfText($lines[5]) . ") Tj\n";

    for ($i = 6; $i < count($lines); $i++) {
        $content .= "0 -14 Td\n(" . escapePdfText($lines[$i]) . ") Tj\n";
    }

    $content .= "ET";

    $contentLength = strlen($content);
    $objects = [];
    $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
    $objects[] = "4 0 obj\n<< /Length $contentLength >>\nstream\n$content\nendstream\nendobj\n";
    $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $positions = [];
    $offset = strlen($pdf);
    foreach ($objects as $obj) {
        $positions[] = $offset;
        $pdf .= $obj;
        $offset = strlen($pdf);
    }

    $xref = "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($positions as $pos) {
        $xref .= sprintf('%010d 00000 n \n', $pos);
    }

    $trailer = "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . strlen($pdf) . "\n%%EOF";

    return $pdf . $xref . $trailer;
}

function getReceiptLogoSvgMarkup(): string
{
    $logoPath = __DIR__ . '/assets/logo.svg';
    if (!file_exists($logoPath)) {
        return '';
    }

    $svg = file_get_contents($logoPath);
    return $svg !== false ? $svg : '';
}

function renderReceiptHtml(array $order): string
{
    $logoSvg = getReceiptLogoSvgMarkup();
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8">
      <title>Nota <?= htmlspecialchars($order['order_code']) ?></title>
      <style>
        body { font-family: Arial, sans-serif; color: #111827; background: #f3f4f6; padding: 24px; }
        .receipt-card { max-width: 760px; margin: 0 auto; background: #fff; border: 2px solid #d1d5db; border-radius: 16px; box-shadow: 0 12px 35px rgba(17, 24, 39, 0.08); padding: 28px; }
        .receipt-header { display: flex; align-items: center; gap: 16px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 2px solid #e5e7eb; }
        .receipt-logo { width: 96px; height: 96px; border-radius: 16px; background: linear-gradient(135deg, #eff6ff, #dbeafe); display: inline-flex; align-items: center; justify-content: center; overflow: hidden; border: 1px solid #bfdbfe; padding: 6px; }
        .receipt-logo img, .receipt-logo svg { width: 100%; height: 100%; display: block; }
        .receipt-title { margin: 0; font-size: 24px; font-weight: 700; color: #111827; }
        .receipt-shop { margin: 4px 0 0; font-size: 15px; font-weight: 700; color: #2563eb; }
        .receipt-subtitle { margin: 2px 0 0; font-size: 12px; color: #6b7280; }
        .receipt-meta { display: grid; grid-template-columns: repeat(2, minmax(160px, 1fr)); gap: 10px; margin-bottom: 16px; }
        .receipt-meta > div { background: #f9fafb; padding: 10px 12px; border-radius: 10px; border: 1px solid #e5e7eb; }
        .receipt-meta span { display: block; }
        .receipt-meta .label { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 3px; }
        .receipt-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e5e7eb; }
        .receipt-table th, .receipt-table td { padding: 10px 8px; border-bottom: 1px solid #e5e7eb; }
        .receipt-table th { background: #f9fafb; color: #374151; font-weight: 700; text-align: left; }
        .receipt-table tbody tr:last-child td { border-bottom: none; }
        .receipt-table td { color: #111827; }
        .receipt-table .price, .receipt-table .subtotal, .receipt-table .stock { text-align: right; white-space: nowrap; }
        .summary { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px; align-items: center; margin-top: 14px; padding-top: 12px; border-top: 1px dashed #cbd5e1; }
        .summary .summary-item { font-size: 14px; color: #374151; }
        .summary .summary-total { font-size: 20px; font-weight: 700; color: #111827; }
        .thank-you { margin-top: 16px; padding: 14px; border-radius: 10px; background: #f8fafc; color: #334155; line-height: 1.6; border: 1px solid #e2e8f0; }
      </style>
    </head>
    <body>
      <div class="receipt-card">
        <div class="receipt-header">
          <div class="receipt-logo">
            <?php if ($logoSvg): ?>
              <?= $logoSvg ?>
            <?php else: ?>
              <span>⚡</span>
            <?php endif; ?>
          </div>
          <div>
            <h1 class="receipt-title">Nota Pesanan</h1>
            <div class="receipt-shop">VOLTNODE</div>
            <div class="receipt-subtitle">Kode: <?= htmlspecialchars($order['order_code']) ?></div>
          </div>
        </div>
        <div class="receipt-meta">
        <div>
          <span class="label">Kode Nota</span>
          <span><?= htmlspecialchars($order['order_code']) ?></span>
        </div>
        <div>
          <span class="label">Tanggal</span>
          <span><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></span>
        </div>
        <div>
          <span class="label">Metode Pembayaran</span>
          <span><?= $order['payment_method'] === 'qris' ? 'QRIS' : 'Tunai' ?></span>
        </div>
        <div>
          <span class="label">Status</span>
          <span><?= htmlspecialchars($order['status']) ?></span>
        </div>
      </div>
      <table class="receipt-table">
        <thead>
          <tr>
            <th>Produk</th>
            <th>Qty</th>
            <th class="stock">Stok</th>
            <th class="price">Harga</th>
            <th class="subtotal">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($order['items'] as $item): ?>
            <tr>
              <td><?= htmlspecialchars(normalizeProductName($item['product_name'])) ?></td>
              <td><?= (int)$item['qty'] ?></td>
              <td class="stock"><?= (int)$item['stock'] ?></td>
              <td class="price"><?= rupiah((int)$item['price']) ?></td>
              <td class="subtotal"><?= rupiah((int)$item['price'] * $item['qty']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="summary">
        <div class="summary-item">Item: <?= count($order['items']) ?></div>
        <div class="summary-total">Total: <?= rupiah((int)$order['total']) ?></div>
      </div>
      <div class="thank-you">Terima kasih telah berbelanja di VOLTNODE. Kami berharap Anda menyukai produk dan layanan kami.</div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}

if ($format === 'pdf') {
    $pdfData = generatePdfReceipt($order);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="nota-' . basename($order['order_code']) . '.pdf"');
    echo $pdfData;
    exit;
}

if ($format === 'word') {
    $html = renderReceiptHtml($order);
    header('Content-Type: application/msword');
    header('Content-Disposition: attachment; filename="nota-' . basename($order['order_code']) . '.doc"');
    echo $html;
    exit;
}

if ($format === 'excel') {
    $html = renderReceiptHtml($order);
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="nota-' . basename($order['order_code']) . '.xls"');
    echo $html;
    exit;
}
