<?php
require 'koneksi.php';

echo "<h2>Testing Filter Riwayat</h2>";

// Test cases
$test_cases = [
    ['bulan' => '2024-10', 'pompa' => 'pompa_pengisi'],
    ['bulan' => '2024-10', 'pompa' => ''],
    ['bulan' => '', 'pompa' => 'pompa_pengisi'],
    ['bulan' => '', 'pompa' => '']
];

foreach ($test_cases as $test) {
    $filter_bulan = $test['bulan'];
    $filter_pompa = $test['pompa'];

    echo "<h3>Test Case: bulan='$filter_bulan', pompa='$filter_pompa'</h3>";

    $query = "SELECT COUNT(*) as total FROM riwayat_operasi_pompa WHERE 1=1";
    $params = [];

    if (!empty($filter_bulan)) {
        $query .= " AND DATE_FORMAT(waktu, '%Y-%m') = ?";
        $params[] = $filter_bulan;
    }

    if (!empty($filter_pompa)) {
        $query .= " AND nama_pompa = ?";
        $params[] = $filter_pompa;
    }

    echo "Query: $query <br>";
    echo "Params: " . implode(', ', $params) . "<br>";

    if (!empty($params)) {
        $stmt = $conn->prepare($query);
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }

    $count = $result->fetch_assoc()['total'];
    echo "Hasil: $count data ditemukan<br><br>";
}
