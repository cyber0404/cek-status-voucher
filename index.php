<?php
date_default_timezone_set('Asia/Jakarta');
require_once 'config.php';
require_once 'routeros_api.class.php';

$result = null;
$error  = null;

// Jika tombol Reset ditekan, arahkan ke halaman kosong bersih
if (isset($_GET['reset'])) {
    header('Location: index.php');
    exit;
}

// Pola PRG: ubah POST menjadi GET redirect agar refresh tidak mengulang POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postKode = isset($_POST['kode']) ? trim($_POST['kode']) : '';
    if ($postKode !== '') {
        header('Location: index.php?kode=' . urlencode($postKode));
        exit;
    }
    header('Location: index.php');
    exit;
}

$kode = isset($_GET['kode']) ? trim($_GET['kode']) : '';

function mikrotikToSeconds($str) {
    if (!$str || $str === '0s') return 0;
    preg_match_all('/(\d+)([wdhms])/', $str, $matches, PREG_SET_ORDER);
    $sec = 0;
    $map = ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1];
    foreach ($matches as $m) {
        $sec += (int)$m[1] * $map[$m[2]];
    }
    return $sec;
}

function secondsToHuman($sec) {
    if ($sec <= 0) return '0 Detik (Habis)';
    $d = floor($sec / 86400);
    $h = floor(($sec % 86400) / 3600);
    $m = floor(($sec % 3600) / 60);
    $s = $sec % 60;
    $parts = [];
    if ($d > 0) $parts[] = "$d Hari";
    if ($h > 0) $parts[] = "$h Jam";
    if ($m > 0) $parts[] = "$m Menit";
    if (empty($parts) && $s > 0) $parts[] = "$s Detik";
    return implode(' ', $parts);
}

function parseMikrotikDateTime($rawStr) {
    if (!$rawStr || $rawStr === '-') return false;
    $clean = trim($rawStr);
    $tz = new DateTimeZone('Asia/Jakarta');

    $dt = DateTime::createFromFormat('M/d/Y H:i:s', strtolower($clean), $tz);
    if ($dt instanceof DateTime) return $dt->getTimestamp();

    $dt = DateTime::createFromFormat('M/d/Y H:i', strtolower($clean), $tz);
    if ($dt instanceof DateTime) return $dt->getTimestamp();

    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $clean, $tz);
    if ($dt instanceof DateTime) return $dt->getTimestamp();

    $ts = strtotime(str_replace('/', ' ', $clean));
    return $ts ?: false;
}

function formatIndoDateTime($rawOrTs) {
    if (!$rawOrTs || $rawOrTs === '-') return '-';
    $ts = is_int($rawOrTs) ? $rawOrTs : parseMikrotikDateTime($rawOrTs);
    if (!$ts) return (string)$rawOrTs;

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $tgl = date('d', $ts);
    $bln = $bulan[(int)date('n', $ts)];
    $thn = date('Y', $ts);
    $jam = date('H:i:s', $ts);
    return "$jam - $tgl $bln $thn";
}

