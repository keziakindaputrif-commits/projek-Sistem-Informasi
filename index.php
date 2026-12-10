<?php
require __DIR__.'/../app.php';
$p=$_GET['p']??''; $u=$_SESSION['u']??null; $post=$_SERVER['REQUEST_METHOD']==='POST';
if($post && !hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))){http_response_code(419);exit('Sesi kedaluwarsa, muat ulang halaman.');}
$flow=['Menunggu'=>'Diproses','Diproses'=>'Siap Disajikan','Siap Disajikan'=>'Selesai'];

if($post) try{
  if($p==='login'){
    $r=q('SELECT * FROM users WHERE username=?',[$_POST['username']??''])->fetch();
    if(!$r||!password_verify($_POST['password']??'',$r['password']))throw new Exception('Username atau password salah');
    session_regenerate_id(true); $_SESSION['u']=$r; go('?');
  }
  if($p==='logout'){session_destroy();go('?p=login');}
  if($p==='pos'){
    need('kasir');
    $type=$_POST['type']??''; $method=$_POST['method']??'';
    if(!in_array($type,['Dine-in','Take Away','Delivery/GoFood'],true)||!in_array($method,['Tunai','QRIS'],true))throw new Exception('Pilihan tidak valid');
    $db->beginTransaction();
    $items=[];$total=0;
    foreach((array)($_POST['qty']??[]) as $id=>$n){
      $n=(int)$n; if($n<1)continue;
      $m=q('SELECT * FROM menus WHERE id=?',[(int)$id])->fetch();
      if(!$m||$n>100)throw new Exception('Menu atau jumlah tidak valid');
      $items[]=[$m,$n]; $total+=$m['price']*$n;
    }
    if(!$items)throw new Exception('Pilih minimal satu menu');
    $paid=$method==='QRIS'?$total:(int)($_POST['paid']??0);
    if($paid<$total)throw new Exception('Uang bayar kurang');
    q('INSERT INTO orders(user_id,service_type,total) VALUES(?,?,?)',[$u['id'],$type,$total]);
    $oid=$db->lastInsertId();
    foreach($items as [$m,$n]){
      q('INSERT INTO order_details(order_id,menu_id,qty,price) VALUES(?,?,?,?)',[$oid,$m['id'],$n,$m['price']]);
      foreach(q('SELECT r.*,i.name FROM recipes r JOIN ingredients i ON i.id=r.ingredient_id WHERE menu_id=? ORDER BY ingredient_id',[$m['id']])->fetchAll() as $r){
        $need=$r['qty']*$n;
        if(!q('UPDATE ingredients SET stock=stock-? WHERE id=? AND stock>=?',[$need,$r['ingredient_id'],$need])->rowCount())throw new Exception('Stok '.$r['name'].' tidak cukup');
        q("INSERT INTO stock_movements(ingredient_id,order_id,type,qty,note) VALUES(?,?,'keluar',?,'Penjualan')",[$r['ingredient_id'],$oid,$need]);
      }
    }
    q("INSERT INTO payments(order_id,method,paid,change_amount,status) VALUES(?,?,?,?,'Lunas')",[$oid,$method,$paid,$paid-$total]);
    $db->commit(); go("?p=struk&id=$oid");
  }
  if($p==='status'){
    need('kasir','pemilik');
    $s=$_POST['status']??'';
    if(isset($flow[$s]))q('UPDATE orders SET status=? WHERE id=? AND status=?',[$flow[$s],(int)$_POST['id'],$s]);
    exit;
  }
  if($p==='stok'){
    need('pemilik');
    $n=(float)($_POST['qty']??0); $id=(int)$_POST['id']; $t=$_POST['type']==='masuk'?'masuk':'keluar';
    if($n<=0)throw new Exception('Jumlah harus lebih dari 0');
    $d=$t==='masuk'?$n:-$n;
    $db->beginTransaction();
    if(!q('UPDATE ingredients SET stock=stock+? WHERE id=? AND stock+?>=0',[$d,$id,$d])->rowCount())throw new Exception('Stok tidak cukup');
    q('INSERT INTO stock_movements(ingredient_id,type,qty,note) VALUES(?,?,?,?)',[$id,$t,$n,substr($_POST['note']??'',0,100)]);
    $db->commit(); $_SESSION['msg']='Stok tersimpan'; go('?p=stok');
  }
  if($p==='batal'){
    need('pemilik');
    $id=(int)$_POST['id']; $db->beginTransaction();
    $s=q('SELECT status FROM orders WHERE id=? FOR UPDATE',[$id])->fetchColumn();
    if($s&&$s!=='Batal'){
      if($s==='Menunggu') foreach(q("SELECT * FROM stock_movements WHERE order_id=? AND type='keluar'",[$id])->fetchAll() as $m){
        q('UPDATE ingredients SET stock=stock+? WHERE id=?',[$m['qty'],$m['ingredient_id']]);
        q("INSERT INTO stock_movements(ingredient_id,order_id,type,qty,note) VALUES(?,?,'masuk',?,'Pembatalan')",[$m['ingredient_id'],$id,$m['qty']]);
      }
      q("UPDATE orders SET status='Batal' WHERE id=?",[$id]);
      q("UPDATE payments SET status='Dibatalkan' WHERE order_id=?",[$id]);
    }
    $db->commit(); $_SESSION['msg']='Transaksi dibatalkan'; go('?p=laporan');
  }
}catch(Exception $x){
  if($db->inTransaction())$db->rollBack();
  if($p==='status'){http_response_code(500);exit;}
  $_SESSION['err']=$x instanceof PDOException?'Gagal menyimpan data':$x->getMessage();
  go('?p='.urlencode($p==='batal'?'laporan':$p));
}

