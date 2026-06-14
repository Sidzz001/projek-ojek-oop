<?php

class User {
    protected $nama;
    protected $noHP;

    public function __construct($nama, $noHP) {
        $this->nama = trim($nama);
        $this->noHP = trim($noHP);
    }

    public function getNama() {
        return $this->nama;
    }

    public function getNoHP() {
        return $this->noHP;
    }

    public function getStatus() {
        return "User";
    }

    public function validasi() {

        if (empty($this->nama)) {
            return "Nama tidak boleh kosong";
        }

        if (!is_numeric($this->noHP)) {
            return "Nomor HP harus berupa angka";
        }

        if (strlen($this->noHP) < 10) {
            return "Nomor HP minimal 10 digit";
        }

        return "";
    }
}

class Pelanggan extends User {
    private $poin = 0;

    public function getStatus() {
        return "Pelanggan";
    }

    public function tambahPoin($totalBayar) {
        $this->poin += floor($totalBayar / 10000);
    }

    public function getPoin() {
        return $this->poin;
    }
}

class Layanan {
    private $jenis;
    private $tarif;

    public function __construct($jenis) {
        $this->jenis = $jenis;

        switch ($jenis) {
            case "goRide Reguler":
                $this->tarif = 2500;
                break;

            case "goRide Prioritas":
                $this->tarif = 3000;
                break;

            case "goCar":
                $this->tarif = 4500;
                break;

            case "goCar XL":
                $this->tarif = 6000;
                break;

            case "goFood":
                $this->tarif = 2000;
                break;

            default:
                $this->tarif = 0;
        }
    }

    public function getTarif() {
        return $this->tarif;
    }

    public function getJenisLayanan() {
        return $this->jenis;
    }
}

class Voucher {

    private $kodeVoucher;
    private $diskonPersen;

    private static $daftarVoucher = [
        "HEMAT10" => 0.10,
        "HEMAT20" => 0.20,
        "HEMAT30" => 0.30
    ];

    public function __construct($kode) {

        $kode = strtoupper(trim($kode));

        if (!isset(self::$daftarVoucher[$kode])) {
            throw new Exception("Voucher tidak valid");
        }

        $this->kodeVoucher = $kode;
        $this->diskonPersen = self::$daftarVoucher[$kode];
    }

    public function hitungDiskon($subtotal) {
        return $subtotal * $this->diskonPersen;
    }

    public function getKodeVoucher() {
        return $this->kodeVoucher;
    }
}

abstract class Pembayaran {

    abstract public function getMethod();

    abstract public function getBiayaAdmin();
}

class eWallet extends Pembayaran {

    public function getMethod() {
        return "eWallet";
    }

    public function getBiayaAdmin() {
        return 1000;
    }
}

class TransferBank extends Pembayaran {

    public function getMethod() {
        return "Transfer Bank";
    }

    public function getBiayaAdmin() {
        return 2500;
    }
}

class Cash extends Pembayaran {

    public function getMethod() {
        return "Cash";
    }

    public function getBiayaAdmin() {
        return 0;
    }
}

class Transaksi {

    private $pelanggan;
    private $layanan;
    private $pembayaran;
    private $voucher;
    private $jarakTempuh;

    private static $totalTransaksi = 0;

    public function __construct(
        $pelanggan,
        $layanan,
        $pembayaran,
        $jarakTempuh,
        $voucher = null
    ) {
        $this->pelanggan = $pelanggan;
        $this->layanan = $layanan;
        $this->pembayaran = $pembayaran;
        $this->jarakTempuh = $jarakTempuh;
        $this->voucher = $voucher;

        self::$totalTransaksi++;
    }

    public function hitungSubtotal() {
        return $this->jarakTempuh * $this->layanan->getTarif();
    }

    public function hitungDiskonMember() {

        $subtotal = $this->hitungSubtotal();

        if ($subtotal > 50000) {
            return $subtotal * 0.05;
        }

        return 0;
    }

    public function hitungDiskonVoucher() {

        if ($this->voucher != null) {
            return $this->voucher->hitungDiskon(
                $this->hitungSubtotal()
            );
        }

        return 0;
    }

