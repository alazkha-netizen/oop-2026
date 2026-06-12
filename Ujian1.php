<?php

class User {
    public $Nama;
    public $NoHp;

    public function __construct($nama, $noHp){
        if(empty($nama)) 
             echo "Nama tidak boleh kosong";
        if(strlen($noHp) < 10) 
            echo "Nomor HP minimal 10 digit";

        $this->Nama = $nama;
        $this->NoHp = $noHp;
    }

    public function getStatus(){
        return "User";
    }
}

class Pelanggan extends User {
    public $poin = 0;
    public $totalBayar;

    public function getStatus(){
        return "Pelanggan";
    }

    public function tambahPoin($totalBayar){
        $this->poin += floor($totalBayar / 10000);
    }
}

class Layanan {
    public $jenisLayanan;
    public $tarif;

    public function __construct($jenisLayanan){
        $this->jenisLayanan = $jenisLayanan;

        if($jenisLayanan == "GoRide Regular"){
            $this->tarif = 2000;
        } else if($jenisLayanan == "GoRide Prioritas"){
            $this->tarif = 3000;
        } else if($jenisLayanan == "GoCar"){
            $this->tarif = 4000;
        } else if($jenisLayanan == "GoCar XL"){
            $this->tarif = 5000;
        } else if($jenisLayanan == "GoFood"){
            $this->tarif = 6000;
        } else {
            $this->tarif = 0; 
        }
    }

    public function getTarif(){
        return $this->tarif;
    }

    public function getJenisLayanan(){
        return $this->jenisLayanan;
    }
}


class Voucher {
    public $kodeVoucher;
    public $diskonPersen;
    public $subtotal;

    public function __construct($kodeVoucher){
        $this->kodeVoucher = $kodeVoucher;

        if($kodeVoucher == "Hemat10"){
            $this->diskonPersen = 10;
        } else if($kodeVoucher == "Hemat20"){
            $this->diskonPersen = 20;
        } else if($kodeVoucher == "Hemat30"){
            $this->diskonPersen = 30;
        } else {
            throw new Exception("Voucher tidak valid");
        }
    }

    public function hitungDiskon($subtotal){
        return ($subtotal * $this->diskonPersen) / 100;
    }
}


class Pembayaran {
    public function getMethod(){
        return "Pembayaran";
    }
}

class EWallet extends Pembayaran {
    public function getMethod(){
        return "E-Wallet";
    }
}

class TransferBank extends Pembayaran {
    public function getMethod(){
        return "Transfer Bank";
    }
}

class Cash extends Pembayaran {
    public function getMethod(){
        return "Cash";
    }
}

class Transaksi {
    public $pelanggan;
    public $layanan;
    public $voucher;
    public $pembayaran;
    public $jarakTempuh;
    private static $totalTransaksi = 0;

    public function hitungSubtotal(){
        if($this->jarakTempuh <= 0){
        } else {
            ("Jarak harus lebih dari 0");
        }
        return $this->layanan->getTarif() * $this->jarakTempuh;
    }

    public function hitungDiskonMember($subtotal){
        return $subtotal > 50000 ? $subtotal * 0.05 : 0;
    }

    public function hitungDiskonVoucher($subtotal){
        return $this->voucher ? $this->voucher->hitungDiskon($subtotal) : 0;
    }

    public function hitungBiayaAdmin(){
        if($this->pembayaran instanceof EWallet) return 1000;
        if($this->pembayaran instanceof TransferBank) return 2000;
        return 0;
    }

    public function hitungTotal(){
        $subtotal = $this->hitungSubtotal();
        $diskonMember = $this->hitungDiskonMember($subtotal);
        $diskonVoucher = $this->hitungDiskonVoucher($subtotal);
        $admin = $this->hitungBiayaAdmin();

        $total = $subtotal - $diskonMember - $diskonVoucher + $admin;

        self::$totalTransaksi++;
        return [$total, $subtotal, $diskonMember, $diskonVoucher, $admin];
    }

    public static function getTotalTransaksi(){
        return self::$totalTransaksi;
    }
}


$hasil = "";