if($p==='queue'){
  need('kasir','pemilik'); header('Content-Type: application/json');
  echo json_encode(q("SELECT o.id,o.status,o.service_type,DATE_FORMAT(o.created_at,'%d/%m %H:%i') t,GROUP_CONCAT(CONCAT(d.qty,'x ',m.name) SEPARATOR ', ') items FROM orders o JOIN order_details d ON d.order_id=o.id JOIN menus m ON m.id=d.menu_id WHERE o.status NOT IN('Selesai','Batal') GROUP BY o.id ORDER BY o.id")->fetchAll()); exit;
}
if(!$u)$p='login'; elseif(!$p||$p==='login')$p=$u['role']==='kasir'?'pos':'laporan';
?><!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kedai Sentosa</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:#fbf5ea;color:#3b2416}aside{background:#4a2c1a;min-width:200px}aside a,aside b{color:#fbf5ea}.btn-primary{background:#d9660f;border-color:#d9660f}@media(max-width:767px){.wrap{display:block!important}}@media print{aside,form,button{display:none!important}}</style>
<div class="wrap d-flex min-vh-100">
<?php if($u):?><aside class="p-3"><b class="fs-5">Kedai Sentosa</b><nav class="nav flex-md-column">
<?php foreach($u['role']==='kasir'?['pos'=>'Pesanan baru','dapur'=>'Dapur & status']:['laporan'=>'Dashboard & laporan','stok'=>'Stok bahan','dapur'=>'Dapur & status'] as $k=>$v)echo "<a class='nav-link' href='?p=$k'>$v</a>";?>
</nav><form method="post" action="?p=logout"><?=csrf()?><button class="btn btn-sm btn-outline-light">Keluar</button></form></aside><?php endif;?>
<main class="flex-grow-1 p-3">
<?php foreach(['msg'=>'success','err'=>'danger'] as $k=>$c)if(!empty($_SESSION[$k])){echo "<div class='alert alert-$c'>".e($_SESSION[$k])."</div>";unset($_SESSION[$k]);}

if($p==='login'):?>
<form method="post" action="?p=login" class="card p-4 mx-auto mt-5" style="max-width:360px"><h1 class="h4">Masuk Kedai Sentosa</h1><?=csrf()?><input class="form-control my-2" name="username" placeholder="Username" required><input class="form-control mb-2" type="password" name="password" placeholder="Password" required><button class="btn btn-primary">Masuk</button></form>

