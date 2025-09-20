<?php
function getDailySalesReport($conn, $date = null) {
    if (!$date) {
        $date = date('Y-m-d');
    }

    $query = "SELECT 
                p.nama_produk, 
                SUM(oi.jumlah) as total_terjual, 
                SUM(oi.subtotal) as total_pendapatan,
                COUNT(DISTINCT o.id) as total_transaksi
              FROM order_items oi
              JOIN orders o ON oi.order_id = o.id
              JOIN products p ON oi.product_id = p.id
              WHERE DATE(o.order_date) = ?
              GROUP BY p.id
              ORDER BY total_terjual DESC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result();

    $report = [
        'tanggal' => $date,
        'total_transaksi' => 0,
        'total_pendapatan' => 0,
        'produk' => [],
        'detail' => []
    ];

    while ($row = $result->fetch_assoc()) {
        $report['detail'][] = $row;
        $report['total_transaksi'] += $row['total_transaksi'];
        $report['total_pendapatan'] += $row['total_pendapatan'];
    }

    // Hitung produk terlaris
    if (!empty($report['detail'])) {
        $report['produk_terlaris'] = $report['detail'][0]['nama_produk'];
    }

    return $report;
}

function generateSalesReportPDF($report) {
    require '../vendor/autoload.php';
    
    $pdf = new \Mpdf\Mpdf();
    $pdf->SetTitle('Laporan Penjualan ' . $report['tanggal']);
    
    $html = '
    <style>
        body { font-family: Arial; }
        h1 { color: #2e7d32; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #2e7d32; color: white; }
        td, th { border: 1px solid #ddd; padding: 8px; }
        tr:nth-child(even) { background-color: #f2f2f2; }
    </style>
    <h1>Laporan Penjualan</h1>
    <h3>Tanggal: ' . $report['tanggal'] . '</h3>
    
    <p><strong>Total Transaksi:</strong> ' . $report['total_transaksi'] . '</p>
    <p><strong>Total Pendapatan:</strong> Rp ' . number_format($report['total_pendapatan'], 0, ',', '.') . '</p>
    
    <h3>Detail Penjualan:</h3>
    <table>
        <tr>
            <th>Produk</th>
            <th>Terjual</th>
            <th>Pendapatan</th>
        </tr>';
    
    foreach ($report['detail'] as $item) {
        $html .= '
        <tr>
            <td>' . $item['nama_produk'] . '</td>
            <td>' . $item['total_terjual'] . '</td>
            <td>Rp ' . number_format($item['total_pendapatan'], 0, ',', '.') . '</td>
        </tr>';
    }
    
    $html .= '
    </table>
    <p style="margin-top: 20px; text-align: right;">
        <em>Dicetak pada: ' . date('d/m/Y H:i:s') . '</em>
    </p>';
    
    $pdf->WriteHTML($html);
    return $pdf;
}
?>