    public function hitungBiayaAdmin() {
        return $this->pembayaran->getBiayaAdmin();
    }

    public function hitungTotal() {

        $total =
            $this->hitungSubtotal()
            - $this->hitungDiskonMember()
            - $this->hitungDiskonVoucher()
            + $this->hitungBiayaAdmin();

        return $total;
    }

    public function prosesReward() {
        $this->pelanggan->tambahPoin(
            $this->hitungTotal()
        );
    }

    public static function getTotalTransaksi() {
        return self::$totalTransaksi;
    }
}

$error = "";
$trx = null;

if (isset($_POST['submit'])) {

    try {

        $pelanggan = new Pelanggan(
            $_POST['nama'],
            $_POST['nohp']
        );

        $validasi = $pelanggan->validasi();

        if ($validasi != "") {
            throw new Exception($validasi);
        }

        if ($_POST['jarak'] <= 0) {
            throw new Exception(
                "Jarak harus lebih dari 0"
            );
        }

        $layanan = new Layanan(
            $_POST['layanan']
        );

        switch ($_POST['bayar']) {

            case "eWallet":
                $bayar = new eWallet();
                break;

            case "TransferBank":
                $bayar = new TransferBank();
                break;

            default:
                $bayar = new Cash();
        }

        $voucher = null;

        if ($_POST['voucher'] != "") {
            $voucher = new Voucher(
                $_POST['voucher']
            );
        }

        $trx = new Transaksi(
            $pelanggan,
            $layanan,
            $bayar,
            $_POST['jarak'],
            $voucher
        );

        $trx->prosesReward();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>OJeek</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h2>KOjekk - Aplikasi Ojek Online KW</h2>

<?php
if ($error) {
    echo "<div class='error'>$error</div>";
}
?>

<form method="post">

    Nama <br>
    <input type="text" name="nama">
    <br><br>

    No HP <br>
    <input type="text" name="nohp">
    <br><br>

    Jarak (km) <br>
    <input type="number" step="0.1" name="jarak">
    <br><br>

    Layanan <br>
    <select name="layanan">
        <option>goRide Reguler</option>
        <option>goRide Prioritas</option>
        <option>goCar</option>
        <option>goCar XL</option>
        <option>goFood</option>
    </select>
    <br><br>

    Metode Pembayaran <br>
    <select name="bayar">
        <option>Cash</option>
        <option>eWallet</option>
        <option>TransferBank</option>
    </select>
    <br><br>

    Voucher <br>
    <input type="text" name="voucher" placeholder="Masukkan kode voucher (opsional)">
    <br><br>

    <button type="submit" name="submit">
        Proses Transaksi
    </button>

</form>

<?php if ($trx): ?>

<hr>

<div class="struk">

<h3>STRUK PEMBAYARAN</h3>

Nama :
<?= $pelanggan->getNama(); ?>
<br>

No HP :
<?= $pelanggan->getNoHP(); ?>
<br>

Status :
<?= $pelanggan->getStatus(); ?>
<br>

Layanan :
<?= $layanan->getJenisLayanan(); ?>
<br>

Metode Bayar :
<?= $bayar->getMethod(); ?>
<br><br>

Subtotal :
Rp <?= number_format($trx->hitungSubtotal(),0,",","."); ?>
<br>

Diskon Member :
Rp <?= number_format($trx->hitungDiskonMember(),0,",","."); ?>
<br>

Diskon Voucher :
Rp <?= number_format($trx->hitungDiskonVoucher(),0,",","."); ?>
<br>

Total Diskon :
Rp <?= number_format($trx->hitungDiskonMember() + $trx->hitungDiskonVoucher(),0,",","."); ?>
<br>

Biaya Admin :
Rp <?= number_format($trx->hitungBiayaAdmin(),0,",","."); ?>
<br><br>

<b class="total">
Total Bayar :
Rp <?= number_format($trx->hitungTotal(),0,",","."); ?>
</b>

<br><br>

Poin Reward :
<?= $pelanggan->getPoin(); ?> Poin

<br>

Jumlah Transaksi :
<?= Transaksi::getTotalTransaksi(); ?>

</div>

<?php endif;?>