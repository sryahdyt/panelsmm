<?php
session_start();
// COPY FILE INI JADI config.php, TERUS ISI SESUAI HOSTING LU
$host = "localhost"; // Ganti: contoh sql123.epizy.com
$user = "root";      // Ganti: username MySQL hosting
$pass = "";          // Ganti: password MySQL hosting
$db   = "suryapanel"; // Ganti: nama database hosting
$conn = new mysqli($host, $user, $pass, $db);
if($conn->connect_error){ die("Koneksi gagal: ".$conn->connect_error); }

function e($s){ return htmlspecialchars($s); }
function rupiah($n){ return "Rp ".number_format($n,0,',','.'); }
function isLogin(){ return isset($_SESSION['user_id']); }
function getUser($conn){
  if(!isLogin()) return null;
  $id=$_SESSION['user_id'];
  $q=$conn->query("SELECT * FROM users WHERE id='$id'");
  return $q->fetch_assoc();
}
function generateApiKey(){ return "SURYA-".strtoupper(substr(md5(uniqid()),0,4))."-".strtoupper(substr(md5(rand()),0,4))."-".strtoupper(substr(md5(time()),0,4)); }
function kirimNotifWA($wa,$pesan){
  file_put_contents(__DIR__."/wa_log.txt", date("Y-m-d H:i:s")." | $wa | $pesan\n", FILE_APPEND);
  return true;
}
?>