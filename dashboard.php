<?php require "config.php"; require "provider.php";
if(!isLogin()){ header("Location: index.php"); exit; }
$user=getUser($conn); $uid=$user['id'];
if(isset($_POST['order'])){
  $sid=(int)$_POST['service_id']; $link=$conn->real_escape_string($_POST['link']); $jumlah=(int)$_POST['jumlah'];
  $s=$conn->query("SELECT * FROM services WHERE id='$sid'")->fetch_assoc();
  $total=ceil($s['harga_per_1000']*$jumlah/1000);
  if($user['saldo']<$total) $err="Saldo kurang! Saldo lu ".rupiah($user['saldo']);
  elseif($jumlah<$s['min_order']) $err="Minimal order {$s['min_order']}";
  else{
    $conn->query("UPDATE users SET saldo=saldo-$total WHERE id='$uid'");
    $conn->query("INSERT INTO orders (user_id,service_id,layanan,link,jumlah,harga_total) VALUES ('$uid','$sid','{$s['nama']}','$link','$jumlah','$total')");
    $oid=$conn->insert_id;
    $prov=new SMMProvider();
    $res=$prov->buatOrder($s['provider_service_id'],$link,$jumlah);
    if(isset($res['order']) && $res['order']>0){
      $conn->query("UPDATE orders SET provider_order_id='{$res['order']}' WHERE id='$oid'");
      $ok="Order #$oid berhasil! Udah diterusin ke provider (ID: {$res['order']}).";
    } else {
      // Kalo provider_service_id masih 0 (belum setting provider), anggap order manual / demo
      if($s['provider_service_id']==0){ $ok="Order #$oid berhasil dibuat! (Mode Demo - Provider belum disetting, cek di admin.php)"; }
      else{
        $conn->query("UPDATE users SET saldo=saldo+$total WHERE id='$uid'");
        $conn->query("UPDATE orders SET status='batal' WHERE id='$oid'");
        $err="Provider error, saldo dibalikin. ".($res['error']??'');
      }
    }
    if($user['referred_by']){
      $ref=$conn->query("SELECT * FROM users WHERE ref_code='{$user['referred_by']}'")->fetch_assoc();
      if($ref){ $komisi=floor($total*0.10); $conn->query("UPDATE users SET komisi=komisi+$komisi WHERE id='{$ref['id']}'"); $conn->query("INSERT INTO referrals (referrer_id,referred_id,komisi) VALUES ('{$ref['id']}','$uid','$komisi')"); }
    }
    kirimNotifWA($user['wa'],"🚀 Order #$oid lu berhasil! {$s['nama']} x $jumlah");
    $user=getUser($conn);
  }
}
if(isset($_POST['deposit'])){
  $nominal=(int)$_POST['nominal']; $metode=$conn->real_escape_string($_POST['metode']);
  $bonus=str_contains($metode,'QRIS')?floor($nominal*0.10):0; $tot=$nominal+$bonus;
  $conn->query("UPDATE users SET saldo=saldo+$tot WHERE id='$uid'");
  $conn->query("INSERT INTO deposits (user_id,metode,nominal,bonus,total_dapat) VALUES ('$uid','$metode','$nominal','$bonus','$tot')");
  $ok="Deposit berhasil! + ".rupiah($tot); $user=getUser($conn);
}
if(isset($_POST['cair_komisi'])){
  if($user['komisi']<10000) $err="Komisi minimal cair Rp 10.000";
  else{ $j=$user['komisi']; $conn->query("UPDATE users SET komisi=0, saldo=saldo+$j WHERE id='$uid'"); $ok="Komisi ".rupiah($j)." dicairkan!"; $user=getUser($conn); }
}
if(isset($_POST['tiket'])){
  $judul=$conn->real_escape_string($_POST['judul']); $kat=$conn->real_escape_string($_POST['kategori']); $desc=$conn->real_escape_string($_POST['deskripsi']);
  $conn->query("INSERT INTO tickets (user_id,judul,kategori,deskripsi) VALUES ('$uid','$judul','$kat','$desc')"); $ok="Tiket dibuat!";
}
if(isset($_POST['new_api'])){ $n=generateApiKey(); $conn->query("UPDATE users SET api_key='$n' WHERE id='$uid'"); $user=getUser($conn); $ok="API Key baru dibuat!"; }
$services=$conn->query("SELECT * FROM services WHERE status!='nonaktif'");
$orders=$conn->query("SELECT * FROM orders WHERE user_id='$uid' ORDER BY id DESC LIMIT 20");
$deposits=$conn->query("SELECT * FROM deposits WHERE user_id='$uid' ORDER BY id DESC LIMIT 10");
$tickets=$conn->query("SELECT * FROM tickets WHERE user_id='$uid' ORDER BY id DESC");
$downlines=$conn->query("SELECT u.username, u.created_at, (SELECT COALESCE(SUM(harga_total),0) FROM orders WHERE user_id=u.id) as tot FROM users u WHERE u.referred_by='{$user['ref_code']}'");
$page=$_GET['page']??'dashboard';
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Dashboard - SURYA PANEL</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="topnav"><div class="topnav-in"><div class="logo"><img src="assets/img/logo.svg"><div style="font-size:18px">SURYA<span>PANEL</span></div><span style="font-size:11px;background:#dbeafe;color:#1d4ed8;padding:3px 8px;border-radius:999px"><?=$user['role']=='admin'?'ADMIN':'MEMBER'?></span></div><div style="display:flex;gap:10px;align-items:center"><span class="saldo">💰 <?=rupiah($user['saldo'])?></span><span>Halo, <b><?=e($user['nama'])?></b></span><a href="logout.php" class="btn-top">Keluar</a></div></div></div>
<div class="app"><div class="grid2"><div class="sidebar"><div class="side-title">MENU UTAMA</div>
<a class="menu <?=$page=='dashboard'?'active':''?>" href="?page=dashboard">📊 Dashboard</a>
<a class="menu <?=$page=='order'?'active':''?>" href="?page=order">🛒 Pesan Layanan</a>
<a class="menu <?=$page=='riwayat'?'active':''?>" href="?page=riwayat">📜 Riwayat Order</a>
<a class="menu <?=$page=='saldo'?'active':''?>" href="?page=saldo">💰 Isi Saldo <span class="badge">QRIS</span></a>
<div class="side-title">CUAN 💰</div><a class="menu <?=$page=='referral'?'active':''?>" href="?page=referral">👥 Referral <span class="badge" style="background:#16a34a">10%</span></a>
<div class="side-title">LAINNYA</div><a class="menu <?=$page=='api'?'active':''?>" href="?page=api">🔑 API Key</a><a class="menu <?=$page=='tiket'?'active':''?>" href="?page=tiket">🎫 Tiket Bantuan</a>
<?php if($user['role']=='admin'): ?><div class="side-title">ADMIN</div><a class="menu" href="admin.php">👑 Panel Admin</a><?php endif; ?>
</div><div class="content">
<?php if(isset($err)) echo "<p class='alert alert-error'>$err</p>"; if(isset($ok)) echo "<p class='alert alert-success'>$ok</p>"; ?>
<?php if($page=='dashboard'): ?><h2>Dashboard 👋</h2><p>Selamat datang, <?=e($user['nama'])?>!</p><div class="stat-grid"><div class="stat"><small>💰 Saldo</small><b><?=rupiah($user['saldo'])?></b></div><div class="stat"><small>💰 Komisi Referral</small><b><?=rupiah($user['komisi'])?></b><span>Bisa dicairkan</span></div><div class="stat"><small>🔑 API Key</small><p style="font-size:12px;word-break:break-all"><?=$user['api_key']?></p></div><div class="stat"><small>🔗 Link Referral</small><p style="font-size:12px">suryapanel.id/r/<?=$user['ref_code']?></p></div></div><div class="card"><h4>📢 Pengumuman</h4><p>🔥 PROMO: Deposit QRIS bonus 10%!<br>💰 Ajak temen = dapet 10% komisi seumur hidup.</p><a href="?page=order" class="btn" style="width:auto;padding:10px 18px;display:inline-block">Pesan Sekarang →</a></div>
<?php elseif($page=='order'): ?><h2>Pesan Layanan 🛒</h2><form method="POST"><label>Layanan</label><select name="service_id" id="service" onchange="hitungHarga()"><?php $services->data_seek(0); while($s=$services->fetch_assoc()): ?><option value="<?=$s['id']?>" data-harga="<?=$s['harga_per_1000']?>"><?=e($s['nama'])?> - <?=rupiah($s['harga_per_1000'])?>/1000 (Min <?=$s['min_order']?>)</option><?php endwhile; ?></select><label>Link Target</label><input name="link" placeholder="https://instagram.com/username" required><label>Jumlah</label><input name="jumlah" id="jumlah" type="number" value="1000" oninput="hitungHarga()" required><div class="price-box"><span>Total<br><small id="per1000">Rp 15 / 1000</small></span><b id="totalHarga">Rp 15.000</b></div><button class="btn" name="order">BUAT PESANAN 🚀</button></form>
<?php elseif($page=='riwayat'): ?><h2>Riwayat Order 📜</h2><table class="table"><tr><th>ID</th><th>Layanan</th><th>Link</th><th>Jumlah</th><th>Harga</th><th>Status</th></tr><?php while($o=$orders->fetch_assoc()): ?><tr><td>#<?=$o['id']?></td><td><?=e($o['layanan'])?></td><td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=e($o['link'])?></td><td><?=$o['jumlah']?></td><td><?=rupiah($o['harga_total'])?></td><td><span class="tag <?= $o['status']=='selesai'?'tag-green':'tag-yellow' ?>"><?=strtoupper($o['status'])?></span></td></tr><?php endwhile; ?></table>
<?php elseif($page=='saldo'): ?><h2>Isi Saldo 💰</h2><p>QRIS bonus 10% otomatis!</p><div class="flex"><div class="card"><form method="POST"><label>Nominal</label><select name="nominal" id="nominal" onchange="hitungDeposit()"><option value="10000">Rp 10.000</option><option value="20000" selected>Rp 20.000</option><option value="50000">Rp 50.000</option><option value="100000">Rp 100.000</option></select><div style="background:#f0fdf4;padding:10px;border-radius:10px;margin-top:10px;font-size:13px">Bonus QRIS: <b id="bonusText" style="color:#16a34a">+ Rp 2.000</b><br>Total dapet: <b id="totalDeposit">Rp 22.000</b></div><label>Metode</label><select name="metode" id="metode" onchange="hitungDeposit()"><option>QRIS - Semua E-Wallet (Bonus 10%)</option><option>DANA</option><option>OVO</option><option>GoPay</option><option>Transfer Bank BCA</option></select><button class="btn btn-green" name="deposit">DEPOSIT SEKARANG →</button></form></div><div class="card"><div class="qris-box"><b>QRIS SURYA PANEL</b><img src="assets/img/qris.png" alt="QRIS" onerror="this.style.display='none';this.parentElement.innerHTML+='<p style=\'font-size:40px\'>📷</p><p>Upload foto QRIS lu ke assets/img/qris.png</p>'"><p style="font-size:12px">Scan pake DANA / OVO / GoPay</p><b id="qrNominal">Rp 20.000</b></div></div></div><h4 style="margin-top:16px">Riwayat Deposit</h4><table class="table"><tr><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Bonus</th><th>Status</th></tr><?php while($d=$deposits->fetch_assoc()): ?><tr><td><?=$d['created_at']?></td><td><?=$d['metode']?></td><td><?=rupiah($d['nominal'])?></td><td>+ <?=rupiah($d['bonus'])?></td><td><span class="tag tag-green">SUKSES</span></td></tr><?php endwhile; ?></table>
<?php elseif($page=='referral'): ?><h2>Referral - Cuan Pasif 💰</h2><div class="ref-box"><h3>🔗 Link Referral Lu</h3><div class="ref-link"><span>https://suryapanel.id/r/<?=$user['ref_code']?></span><button class="btn btn-green" style="width:auto;margin:0;padding:8px 14px" onclick="copyText('https://suryapanel.id/r/<?=$user['ref_code']?>','Link referral dicopy!')">Copy</button></div><p style="font-size:13px;color:#cbd5e1">Share ke WA / IG / TikTok. Tiap temen order, lu dapet 10%!</p></div><p style="margin:12px 0">Total Komisi: <b style="color:#16a34a"><?=rupiah($user['komisi'])?></b> (Min cair Rp 10.000)</p><form method="POST"><button class="btn btn-green" name="cair_komisi">Cairkan Komisi ke Saldo 💰</button></form><h4 style="margin-top:16px">Downline Lu</h4><table class="table"><tr><th>Username</th><th>Daftar</th><th>Total Order</th></tr><?php while($dl=$downlines->fetch_assoc()): ?><tr><td>@<?=e($dl['username'])?></td><td><?=$dl['created_at']?></td><td><?=rupiah($dl['tot'])?></td></tr><?php endwhile; ?></table>
<?php elseif($page=='api'): ?><h2>API Key 🔑</h2><div class="api-box"><span><?=$user['api_key']?></span><button class="btn" style="width:auto;margin:0;padding:8px 14px" onclick="copyText('<?=$user['api_key']?>','API Key dicopy!')">Copy</button></div><form method="POST" style="margin-top:10px"><button class="btn" name="new_api">🔄 Generate Ulang API Key</button></form><div style="background:#f8fafc;padding:12px;border-radius:10px;margin-top:12px;font-family:monospace;font-size:12px">GET https://suryapanel.id/api.php?api_key=<?=$user['api_key']?>&action=order&service_id=1&link=instagram.com/surya&quantity=1000</div>
<?php elseif($page=='tiket'): ?><h2>Tiket Bantuan 🎫</h2><form method="POST"><input name="judul" placeholder="Judul tiket" required><select name="kategori"><option>Order Belum Masuk</option><option>Followers Drop</option><option>Deposit Belum Masuk</option><option>Refill</option><option>Lainnya</option></select><textarea name="deskripsi" rows="3" placeholder="Jelasin masalahnya..." required></textarea><button class="btn btn-green" name="tiket">Kirim Tiket</button></form><?php while($t=$tickets->fetch_assoc()): ?><div class="card" style="margin-top:10px"><b><?=e($t['judul'])?></b> - <span class="tag tag-yellow"><?=e($t['status'])?></span><p><?=e($t['deskripsi'])?></p><?php if($t['balasan']): ?><div style="background:#f0fdf4;padding:10px;border-radius:10px;font-size:13px">💬 <b>Admin:</b> <?=e($t['balasan'])?></div><?php endif; ?></div><?php endwhile; ?>
<?php endif; ?></div></div></div>
<div class="toast" id="toast"></div><script src="assets/js/main.js"></script></body></html>