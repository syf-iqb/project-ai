<?php
require_once '../koneksi.php';
require_once '../algoritma.php';
 
$list_cpu  = mysqli_query($conn, "SELECT id, nama, tdp FROM cpu ORDER BY nama ASC");
$list_mobo = mysqli_query($conn, "SELECT id, nama FROM motherboard ORDER BY nama ASC");
$list_ram  = mysqli_query($conn, "SELECT id, nama, jumlah_keping, kapasitas_gb FROM ram ORDER BY nama ASC");
$list_gpu  = mysqli_query($conn, "SELECT id, nama, chipset, tdp FROM gpu ORDER BY nama ASC");
$list_psu  = mysqli_query($conn, "SELECT id, nama, wattage FROM psu ORDER BY nama ASC");

$hasil        = null;
$status_akhir = null;
$rekomendasi  = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $cpu_id  = (int) $_POST["cpu_id"];
    $mobo_id = (int) $_POST["mobo_id"];
    $ram_id  = (int) $_POST["ram_id"];
    $gpu_id  = (int) $_POST["gpu_id"];
    $psu_id  = (int) $_POST["psu_id"];

    $cpu = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT c.*, s.nama AS socket
         FROM cpu c
         JOIN sockets s ON c.socket_id = s.id
         WHERE c.id = $cpu_id"
    ));

    $mobo = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT m.*, s.nama AS socket, rt.nama AS ram_type
         FROM motherboard m
         JOIN sockets s ON m.socket_id = s.id
         JOIN ram_types rt ON m.ram_type_id = rt.id
         WHERE m.id = $mobo_id"
    ));

    $ram = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT r.*, rt.nama AS ram_type
         FROM ram r
         JOIN ram_types rt ON r.ram_type_id = rt.id
         WHERE r.id = $ram_id"
    ));

    $gpu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM gpu WHERE id = $gpu_id"));
    $psu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM psu WHERE id = $psu_id"));

    if ($cpu && $mobo && $ram && $gpu && $psu) {
        $hasil        = jalankan_aturan($cpu, $mobo, $ram, $gpu, $psu);
        $status_akhir = kesimpulan($hasil);
        $rekomendasi  = rekomendasikan($hasil, $cpu, $mobo, $ram, $gpu, $psu, $conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Kompatibilitas Rakitan PC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <style>
        .ok    { color: #198754; }
        .gagal { color: #dc3545; }

        .select2-container--bootstrap-5 .select2-selection {
            background-color: #212529;
            border-color: #495057;
            color: #fff;
        }
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            color: #fff;
        }
        .select2-container--bootstrap-5 .select2-dropdown {
            background-color: #212529;
            border-color: #495057;
            color: #fff;
        }
        .select2-container--bootstrap-5 .select2-search__field {
            background-color: #343a40;
            color: #fff;
            border-color: #495057;
        }
        .select2-container--bootstrap-5 .select2-results__option {
            color: #fff;
        }
        .select2-container--bootstrap-5 .select2-results__option--highlighted {
            background-color: #0d6efd;
            color: #fff;
        }
        .select2-container--bootstrap-5 .select2-results__option--selected {
            background-color: #343a40;
        }
    </style>
</head>
<body class="bg-dark text-white">
<div class="container py-5">
    <h1 class="mb-2">Cek Kompatibilitas Rakitan PC</h1>
    <p class="text-secondary mb-4">Sistem pakar berbasis aturan untuk memeriksa kompatibilitas komponen PC.</p>
    <div class="border rounded-4 p-4 shadow mb-5">
        <h4 class="mb-3">Pilih Komponen</h4>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-bold">Processor (CPU)</label>
                <select name="cpu_id" class="form-select">
                    <option value="">-- Pilih CPU --</option>
                    <?php while ($row = mysqli_fetch_assoc($list_cpu)): ?>
                        <option value="<?= $row['id'] ?>"
                            <?= (isset($_POST['cpu_id']) && $_POST['cpu_id'] == $row['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['nama']) ?> (TDP: <?= $row['tdp'] ?>W)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Motherboard</label>
                <select name="mobo_id" class="form-select">
                    <option value="">-- Pilih Motherboard --</option>
                    <?php while ($row = mysqli_fetch_assoc($list_mobo)): ?>
                        <option value="<?= $row['id'] ?>"
                            <?= (isset($_POST['mobo_id']) && $_POST['mobo_id'] == $row['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['nama']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Memori (RAM)</label>
                <select name="ram_id" class="form-select">
                    <option value="">-- Pilih RAM --</option>
                    <?php while ($row = mysqli_fetch_assoc($list_ram)): ?>
                        <option value="<?= $row['id'] ?>"
                            <?= (isset($_POST['ram_id']) && $_POST['ram_id'] == $row['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['nama']) ?>
                            (<?= $row['jumlah_keping'] ?> keping, Total <?= $row['kapasitas_gb'] ?>GB)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Kartu Grafis (GPU)</label>
                <select name="gpu_id" class="form-select">
                    <option value="">-- Pilih GPU --</option>
                    <?php while ($row = mysqli_fetch_assoc($list_gpu)): ?>
                        <option value="<?= $row['id'] ?>"
                            <?= (isset($_POST['gpu_id']) && $_POST['gpu_id'] == $row['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['nama']) ?> -
                            <?= htmlspecialchars($row['chipset']) ?> (TDP: <?= $row['tdp'] ?>W)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Power Supply (PSU)</label>
                <select name="psu_id" class="form-select">
                    <option value="">-- Pilih PSU --</option>
                    <?php while ($row = mysqli_fetch_assoc($list_psu)): ?>
                        <option value="<?= $row['id'] ?>"
                            <?= (isset($_POST['psu_id']) && $_POST['psu_id'] == $row['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['nama']) ?> (<?= $row['wattage'] ?>W)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="d-grid d-md-block mt-4">
                <button type="submit" class="btn btn-primary px-4">Cek Kompatibilitas</button>
            </div>

        </form>

        <?php if ($hasil !== null): ?>
            <hr class="my-4">

            <h4>Hasil Evaluasi Aturan</h4>
            <ul class="list-group list-group-flush mb-3">
                <?php foreach ($hasil as [$lolos, $pesan]): ?>
                    <li class="list-group-item bg-transparent text-white border-secondary <?= $lolos ? 'ok' : 'gagal' ?>">
                        <strong><?= $lolos ? '✔ LOLOS' : '✘ GAGAL' ?></strong> &nbsp; <?= htmlspecialchars($pesan) ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($status_akhir): ?>
                <div class="alert alert-success fw-bold">
                    ✔ KOMPATIBEL — Semua aturan terpenuhi. Komponen dapat digunakan bersama.
                </div>
            <?php else: ?>
                <div class="alert alert-danger fw-bold">
                    ✘ TIDAK KOMPATIBEL — Ada aturan yang tidak terpenuhi. Periksa komponen yang ditandai merah.
                </div>
            <?php endif; ?>

            <?php if (!empty($rekomendasi)): ?>
                <hr class="my-4">
                <h4 class="mb-3">Rekomendasi Komponen Pengganti</h4>
                </p>

                <?php foreach ($rekomendasi as $key => $grup): ?>
                    <div class="mb-4">
                        <h6 class="text-warning mb-2">
                            <?= htmlspecialchars($grup['label']) ?>
                        </h6>

                        <?php if (empty($grup['items'])): ?>
                            <p class="text-secondary small">Tidak ada alternatif yang ditemukan di database.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-dark table-bordered table-sm mb-0">
                                    <thead class="table-secondary text-dark">
                                        <tr>
                                            <?php
                                            if ($key === 'R1_mobo'): ?>
                                                <th>Nama Motherboard</th>
                                                <th>Socket</th>
                                                <th>Tipe RAM</th>
                                                <th>Slot RAM</th>
                                                <th>Maks RAM</th>
                                                <th>Form Factor</th>
                                            <?php elseif ($key === 'R3_psu'): ?>
                                                <th>Nama PSU</th>
                                                <th>Wattage</th>
                                            <?php else:?>
                                                <th>Nama RAM</th>
                                                <th>Tipe</th>
                                                <th>Keping</th>
                                                <th>Kapasitas</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($grup['items'] as $item): ?>
                                            <tr>
                                                <?php if ($key === 'R1_mobo'): ?>
                                                    <td><?= htmlspecialchars($item['nama']) ?></td>
                                                    <td><?= htmlspecialchars($item['socket']) ?></td>
                                                    <td><?= htmlspecialchars($item['ram_type']) ?></td>
                                                    <td><?= $item['ram_slots'] ?></td>
                                                    <td><?= $item['max_ram_gb'] ?>GB</td>
                                                    <td><?= htmlspecialchars($item['form_factor']) ?></td>
                                                <?php elseif ($key === 'R3_psu'): ?>
                                                    <td><?= htmlspecialchars($item['nama']) ?></td>
                                                    <td><?= $item['wattage'] ?>W</td>
                                                <?php else: ?>
                                                    <td><?= htmlspecialchars($item['nama']) ?></td>
                                                    <td><?= htmlspecialchars($item['ram_type']) ?></td>
                                                    <td><?= $item['jumlah_keping'] ?> keping</td>
                                                    <td><?= $item['kapasitas_gb'] ?>GB</td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        <?php endif; ?>

    </div>

    <h4 class="mb-3">Komponen yang Dicek</h4>
    <div class="row g-4 justify-content-center mb-5">

        <div class="col-12 col-md-4">
            <div class="card h-100 bg-secondary text-white">
                <img src="foto/cpufoto.jpg" class="card-img-top" alt="CPU" style="height:180px; object-fit:cover;">
                <div class="card-body">
                    <h5 class="card-title">CPU (Processor)</h5>
                    <p class="card-text small">Otak dari PC. Kompatibilitas ditentukan oleh tipe soket yang harus cocok dengan motherboard.</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100 bg-secondary text-white">
                <img src="foto/ramfoto.jpg" class="card-img-top" alt="RAM" style="height:180px; object-fit:cover;">
                <div class="card-body">
                    <h5 class="card-title">RAM (Memori)</h5>
                    <p class="card-text small">Tipe RAM (DDR4/DDR5), jumlah keping, dan kapasitas total harus didukung oleh motherboard.</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100 bg-secondary text-white">
                <img src="foto/motherboardfoto.jpg" class="card-img-top" alt="Motherboard" style="height:180px; object-fit:cover;">
                <div class="card-body">
                    <h5 class="card-title">Motherboard</h5>
                    <p class="card-text small">Papan induk yang menghubungkan semua komponen. Soket dan tipe RAM harus sesuai dengan CPU dan RAM.</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100 bg-secondary text-white">
                <img src="foto/vgafoto.jpg" class="card-img-top" alt="GPU" style="height:180px; object-fit:cover;">
                <div class="card-body">
                    <h5 class="card-title">GPU (Kartu Grafis)</h5>
                    <p class="card-text small">Memproses grafis. TDP-nya diperhitungkan bersama CPU untuk memastikan PSU cukup menyuplai daya.</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card h-100 bg-secondary text-white">
                <img src="foto/psufoto.jpg" class="card-img-top" alt="PSU" style="height:180px; object-fit:cover;">
                <div class="card-body">
                    <h5 class="card-title">PSU (Power Supply)</h5>
                    <p class="card-text small">Menyuplai daya ke seluruh sistem. Wattage harus mencukupi total TDP CPU + GPU dengan margin keamanan 40%.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function () {
        const config = {
            theme: 'bootstrap-5',
            width: '100%',
            language: {
                noResults: function () { return 'Tidak ditemukan'; },
                searching:  function () { return 'Mencari...'; },
            }
        };

        $('select[name="cpu_id"]').select2({
            ...config,
            placeholder: '-- Cari / Pilih CPU --',
        });
        $('select[name="mobo_id"]').select2({
            ...config,
            placeholder: '-- Cari / Pilih Motherboard --',
        });
        $('select[name="ram_id"]').select2({
            ...config,
            placeholder: '-- Cari / Pilih RAM --',
        });
        $('select[name="gpu_id"]').select2({
            ...config,
            placeholder: '-- Cari / Pilih GPU --',
        });
        $('select[name="psu_id"]').select2({
            ...config,
            placeholder: '-- Cari / Pilih PSU --',
        });
    });
</script>
</body>
</html>