<?php elseif($p==='pos'):need('kasir');?>
<h1 class="h4">Pesanan baru</h1><form method="post" action="?p=pos" onsubmit="return confirm('Proses pembayaran? Untuk QRIS, pastikan dana sudah masuk.')"><?=csrf()?>
<?php foreach(q('SELECT m.*,c.name cat FROM menus m JOIN categories c ON c.id=m.category_id ORDER BY c.id,m.name') as $m):?>
<label class="d-flex gap-2 align-items-center border-bottom py-2"><span class="flex-grow-1"><?=e($m['name'])?> <small class="text-muted"><?=e($m['cat'])?>, <?=rp($m['price'])?></small></span><input class="form-control qty" style="width:80px" type="number" min="0" max="100" name="qty[<?=$m['id']?>]" data-price="<?=$m['price']?>" value="0"></label>
<?php endforeach;?>
<div class="row g-2 mt-2"><div class="col-md"><select class="form-select" name="type"><option>Dine-in<option>Take Away<option>Delivery/GoFood</select></div><div class="col-md"><select class="form-select" name="method"><option>Tunai<option>QRIS</select></div><div class="col-md"><input class="form-control" type="number" min="0" name="paid" placeholder="Uang diterima"></div></div>
<p class="fs-4 mt-3">Total <b id="total">Rp0</b>, kembalian <b id="change">Rp0</b></p><button class="btn btn-primary btn-lg">Bayar & kirim ke dapur</button></form>
<script>const f=document.querySelector('main form');f.oninput=()=>{let t=0;f.querySelectorAll('.qty').forEach(i=>t+=i.value*i.dataset.price);const r=n=>'Rp'+n.toLocaleString('id-ID');total.textContent=r(t);change.textContent=r(f.method_.value==='QRIS'?0:Math.max(0,f.paid.value-t))};f.method_=f.querySelector('[name=method]')</script>

<?php elseif($p==='struk'):need('kasir','pemilik');
$o=q('SELECT o.*,p.method,p.paid,p.change_amount,p.status pay FROM orders o JOIN payments p ON p.order_id=o.id WHERE o.id=?',[(int)($_GET['id']??0)])->fetch(); if(!$o)exit('Tidak ditemukan');?>
<div class="card p-3" style="max-width:340px"><h1 class="h5">Kedai Sentosa</h1><div>No. <?=$o['id']?>, <?=e($o['created_at'])?><br><?=e($o['service_type'])?></div><hr>
<?php foreach(q('SELECT d.*,m.name FROM order_details d JOIN menus m ON m.id=d.menu_id WHERE order_id=?',[$o['id']]) as $d)echo '<div>'.$d['qty'].'x '.e($d['name']).' '.rp($d['qty']*$d['price']).'</div>';?>
<hr><b>Total <?=rp($o['total'])?></b><div><?=e($o['method'])?> <?=rp($o['paid'])?><br>Kembali <?=rp($o['change_amount'])?><br><?=e($o['pay'])?></div><button class="btn btn-primary mt-2" onclick="print()">Cetak struk</button></div>

<?php elseif($p==='dapur'):?>
<h1 class="h4">Antrean dapur</h1><p id="info"></p><div id="list" class="row g-3"></div>
<script>const csrf='<?=$_SESSION['csrf']?>',next=<?=json_encode($flow)?>,esc=s=>{const d=document.createElement('div');d.textContent=s;return d.innerHTML};
async function load(){try{const a=await(await fetch('?p=queue')).json();info.textContent=a.length?'':'Belum ada pesanan.';list.innerHTML=a.map(o=>`<div class="col-md-4"><div class="card p-3"><b>#${o.id} ${esc(o.service_type)}</b><small>${o.t}</small><p>${esc(o.items)}</p><span class="badge text-bg-warning mb-2">${o.status}</span><button class="btn btn-primary" onclick="move(${o.id},'${o.status}')">Ubah ke ${next[o.status]}</button></div></div>`).join('')}catch(e){info.textContent='Koneksi terputus, mencoba lagi.'}}
async function move(id,status){await fetch('?p=status',{method:'POST',body:new URLSearchParams({csrf,id,status})});load()}
async function poll(){await load();setTimeout(poll,1000)}poll()</script>

<?php elseif($p==='stok'):need('pemilik'); $ing=q('SELECT * FROM ingredients ORDER BY name')->fetchAll();?>
<h1 class="h4">Stok bahan baku</h1>
<?php foreach($ing as $i)if($i['stock']<=$i['min_stock'])echo "<div class='alert alert-warning py-1'>Stok ".e($i['name'])." menipis</div>";?>
<table class="table"><tr><th>Bahan<th>Stok<th>Minimum<?php foreach($ing as $i)echo '<tr><td>'.e($i['name']).'<td>'.(float)$i['stock'].' '.e($i['unit']).'<td>'.(float)$i['min_stock'];?></table>
<form method="post" action="?p=stok" class="row g-2"><?=csrf()?><div class="col-md"><select class="form-select" name="id"><?php foreach($ing as $i)echo "<option value='{$i['id']}'>".e($i['name']);?></select></div><div class="col-md"><select class="form-select" name="type"><option value="masuk">Stok masuk<option value="keluar">Stok keluar</select></div><div class="col-md"><input class="form-control" name="qty" type="number" step="0.01" min="0.01" placeholder="Jumlah" required></div><div class="col-md"><input class="form-control" name="note" placeholder="Catatan"></div><div class="col-md-auto"><button class="btn btn-primary">Simpan stok</button></div></form>
<h2 class="h5 mt-3">Riwayat stok</h2><table class="table table-sm"><?php foreach(q('SELECT s.*,i.name FROM stock_movements s JOIN ingredients i ON i.id=ingredient_id ORDER BY s.id DESC LIMIT 50') as $s)echo '<tr><td>'.$s['created_at'].'<td>'.e($s['name']).'<td>'.$s['type'].'<td>'.(float)$s['qty'].'<td>'.e($s['note']);?></table>

