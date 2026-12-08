<?php
function po_filters(): array
{
    $month = (int) auth_input('bulan', $_GET);
    $year = (int) auth_input('tahun', $_GET);
    return [
        'bulan' => $month >= 1 && $month <= 12 ? $month : (int) date('n'),
        'tahun' => $year >= 1900 && $year <= 2100 ? $year : (int) date('Y'),
        'customer' => mb_substr(trim(auth_input('customer', $_GET)), 0, 100),
        'q' => mb_substr(trim(auth_input('q', $_GET)), 0, 150),
    ];
}

function po_period(array $filters): array
{
    $start = sprintf('%04d-%02d-01', $filters['tahun'], $filters['bulan']);
    return [$start, (new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d')];
}

function po_where(array $filters): array
{
    $clauses = ['tanggal >= ?', 'tanggal < ?'];
    $params = po_period($filters);
    if ($filters['customer'] !== '') {
        $clauses[] = 'supplier = ?';
        $params[] = $filters['customer'];
    }
    if ($filters['q'] !== '') {
        $clauses[] = 'INSTR(CONCAT_WS(CHAR(32), po_number, supplier, nama_barang), ?) > 0';
        $params[] = $filters['q'];
    }
    return [implode(' AND ', $clauses), $params];
}
