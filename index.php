<?php require "config.php";
if(isset($_POST['register'])){
  $nama=$conn->real_escape_string($_POST['nama']); $username=$conn->real_escape_string($_POST['username']);
  $email=$conn->real_escape_string($_POST['email']); $wa=$conn->real_escape_string($_POST['wa']);
  $pass=password_hash($_POST['password'],PASSWORD_DEFAULT); $api=generateApiKey();
  $referred_by=$conn->real_escape_string($_POST['ref_code']??'');
  $cek=$conn->query("SELECT * FROM users WHERE username='$username' OR email='$email'");
  if($cek->num_rows>0){ $err="Username / Email sudah dipakai!"; }
  else{
    $conn->query("INSERT INTO users (nama,username,email,password,wa,saldo,api_key,ref_code,referred_by) VALUES ('$nama','$username','$email','$pass','$wa',2000,'$api','$username','$referred_by')");
    $_SESSION['user_id']=$conn->insert_id; header("Location: dashboard.php"); exit;
  }
}
if(isset($_POST['login'])){
  $u=$conn->real_escape_string($_POST['username']);
  $q=$conn->query("SELECT * FROM users WHERE username='$u' OR email='$u'");
  $user=$q->fetch_assoc();
  if($user && password_verify($_POST['password'],$user['password'])){ $_SESSION['user_id']=$user['id']; header("Location: dashboard.php"); exit; }
  else $err="Username / Password salah!";
}
if(isLogin()){ header("Location: dashboard.php"); exit; }
$services=$conn->query("SELECT * FROM services WHERE status='aktif' LIMIT 8");
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>SURYA PANEL - SMM Panel #1 Indonesia</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<div class="topbar"><div class="wrap"><div>🟢 <b id="onlineCount">2.148</b> User Online &nbsp; ⚡ Rata-rata 5-30 Menit</div><div>CS: 08:00 - 23:00 WIB</div></div></div>
<header><div class="nav"><div class="logo"><img src="assets/img/logo.svg"><div>SURYA<span>PANEL</span><small>SMM PANEL #1</small></div></div><div class="nav-links"><a href="#layanan">Layanan</a><a href="#harga">Harga</a><a href="#testimoni">Testimoni</a></div><div><a href="#login" class="btn-login">Masuk</a> <a href="#login" class="btn-daftar">Daftar Gratis</a></div></div></header>
<section class="hero"><div class="hero-wrap"><div class="hero-left"><span class="badge">🔥 #1 SMM PANEL TERPERCAYA</span><h1>Naikin Followers, Likes & Views<br><span>Harga Mulai Rp 1.000</span></h1><p>Platform otomatis 24 jam. Garansi refill, deposit via QRIS, DANA, OVO, GoPay & Bank.</p><div style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn-white" href="#login">Pesan Sekarang →</a><a class="btn-outline-w" href="#layanan">Lihat Layanan</a></div><div class="hero-stats"><div><b>128.500+</b><span>Total Order</span></div><div><b>12.400+</b><span>Member Aktif</span></div><div><b>4.9 / 5.0</b><span>Rating ★★★★★</span></div></div></div>
<div class="order-card"><h3>🚀 Order Cepat</h3><p style="font-size:13px;color:#64748b">Hitung harga dulu, gratis!</p><label>Kategori</label><select id="landKategori" onchange="document.getElementById('landLayanan').value=this.value"><option value="ig">Instagram Followers</option><option value="tiktok">TikTok Followers</option><option value="yt">YouTube Subscribers</option></select><label>Layanan</label><select id="landLayanan" onchange="hitungLanding()"><option value="15">IG Followers Indo - Rp 15/1000</option><option value="12">TikTok Followers - Rp 12/1000</option><option value="1">TikTok Views - Rp 1/1000</option></select><label>Link Target</label><input id="landLink" placeholder="https://instagram.com/username"><label>Jumlah</label><input id="landJumlah" type="number" value="1000" oninput="hitungLanding()"><div class="price-box"><span>Total<br><small id="landPer1000">Rp 15 / 1000</small></span><b id="landTotal">Rp 15.000</b></div><a href="#login"><button class="btn">PESAN SEKARANG →</button></a></div></div></section>
<div class="section" id="layanan"><h2>Layanan Terlaris 🔥</h2><p>Semua layanan bergaransi refill</p><div class="grid"><?php while($s=$services->fetch_assoc()): ?><div class="card"><div class="icon-box ig">🚀</div><h4><?=e($s['nama'])?></h4><p><?=e($s['kategori'])?> • Min <?=$s['min_order']?></p><div class="price"><?=rupiah($s['harga_per_1000'])?> <small>/ 1000</small></div><a href="#login"><button class="btn btn-outline" style="margin-top:10px">Pilih Layanan</button></a></div><?php endwhile; ?></div></div>
<div class="section" id="harga"><h2>Daftar Harga</h2><div class="table-wrap"><table><tr><th>ID</th><th>Layanan</th><th>Harga / 1000</th><th>Status</th></tr><?php $services2=$conn->query("SELECT * FROM services LIMIT 6"); while($s=$services2->fetch_assoc()): ?><tr><td><?=$s['id']?></td><td><?=e($s['nama'])?></td><td><?=rupiah($s['harga_per_1000'])?></td><td><span class="tag tag-green">AKTIF</span></td></tr><?php endwhile; ?></table></div>
<div style="background:#0f172a;color:white;border-radius:18px;padding:28px;text-align:center;margin-top:35px"><h3>💰 Mau Cuan Pasif? Referral 10%!</h3><p style="color:#94a3b8;margin:10px 0">Ajak temen, dapet 10% dari setiap order temen lu seumur hidup!</p><a href="#login" class="btn btn-green" style="width:auto;padding:13px 24px;display:inline-block">Ambil Link Referral →</a></div>
<h2 style="margin-top:45px" id="testimoni">Apa Kata Mereka? ⭐</h2><div class="testi" style="margin-top:20px"><div class="card"><div class="stars">★★★★★</div><p>"Order TikTok Views 10k, 2 menit langsung masuk!"</p><b>@andi - Jakarta</b></div><div class="card"><div class="stars">★★★★★</div><p>"Followers drop langsung di-refill gratis sama admin."</p><b>@citra - Surabaya</b></div><div class="card"><div class="stars">★★★★★</div><p>"Jadi reseller enak banget, sebulan bisa 2jt dari HP."</p><b>@budi - Bandung</b></div></div></div>
<div class="auth" id="login"><div class="auth-box"><div style="text-align:center"><img src="assets/img/logo.svg" style="width:64px;height:64px;border-radius:14px"></div><h1>SURYA<span style="color:#2563eb">PANEL</span></h1><p>Login / Daftar Gratis</p><?php if(isset($err)) echo "<p class='alert alert-error'>$err</p>"; ?><form method="POST"><h4>Login</h4><input name="username" placeholder="Username / Email" required><input name="password" type="password" placeholder="Password" required><button class="btn" name="login">MASUK →</button><p class="small">Demo: demo / 123456 | Admin: admin / admin123</p></form><hr style="margin:18px 0"><form method="POST"><h4>Daftar + Bonus Rp 2.000</h4><input name="nama" placeholder="Nama Lengkap" required><input name="username" placeholder="Username" required><input name="email" placeholder="Email" required><input name="wa" placeholder="No WhatsApp" required><input name="password" type="password" placeholder="Password" required><input name="ref_code" placeholder="Kode Referral (Opsional)"><button class="btn btn-green" name="register">DAFTAR 🎁</button></form></div></div>
<footer><img src="assets/img/logo.svg" style="width:56px;height:56px;border-radius:14px"><br><br><b>SURYA PANEL</b><br>© 2026 Surya Panel • WA: 0812-3456-7890</footer>
<script src="assets/js/main.js"></script></body></html>