if(isset($_POST['hitung'])){
    
    if(empty($_POST['nama'])){
        $hasil = "<p style='color:red'>Nama tidak boleh kosong!</p>";
    } else if(strlen($_POST['nohp']) < 10){
        $hasil = "<p style='color:red'>Nomor HP minimal 10 digit!</p>";
    } else if(empty($_POST['jarak']) || $_POST['jarak'] <= 0){
        $hasil = "<p style='color:red'>Jarak tempuh harus lebih dari 0 KM!</p>";
    } else {
        
        $pelanggan = new Pelanggan($_POST['nama'], $_POST['nohp']);
        $layanan   = new Layanan($_POST['layanan']);

        if($_POST['pembayaran'] == "EWallet"){
            $pembayaran = new EWallet();
        } else if($_POST['pembayaran'] == "TransferBank"){
            $pembayaran = new TransferBank();
        } else {
            $pembayaran = new Cash();
        }

        $voucher = !empty($_POST['voucher']) ? new Voucher($_POST['voucher']) : null;

        $transaksi = new Transaksi();
        $transaksi->pelanggan   = $pelanggan;
        $transaksi->layanan     = $layanan;
        $transaksi->voucher     = $voucher;
        $transaksi->pembayaran  = $pembayaran;
        $transaksi->jarakTempuh = $_POST['jarak'];

        list($total, $subtotal, $diskonMember, $diskonVoucher, $admin) = $transaksi->hitungTotal();

        $pelanggan->tambahPoin($total);

        $hasil = "
        <h3 style='color:green'>Detail Transaksi</h3>
        Nama: {$pelanggan->Nama}<br>
        No HP: {$pelanggan->NoHp}<br>
        Status: {$pelanggan->getStatus()}<br>
        Layanan: {$layanan->getJenisLayanan()}<br>
        Voucher: {$voucher->kodeVoucher}<br>
        Pembayaran: {$pembayaran->getMethod()}<br>
        Subtotal: Rp " . number_format($subtotal,0,",",".") . "<br>
        Diskon Member: Rp " . number_format($diskonMember,0,",",".") . "<br>
        Diskon Voucher: Rp " . number_format($diskonVoucher,0,",",".") . "<br>
        Biaya Admin: Rp " . number_format($admin,0,",",".") . "<br>
        <strong>Total Bayar: Rp " . number_format($total,0,",",".") . "</strong><br>
        Poin: {$pelanggan->poin}<br>
        Total Transaksi: " . Transaksi::getTotalTransaksi();
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Ojek Online</title>
    <style>
        * {
  font-family: Arial, sans-serif;
  box-sizing: border-box;
}

body {
  background-color: #E5FAFF;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  min-height: 100vh;
  margin: 0;
  padding: 40px 0;
}

.container {
  width: 100%;
  max-width: 480px;
  background: #fff;
  padding: 25px 30px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  text-align: left;
}

h2 {
  text-align: center;
  margin-bottom: 20px;
  color: #23A4C4;
}

label {
  font-weight: bold;
  display: block;
  margin-bottom: 6px;
  color: #333;
}

.input,
.form-select {
  height: 38px;
  width: 100%;
  padding: 6px 10px;
  border: 1px solid #ccc;
  border-radius: 6px;
  margin-bottom: 15px;
  font-size: 14px;
}

.input:focus,
.form-select:focus {
  border-color: #23A4C4;
  outline: none;
  box-shadow: 0 0 4px rgba(35,164,196,0.4);
}

.btn {
  background-color: #23A4C4;
  border: none;
  border-radius: 6px;
  height: 42px;
  width: 100%;
  color: #fff;
  font-size: 15px;
  font-weight: bold;
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.btn:hover {
  background-color: #1a7f96;
}

.hasil {
  margin-top: 25px;
  background: #f9f9f9;
  padding: 18px;
  border-radius: 8px;
  border: 1px solid #ddd;
  line-height: 1.6;
}

    </style>
</head>
<body>
<div class="container">
    <h2>ojeg online</h2>
    <form method="POST">
        <label>Nama :</label><br>
        <input class="input" type="text" name="nama" placeholder="Masukkan Nama" required><br><br>
        <label>No HP :</label><br>
        <input class="input" type="number" name="nohp" placeholder="Masukkan Nomor Telepon" required><br><br>
        <label>Jarak Tempuh (KM) :</label><br>
        <input class="input" type="number" name="jarak" placeholder="Masukkan Jarak Tempuh" required><br><br>
        <label>Layanan :</label><br>
        <select class="form-select" name="layanan" required>
            <option value="">Pilih Layanan</option>
            <option value="GoRide Regular">GoRide Regular</option>
            <option value="GoRide Prioritas">GoRide Prioritas</option>
            <option value="GoCar">GoCar</option>
            <option value="GoCar XL">GoCar XL</option>
            <option value="GoFood">GoFood</option>
        </select><br><br>
        <label>Voucher :</label><br>
            <select class="form-select" name="voucher">
                <option value="">voucher</option>
                <option value="Hemat10">Hemat10</option>
                <option value="Hemat20">Hemat20</option>
                <option value="Hemat30">Hemat30</option>
            </select><br><br>
        <label>Metode Pembayaran :</label><br>
        <select class="form-select" name="pembayaran" required>
            <option value="">Pilih Pembayaran</option>
            <option value="EWallet">E-Wallet</option>
            <option value="TransferBank">Transfer Bank</option>
            <option value="Cash">Cash</option>
        </select><br><br>
        <button type="submit" name="hitung" class="btn">Hitung Transaksi</button>
    </form>

    <?php
    if($hasil != ""){
        echo "<div class='hasil'>$hasil</div>";
    }
    ?>
</div>
</body>
</html>