<?php
const MARGIN_PSU = 1.4;

function r1_socket($cpu, $mobo) {
    if ($cpu["socket"] === $mobo["socket"]) {
        return [true, "R1: Socket CPU dan motherboard sama ({$cpu['socket']})"];
    }
    return [false, "R1: Socket tidak cocok - CPU pakai {$cpu['socket']}, motherboard pakai {$mobo['socket']}"];
}

function r2_tipe_ram($ram, $mobo) {
    if ($ram["ram_type"] === $mobo["ram_type"]) {
        return [true, "R2: Tipe RAM cocok ({$ram['ram_type']})"];
    }
    return [false, "R2: Tipe RAM tidak cocok - motherboard mendukung {$mobo['ram_type']}, RAM yang dipilih {$ram['ram_type']}"];
}

function r3_psu($cpu, $gpu, $psu) {
    $butuh = round(($cpu["tdp"] + $gpu["tdp"]) * MARGIN_PSU);
    if ($psu["wattage"] >= $butuh) {
        return [true, "R3: PSU {$psu['wattage']}W cukup (kebutuhan sekitar {$butuh}W dengan margin 40%)"];
    }
    return [false, "R3: PSU {$psu['wattage']}W kurang - kebutuhan sekitar {$butuh}W (TDP CPU + GPU x 1.4)"];
}

function r4_slot_ram($ram, $mobo) {
    if ($ram["jumlah_keping"] <= $mobo["ram_slots"]) {
        return [true, "R4: Slot RAM cukup ({$ram['jumlah_keping']} keping, slot tersedia {$mobo['ram_slots']})"];
    }
    return [false, "R4: Slot RAM tidak cukup - RAM {$ram['jumlah_keping']} keping, slot motherboard hanya {$mobo['ram_slots']}"];
}

function r5_kapasitas_ram($ram, $mobo) {
    if ($ram["kapasitas_gb"] <= $mobo["max_ram_gb"]) {
        return [true, "R5: Kapasitas RAM {$ram['kapasitas_gb']}GB dalam batas motherboard (maks {$mobo['max_ram_gb']}GB)"];
    }
    return [false, "R5: Kapasitas RAM {$ram['kapasitas_gb']}GB melebihi batas motherboard ({$mobo['max_ram_gb']}GB)"];
}

function jalankan_aturan($cpu, $mobo, $ram, $gpu, $psu) {
    return [
        r1_socket($cpu, $mobo),
        r2_tipe_ram($ram, $mobo),
        r3_psu($cpu, $gpu, $psu),
        r4_slot_ram($ram, $mobo),
        r5_kapasitas_ram($ram, $mobo),
    ];
}

function kesimpulan($hasil) {
    foreach ($hasil as [$lolos, $_]) {
        if (!$lolos) return false;
    }
    return true;
}

function rekomendasikan($hasil, $cpu, $mobo, $ram, $gpu, $psu, $conn) {
    $rekomendasi = [];
    foreach ($hasil as $index => [$lolos, $_]) {
        if ($lolos) continue;
        switch ($index) {
            case 0:
                $socket_id = (int) $cpu['socket_id'];
                $res = mysqli_query($conn,
                    "SELECT m.id, m.nama, s.nama AS socket, rt.nama AS ram_type, m.ram_slots, m.max_ram_gb, m.form_factor
                     FROM motherboard m
                     JOIN sockets s ON m.socket_id = s.id
                     JOIN ram_types rt ON m.ram_type_id = rt.id
                     WHERE m.socket_id = $socket_id
                     LIMIT 3"
                );
                $rekomendasi['R1_mobo'] = [
                    'label'  => 'Motherboard yang cocok dengan CPU ini',
                    'items'  => mysqli_fetch_all($res, MYSQLI_ASSOC),
                ];
                break;

            case 1:
                $ram_type_id = (int) $mobo['ram_type_id'];
                $res = mysqli_query($conn,
                    "SELECT r.id, r.nama, rt.nama AS ram_type, r.jumlah_keping, r.kapasitas_gb
                     FROM ram r
                     JOIN ram_types rt ON r.ram_type_id = rt.id
                     WHERE r.ram_type_id = $ram_type_id
                     LIMIT 3"
                );
                $rekomendasi['R2_ram'] = [
                    'label' => 'RAM yang sesuai dengan motherboard ini',
                    'items' => mysqli_fetch_all($res, MYSQLI_ASSOC),
                ];
                break;

            case 2:
                $butuh = (int) round(($cpu['tdp'] + $gpu['tdp']) * MARGIN_PSU);
                $res = mysqli_query($conn,
                    "SELECT id, nama, wattage
                     FROM psu
                     WHERE wattage >= $butuh
                     ORDER BY wattage ASC
                     LIMIT 3"
                );
                $rekomendasi['R3_psu'] = [
                    'label' => "PSU yang cukup untuk kombinasi ini (min. {$butuh}W)",
                    'items' => mysqli_fetch_all($res, MYSQLI_ASSOC),
                ];
                break;

            case 3:
                $max_keping  = (int) $mobo['ram_slots'];
                $ram_type_id = (int) $mobo['ram_type_id'];
                $res = mysqli_query($conn,
                    "SELECT r.id, r.nama, rt.nama AS ram_type, r.jumlah_keping, r.kapasitas_gb
                     FROM ram r
                     JOIN ram_types rt ON r.ram_type_id = rt.id
                     WHERE r.jumlah_keping <= $max_keping
                       AND r.ram_type_id = $ram_type_id
                     LIMIT 3"
                );
                $rekomendasi['R4_ram'] = [
                    'label' => "RAM yang jumlah kepingnya ≤ {$max_keping} (sesuai slot motherboard)",
                    'items' => mysqli_fetch_all($res, MYSQLI_ASSOC),
                ];
                break;

            case 4:
                $max_gb      = (int) $mobo['max_ram_gb'];
                $ram_type_id = (int) $mobo['ram_type_id'];
                $res = mysqli_query($conn,
                    "SELECT r.id, r.nama, rt.nama AS ram_type, r.jumlah_keping, r.kapasitas_gb
                     FROM ram r
                     JOIN ram_types rt ON r.ram_type_id = rt.id
                     WHERE r.kapasitas_gb <= $max_gb
                       AND r.ram_type_id = $ram_type_id
                     ORDER BY r.kapasitas_gb DESC
                     LIMIT 3"
                );
                $rekomendasi['R5_ram'] = [
                    'label' => "RAM dengan kapasitas ≤ {$max_gb}GB (batas motherboard)",
                    'items' => mysqli_fetch_all($res, MYSQLI_ASSOC),
                ];
                break;
        }
    }
    return $rekomendasi;
}
