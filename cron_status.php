<?php
require "config.php";
require "provider.php";
$provider=new SMMProvider();
$q=$conn->query("SELECT o.*, u.wa, u.nama FROM orders o JOIN users u ON o.user_id=u.id WHERE o.status='proses' AND o.provider_order_id IS NOT NULL LIMIT 20");
while($o=$q->fetch_assoc()){
  $cek=$provider->cekStatus($o['provider_order_id']);
  $st=strtolower($cek['status']??'');
  if(in_array($st,['completed','complete'])){
    $conn->query("UPDATE orders SET status='selesai', provider_status='completed' WHERE id='{$o['id']}'");
    kirimNotifWA($o['wa'],"✅ Order #{$o['id']} lu SELESAI! {$o['layanan']} x {$o['jumlah']} udah masuk.");
  } elseif(in_array($st,['canceled','cancelled'])){
    $conn->query("UPDATE orders SET status='batal', provider_status='canceled' WHERE id='{$o['id']}'");
    $conn->query("UPDATE users SET saldo=saldo+{$o['harga_total']} WHERE id='{$o['user_id']}'");
  } elseif($st=='partial'){
    $remains=$cek['remains']??0;
    $refund=ceil($o['harga_total']*$remains/$o['jumlah']);
    $conn->query("UPDATE orders SET status='selesai', provider_status='partial' WHERE id='{$o['id']}'");
    if($refund>0) $conn->query("UPDATE users SET saldo=saldo+$refund WHERE id='{$o['user_id']}'");
  }
  sleep(1);
}
echo "Cron selesai ".date("Y-m-d H:i:s");
?>