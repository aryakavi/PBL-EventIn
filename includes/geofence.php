<?php

const GEOFENCE_AKURASI_MAKS_M = 50;
const GEOFENCE_BONUS_AKURASI_MAKS_M = 20;
const GEOFENCE_TOLERANSI_M = 10;

// Politeknik Negeri Malang: [lat, lng]
const GEOFENCE_POLINEMA = [
    [-7.9468370, 112.6174804],
    [-7.9490767, 112.6157584],
    [-7.9439953, 112.6129441],
    [-7.9420972, 112.6136388],
];

// Ray casting. Polygon: [[lat, lng], ...]. x = lng, y = lat.
function geofence_di_dalam(float $lat, float $lng, array $polygon): bool
{
    $di_dalam = false;
    $n = count($polygon);
    for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
        $yi = $polygon[$i][0];
        $xi = $polygon[$i][1];
        $yj = $polygon[$j][0];
        $xj = $polygon[$j][1];
        if ((($yi > $lat) !== ($yj > $lat))
            && ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi)
        ) {
            $di_dalam = !$di_dalam;
        }
    }
    return $di_dalam;
}

// Jarak (meter) titik ke sisi polygon terdekat, proyeksi equirectangular lokal.
function geofence_jarak_ke_tepi_m(float $lat, float $lng, array $polygon): float
{
    $m_per_derajat_lat = 111320.0;
    $m_per_derajat_lng = 111320.0 * cos(deg2rad($lat));

    $px = $lng * $m_per_derajat_lng;
    $py = $lat * $m_per_derajat_lat;

    $min = INF;
    $n = count($polygon);
    for ($i = 0; $i < $n; $i++) {
        $a = $polygon[$i];
        $b = $polygon[($i + 1) % $n];
        $ax = $a[1] * $m_per_derajat_lng;
        $ay = $a[0] * $m_per_derajat_lat;
        $bx = $b[1] * $m_per_derajat_lng;
        $by = $b[0] * $m_per_derajat_lat;

        $dx = $bx - $ax;
        $dy = $by - $ay;
        $panjang2 = $dx * $dx + $dy * $dy;
        $t = $panjang2 > 0 ? (($px - $ax) * $dx + ($py - $ay) * $dy) / $panjang2 : 0;
        $t = max(0.0, min(1.0, $t));

        $cx = $ax + $t * $dx;
        $cy = $ay + $t * $dy;
        $jarak = hypot($px - $cx, $py - $cy);
        if ($jarak < $min) {
            $min = $jarak;
        }
    }
    return $min;
}

/**
 * @return array{lolos: bool, alasan: string, di_dalam: bool, jarak_tepi_m: float}
 * alasan: 'ok' | 'akurasi_buruk' | 'input_tidak_valid' | 'di_luar_area'
 */
function geofence_cek(float $lat, float $lng, float $akurasi_m, array $polygon, int $toleransi_m): array
{
    $hasil = ['lolos' => false, 'alasan' => 'input_tidak_valid', 'di_dalam' => false, 'jarak_tepi_m' => 0.0];

    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || $akurasi_m < 0 || count($polygon) < 3) {
        return $hasil;
    }
    if ($akurasi_m > GEOFENCE_AKURASI_MAKS_M) {
        $hasil['alasan'] = 'akurasi_buruk';
        return $hasil;
    }

    $hasil['di_dalam'] = geofence_di_dalam($lat, $lng, $polygon);
    if ($hasil['di_dalam']) {
        $hasil['lolos'] = true;
        $hasil['alasan'] = 'ok';
        return $hasil;
    }

    $hasil['jarak_tepi_m'] = round(geofence_jarak_ke_tepi_m($lat, $lng, $polygon), 1);
    $batas = $toleransi_m + min($akurasi_m, GEOFENCE_BONUS_AKURASI_MAKS_M);
    $hasil['lolos'] = $hasil['jarak_tepi_m'] <= $batas;
    $hasil['alasan'] = $hasil['lolos'] ? 'ok' : 'di_luar_area';
    return $hasil;
}