<?php elseif($p==='laporan'):need('pemilik');
$date=fn($k,$d)=>preg_match('/^\d{4}-\d\d-\d\d$/',$_GET[$k]??'')?$_GET[$k]:$d;
$a=$date('dari',date('Y-m-01'));$b=$date('sampai',date('Y-m-d'));$w=[$a.' 00:00:00',$b.' 23:59:59'];
$sum=fn($from)=>q("SELECT COALESCE(SUM(total),0) s,COUNT(*) n FROM orders WHERE status<>'Batal' AND created_at>=?",[$from])->fetch();
$day=$sum(date('Y-m-d'));$mon=$sum(date('Y-m-01'));
$wait=q("SELECT COUNT(*) FROM orders WHERE status NOT IN('Selesai','Batal')")->fetchColumn();
$g=q("SELECT DATE(created_at) d,SUM(total) s FROM orders WHERE status<>'Batal' AND created_at BETWEEN ? AND ? GROUP BY d ORDER BY d",$w)->fetchAll();?>
<h1 class="h4">Laporan penjualan <?=$a?> s.d. <?=$b?></h1>
<div class="row g-2"><?php foreach(['Omzet hari ini'=>rp($day['s']),'Transaksi hari ini'=>$day['n'],'Omzet bulan ini'=>rp($mon['s']),'Pesanan tertunda'=>$wait] as $k=>$v)echo "<div class='col-6 col-md-3'><div class='card p-3'>$k<b class='fs-4'>$v</b></div></div>";?></div>
<form class="d-flex flex-wrap gap-2 my-3"><input type="hidden" name="p" value="laporan"><input type="date" name="dari" value="<?=$a?>"><input type="date" name="sampai" value="<?=$b?>"><button class="btn btn-primary">Tampilkan</button><button type="button" class="btn btn-outline-dark" onclick="print()">Simpan PDF</button></form>
<canvas id="c" height="80"></canvas>
<h2 class="h5 mt-3">Menu terlaris</h2><ol><?php foreach(q("SELECT m.name,SUM(d.qty) n FROM order_details d JOIN orders o ON o.id=d.order_id JOIN menus m ON m.id=d.menu_id WHERE o.status<>'Batal' AND o.created_at BETWEEN ? AND ? GROUP BY m.id ORDER BY n DESC LIMIT 5",$w) as $m)echo '<li>'.e($m['name']).' ('.$m['n'].')';?></ol>
<input class="form-control mb-2" placeholder="Cari transaksi" oninput="document.querySelectorAll('#tx tr').forEach(r=>r.hidden=!r.textContent.toLowerCase().includes(this.value.toLowerCase()))">
<div class="table-responsive"><table class="table" id="tx"><?php foreach(q('SELECT * FROM orders WHERE created_at BETWEEN ? AND ? ORDER BY id DESC',$w) as $o):?><tr><td><a href="?p=struk&id=<?=$o['id']?>">#<?=$o['id']?></a><td><?=$o['created_at']?><td><?=e($o['service_type'])?><td><?=rp($o['total'])?><td><?=$o['status']?><td><?php if($o['status']!=='Batal'):?><form method="post" action="?p=batal" onsubmit="return confirm('Batalkan transaksi ini?')"><?=csrf()?><input type="hidden" name="id" value="<?=$o['id']?>"><button class="btn btn-sm btn-outline-danger">Batalkan</button></form><?php endif;endforeach;?></table></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script><script>new Chart(c,{type:'bar',data:{labels:<?=json_encode(array_column($g,'d'))?>,datasets:[{label:'Omzet',data:<?=json_encode(array_column($g,'s'))?>,backgroundColor:'#d9660f'}]}})</script>
<?php else: echo 'Halaman tidak ditemukan'; endif;?>
</main></div></html>