if ($kode !== '') {
    $API = new RouterosAPI();
    $API->port = (int)$config['port'];
    $API->attempts = 1;
    $API->timeout = 3;

    if ($API->connect($config['host'], $config['user'], $config['pass'])) {
        $users      = $API->comm('/ip/hotspot/user/print', ['?name' => $kode]);
        $active     = $API->comm('/ip/hotspot/active/print', ['?user' => $kode]);
        $schedulers = $API->comm('/system/scheduler/print', ['?name' => $kode]);
        $clocks     = $API->comm('/system/clock/print');

        if (count($users) === 0) {
            $API->disconnect();
            $error = "Kode voucher <b>" . htmlspecialchars($kode) . "</b> tidak ditemukan atau sudah habis masa aktifnya (terhapus otomatis).";
        } else {
            $u           = $users[0];
            $uptimeStr   = $u['uptime'] ?? '0s';
            $activeUpStr = $active[0]['uptime'] ?? '0s';
            $limitStr    = $u['limit-uptime'] ?? '';
            $profile     = $u['profile'] ?? '-';
            $rawComment  = trim($u['comment'] ?? '');
            $isOnline    = count($active) > 0;

            $uptimeUserSec   = mikrotikToSeconds($uptimeStr);
            $uptimeActiveSec = $isOnline ? mikrotikToSeconds($activeUpStr) : 0;
            $totalUptimeSec  = max($uptimeUserSec, $uptimeActiveSec);
            $limSec          = mikrotikToSeconds($limitStr);

            $nowTs = time();
            if (!empty($clocks[0]['date']) && !empty($clocks[0]['time'])) {
                $clkTs = parseMikrotikDateTime($clocks[0]['date'] . ' ' . $clocks[0]['time']);
                if ($clkTs) {
                    $nowTs = $clkTs;
                }
            }

            $expRaw = '-';
            if ($rawComment !== '' && preg_match('/^([a-zA-Z]{3}\/\d{2}\/\d{4}|\d{4}-\d{2}-\d{2})\s+\d{2}:\d{2}(?::\d{2})?/', $rawComment, $mDate)) {
                $expRaw = $mDate[0];
            }

            $endTs   = parseMikrotikDateTime($expRaw);
            $startTs = false;

            if (count($schedulers) > 0) {
                $sch = $schedulers[0];
                if (!empty($sch['next-run'])) {
                    $schNextTs = parseMikrotikDateTime($sch['next-run']);
                    if ($schNextTs) {
                        $endTs = $schNextTs;
                    }
                }
                if (!empty($sch['start-date']) && !empty($sch['start-time'])) {
                    $schStartTs = parseMikrotikDateTime($sch['start-date'] . ' ' . $sch['start-time']);
                    if ($schStartTs) {
                        $startTs = $schStartTs;
                    }
                }
            }

            if ($endTs && $limSec > 0) {
                $startTs = $endTs - $limSec;
            } elseif ($startTs && $limSec > 0 && !$endTs) {
                $endTs = $startTs + $limSec;
            } elseif (!$startTs && $totalUptimeSec > 0) {
                $startTs = max(0, $nowTs - $totalUptimeSec);
                if ($limSec > 0 && !$endTs) {
                    $endTs = $startTs + $limSec;
                }
            }

            $ipAddr  = '-';
            $macAddr = '-';
            $device  = '-';

            if ($isOnline) {
                $ipAddr  = $active[0]['address'] ?? '-';
                $macAddr = $active[0]['mac-address'] ?? '-';
            } elseif (!empty($u['mac-address'])) {
                $macAddr = $u['mac-address'];
            }

            if ($macAddr !== '-') {
                $leases = $API->comm('/ip/dhcp-server/lease/print', ['?mac-address' => $macAddr]);
                if (count($leases) > 0) {
                    if (!empty($leases[0]['host-name'])) {
                        $device = $leases[0]['host-name'];
                    }
                    if ($ipAddr === '-' && !empty($leases[0]['address'])) {
                        $ipAddr = $leases[0]['address'] . ' (Terakhir)';
                    }
                }
            }

            $API->disconnect();

            if ($limitStr !== '' && $limSec > 0) {
                $sisaSec = max(0, $limSec - $totalUptimeSec);
                $sisa    = $sisaSec > 0 ? secondsToHuman($sisaSec) : '0 Detik (Habis)';
            } else {
                $sisa = 'Unlimited';
            }

            $sudahDipakaiTampil = secondsToHuman($totalUptimeSec);

            if ($limSec > 0 && $totalUptimeSec >= $limSec) {
                $status = 'EXPIRED (Waktu Habis)';
                $badge  = 'bg-danger';
            } elseif ($isOnline) {
                $status = 'SEDANG DIPAKAI (ONLINE)';
                $badge  = 'bg-success';
            } elseif ($totalUptimeSec > 0 || $endTs !== false) {
                $status = 'SUDAH DIPAKAI (OFFLINE)';
                $badge  = 'bg-warning text-dark';
            } else {
                $status = 'BELUM DIPAKAI (BARU)';
                $badge  = 'bg-primary';
            }

            $result = [
                'kode'       => $kode,
                'profile'    => $profile,
                'status'     => $status,
                'badge'      => $badge,
                'uptime'     => $sudahDipakaiTampil,
                'limit'      => $limitStr ?: 'Unlimited',
                'sisa'       => $sisa,
                'mulai'      => $startTs ? formatIndoDateTime($startTs) : '-',
                'berakhir'   => $endTs ? formatIndoDateTime($endTs) : formatIndoDateTime($expRaw),
                'ip'         => $ipAddr,
                'mac'        => $macAddr,
                'device'     => $device,
                'comment'    => $rawComment !== '' ? $rawComment : '-',
                'dicek_pada' => formatIndoDateTime($nowTs) . ' WIB'
            ];
        }
    } else {
        $error = "Gagal terhubung ke server MikroTik. Silakan hubungi admin Gobes Net.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gobes Net - Cek Status Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a href="index.php?reset=1" class="navbar-brand fw-bold">Gobes Net</a>
        <a href="admin.php" class="btn btn-outline-light btn-sm">Login Admin</a>
    </div>
</nav>

<div class="container py-4" style="max-width: 560px;">
    <div class="text-center mb-4 mt-2">
        <h1 class="fw-bolder text-primary mb-1" style="letter-spacing: 1px;">GOBES NET</h1>
        <p class="text-muted mb-0">Layanan Cek Status & Sisa Waktu Voucher WiFi</p>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h5 class="card-title text-center mb-3">Masukkan Kode Voucher</h5>
            <form method="POST">
                <div class="input-group mb-2">
                    <input type="text" name="kode" class="form-control form-control-lg text-center fw-bold" placeholder="Ketik kode voucher di sini..." value="<?= htmlspecialchars($kode) ?>" required autofocus>
                    <button class="btn btn-primary px-4 fw-bold" type="submit">CEK</button>
                    <?php if ($kode !== '' || $result || $error): ?>
                        <a href="index.php?reset=1" class="btn btn-outline-secondary px-3 fw-semibold" title="Hapus & Kosongkan">Hapus</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($error): ?>
                <div class="alert alert-danger mt-3 mb-0"><?= $error ?></div>
            <?php endif; ?>

            <?php if ($result): ?>
                <div class="border rounded p-3 mt-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Status Voucher:</span>
                        <span class="badge fs-6 <?= $result['badge'] ?>"><?= $result['status'] ?></span>
                    </div>
                    <hr class="my-2">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted">Kode Voucher</td><td class="fw-bold text-end"><?= htmlspecialchars($result['kode']) ?></td></tr>
                        <tr><td class="text-muted">Paket / Profile</td><td class="text-end"><?= htmlspecialchars($result['profile']) ?></td></tr>
                        <tr><td class="text-muted">Sudah Terpakai</td><td class="fw-semibold text-end"><?= htmlspecialchars($result['uptime']) ?></td></tr>
                        <tr><td class="text-muted">Batas Durasi</td><td class="text-end"><?= htmlspecialchars($result['limit']) ?></td></tr>
                        <tr><td class="text-muted">Estimasi Sisa Waktu</td><td class="fw-bold text-success text-end"><?= htmlspecialchars($result['sisa']) ?></td></tr>
                        <tr><td colspan="2"><hr class="my-1"></td></tr>
                        <tr><td class="text-muted">Mulai Login</td><td class="fw-semibold text-end"><?= htmlspecialchars($result['mulai']) ?></td></tr>
                        <tr><td class="text-muted">Berakhir Pada</td><td class="fw-semibold text-danger text-end"><?= htmlspecialchars($result['berakhir']) ?></td></tr>
                        <tr><td colspan="2"><hr class="my-1"></td></tr>
                        <tr><td class="text-muted">IP Address</td><td class="font-monospace text-end"><?= htmlspecialchars($result['ip']) ?></td></tr>
                        <tr><td class="text-muted">MAC Address</td><td class="font-monospace text-end"><?= htmlspecialchars($result['mac']) ?></td></tr>
                        <tr><td class="text-muted">Nama Device</td><td class="text-end"><?= htmlspecialchars($result['device']) ?></td></tr>
                        <tr><td class="text-muted">Comment / Keterangan</td><td class="text-end text-break"><?= htmlspecialchars($result['comment']) ?></td></tr>
                        <tr><td class="text-muted">Waktu Pengecekan</td><td class="text-end small"><?= htmlspecialchars($result['dicek_pada']) ?></td></tr>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold">
            Panduan Cara Cek Voucher (Untuk Agen & Pembeli)
        </div>
        <div class="card-body small text-secondary">
            <ol class="ps-3 mb-3">
                <li class="mb-1">Ketik <b>Kode Voucher</b> pada kotak di atas (perhatikan huruf besar/kecil dan tanda baca harus sama persis, jangan ada spasi).</li>
                <li class="mb-1">Tekan tombol biru <b>CEK</b>.</li>
                <li>Lihat hasil status yang muncul di layar:</li>
            </ol>
            <ul class="list-unstyled mb-0">
                <li class="mb-2"><span class="badge bg-primary">BELUM DIPAKAI (BARU)</span> : Voucher masih baru/utuh, belum pernah login sama sekali.</li>
                <li class="mb-2"><span class="badge bg-success">SEDANG DIPAKAI (ONLINE)</span> : Voucher sudah aktif dan sedang tersambung ke WiFi.</li>
                <li class="mb-2"><span class="badge bg-warning text-dark">SUDAH DIPAKAI (OFFLINE)</span> : Voucher sudah pernah dipakai login, saat ini perangkat sedang putus/offline.</li>
                <li><span class="badge bg-danger">EXPIRED / Tidak Ditemukan</span> : Masa aktif voucher sudah habis atau kode yang diketik salah.</li>
            </ul>
        </div>
    </div>
</div>
</body>
</html>
