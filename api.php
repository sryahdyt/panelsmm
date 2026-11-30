<?php require "config.php"; header("Content-Type: application/json");
$api_key=$_GET['api_key']??''; $action=$_GET['action']??'';
$user=$conn->query("SELECT * FROM users WHERE api_key='$api_key'")->fetch_assoc();
if(!$user){ echo json_encode(["status"=>false,"msg"=>"API Key salah!"]); exit; }
if($action=="balance") echo json_encode(["status"=>true,"saldo"=>$user['saldo'],"username"=>$user['username']]);
elseif($action=="services"){ $q=$conn->query("SELECT id,nama as name,harga_per_1000 as rate,min_order,max_order FROM services"); $l=[]; while($r=$q->fetch_assoc()) $l[]=$r; echo json_encode(["status"=>true,"services"=>$l]); }
elseif($action=="order"){
  $sid=(int)$_GET['service_id']; $link=$conn->real_escape_string($_GET['link']); $qty=(int)$_GET['quantity'];
  $s=$conn->query("SELECT * FROM services WHERE id='$sid'")->fetch_assoc();
  if(!$s){ echo json_encode(["status"=>false,"msg"=>"Service tidak ditemukan"]); exit; }
  $total=ceil($s['harga_per_1000']*$qty/1000);
  if($user['saldo']<$total){ echo json_encode(["status"=>false,"msg"=>"Saldo kurang"]); exit; }
  $conn->query("UPDATE users SET saldo=saldo-$total WHERE id='{$user['id']}'");
  $conn->query("INSERT INTO orders (user_id,service_id,layanan,link,jumlah,harga_total) VALUES ('{$user['id']}','$sid','{$s['nama']}','$link','$qty','$total')");
  echo json_encode(["status"=>true,"order_id"=>$conn->insert_id,"harga"=>$total]);
}
elseif($action=="status"){ $id=(int)$_GET['order_id']; $o=$conn->query("SELECT * FROM orders WHERE id='$id' AND user_id='{$user['id']}'")->fetch_assoc(); echo json_encode($o?:["status"=>false]); }
else echo json_encode(["status"=>true,"msg"=>"SURYA PANEL API v1"]);
?>