<?php
require 'config.php';
$page = $_GET['page'] ?? 'home';

if ($page === 'logout') { unset($_SESSION['user']); flash('Kamu berhasil keluar.'); redirect('index.php'); }

if ($_SERVER['REQUEST_METHOD']==='POST') {
 $action=$_POST['action']??'';
 if ($action==='register') {
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $pw=$_POST['password']??'';
  if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pw)<6) { flash('Lengkapi data. Password minimal 6 karakter.','danger'); redirect('index.php?page=register'); }
  try{$s=$pdo->prepare("INSERT INTO users(name,email,password,phone) VALUES(?,?,?,?)");$s->execute([$name,$email,password_hash($pw,PASSWORD_DEFAULT),trim($_POST['phone']??'')]);flash('Pendaftaran berhasil. Silakan login.');redirect('index.php?page=login');}
  catch(PDOException $e){flash('Email sudah digunakan.','danger');redirect('index.php?page=register');}
 }
 if ($action==='login') {
  $s=$pdo->prepare("SELECT * FROM users WHERE email=?");$s->execute([trim($_POST['email']??'')]);$u=$s->fetch();
  if($u && password_verify($_POST['password']??'',$u['password'])){$_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email']];flash('Selamat datang, '.$u['name'].'!');redirect('index.php');}
  flash('Email atau password salah.','danger');redirect('index.php?page=login');
 }
 if ($action==='add_cart') {
  require_login();$pid=(int)$_POST['product_id'];$qty=max(1,(int)($_POST['quantity']??1));
  $s=$pdo->prepare("SELECT stock FROM products WHERE id=?");$s->execute([$pid]);$p=$s->fetch();
  if(!$p || $p['stock']<$qty){flash('Stok produk tidak mencukupi.','warning');redirect('index.php?page=product&id='.$pid);}
  $s=$pdo->prepare("INSERT INTO cart(user_id,product_id,quantity) VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity)");
  $s->execute([$_SESSION['user']['id'],$pid,$qty]);flash('Produk ditambahkan ke keranjang.');redirect('index.php?page=cart');
 }
 if ($action==='update_cart') {
  require_login();foreach(($_POST['qty']??[]) as $id=>$qty){$qty=max(1,(int)$qty);$s=$pdo->prepare("UPDATE cart SET quantity=? WHERE id=? AND user_id=?");$s->execute([$qty,(int)$id,$_SESSION['user']['id']]);}
  flash('Keranjang diperbarui.');redirect('index.php?page=cart');
 }
 if ($action==='remove_cart') {require_login();$s=$pdo->prepare("DELETE FROM cart WHERE id=? AND user_id=?");$s->execute([(int)$_POST['cart_id'],$_SESSION['user']['id']]);flash('Produk dihapus dari keranjang.');redirect('index.php?page=cart');}
 if ($action==='checkout') {
  require_login();$uid=$_SESSION['user']['id'];$s=$pdo->prepare("SELECT c.quantity,p.* FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=?");$s->execute([$uid]);$items=$s->fetchAll();
  if(!$items){flash('Keranjang masih kosong.','warning');redirect('index.php?page=cart');}
  $address=trim($_POST['address']??'');$method=$_POST['payment_method']??'Transfer Bank';
  if(!$address){flash('Alamat pengiriman wajib diisi.','danger');redirect('index.php?page=checkout');}
  foreach($items as $it){if($it['stock']<$it['quantity']){flash('Stok '.$it['name'].' tidak mencukupi.','danger');redirect('index.php?page=cart');}}
  $total=0;foreach($items as $it)$total+=$it['price']*$it['quantity'];
  $pdo->beginTransaction();
  try{
   $code='UMKM'.date('ymd').strtoupper(bin2hex(random_bytes(3)));
   $s=$pdo->prepare("INSERT INTO orders(user_id,order_code,total,shipping_address,payment_method) VALUES(?,?,?,?,?)");
   $s->execute([$uid,$code,$total,$address,$method]);$oid=(int)$pdo->lastInsertId();
   foreach($items as $it){
    $d=$pdo->prepare("INSERT INTO order_details(order_id,product_id,product_name,price,quantity) VALUES(?,?,?,?,?)");$d->execute([$oid,$it['id'],$it['name'],$it['price'],$it['quantity']]);
    $up=$pdo->prepare("UPDATE products SET stock=stock-? WHERE id=?");$up->execute([$it['quantity'],$it['id']]);
   }
   $pdo->prepare("INSERT INTO payments(order_id,method,amount) VALUES(?,?,?)")->execute([$oid,$method,$total]);
   $pdo->prepare("INSERT INTO shipping(order_id) VALUES(?)")->execute([$oid]);
   $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$uid]);$pdo->commit();flash('Pesanan berhasil dibuat. Kode pesanan: '.$code);redirect('index.php?page=orders');
  }catch(Throwable $e){$pdo->rollBack();flash('Checkout gagal: '.$e->getMessage(),'danger');redirect('index.php?page=checkout');}
 }
 if ($action==='review') {
  require_login();$rating=max(1,min(5,(int)$_POST['rating']));$oid=(int)$_POST['order_id'];$pid=(int)$_POST['product_id'];
  $check=$pdo->prepare("SELECT id FROM orders WHERE id=? AND user_id=? AND order_status='Selesai'");$check->execute([$oid,$_SESSION['user']['id']]);
  if($check->fetch()){$s=$pdo->prepare("INSERT INTO reviews(user_id,product_id,order_id,rating,comment) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),comment=VALUES(comment)");$s->execute([$_SESSION['user']['id'],$pid,$oid,$rating,trim($_POST['comment']??'')]);flash('Ulasan berhasil disimpan.');}
  else flash('Ulasan hanya dapat diberikan untuk pesanan selesai.','warning');
  redirect('index.php?page=orders');
 }
}

$pageTitle=ucfirst($page);
require 'includes/header.php';

if($page==='home'){
 $products=$pdo->query("SELECT p.*,c.name category FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC LIMIT 8")->fetchAll();
 $cats=$pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
 ?>
 <section class="hero mb-5"><div><span class="badge text-bg-warning mb-3">Bangga Produk Lokal</span><h1>Temukan Produk Lokal, Dukung UMKM Indonesia.</h1><p>Belanja produk pilihan dari pelaku usaha lokal. Setiap pembelian ikut mendukung karya dan ekonomi masyarakat.</p><a href="index.php?page=products" class="btn btn-light btn-lg fw-bold">Jelajahi Produk</a></div></section>
 <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="section-title">Jelajahi Kategori</h2><a href="index.php?page=products" class="text-success">Lihat semua</a></div>
 <div class="d-flex flex-wrap gap-2 mb-5"><?php foreach($cats as $c):?><a class="category-pill text-decoration-none" href="index.php?page=products&category=<?=$c['id']?>"><?=e($c['name'])?></a><?php endforeach;?></div>
 <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="section-title">Produk Pilihan</h2><a href="index.php?page=products" class="text-success">Lihat semua produk</a></div>
 <div class="row g-4"><?php foreach($products as $p):?><div class="col-6 col-md-3"><?php include 'includes/product_card.php';?></div><?php endforeach;?></div>
 <?php
}elseif($page==='products'){
 $q=trim($_GET['q']??'');$cat=(int)($_GET['category']??0);$sql="SELECT p.*,c.name category FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE 1=1";$args=[];
 if($q!==''){$sql.=" AND (p.name LIKE ? OR p.description LIKE ? OR p.seller LIKE ?)";$args=["%$q%","%$q%","%$q%"];}
 if($cat){$sql.=" AND p.category_id=?";$args[]=$cat;}$sql.=" ORDER BY p.created_at DESC";$s=$pdo->prepare($sql);$s->execute($args);$products=$s->fetchAll();$cats=$pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();?>
 <h1 class="section-title mb-3">Katalog Produk</h1><form class="row g-2 mb-4"><input type="hidden" name="page" value="products"><div class="col-md-6"><input class="form-control" name="q" value="<?=e($q)?>" placeholder="Cari produk atau nama UMKM..."></div><div class="col-md-4"><select class="form-select" name="category"><option value="0">Semua kategori</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=$cat==$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select></div><div class="col-md-2 d-grid"><button class="btn btn-green">Cari Produk</button></div></form>
 <div class="row g-4"><?php if(!$products):?><div class="col-12"><div class="empty-state">Produk tidak ditemukan.</div></div><?php endif;?><?php foreach($products as $p):?><div class="col-6 col-md-3"><?php include 'includes/product_card.php';?></div><?php endforeach;?></div>
 <?php
}elseif($page==='product'){
 $s=$pdo->prepare("SELECT p.*,c.name category FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?");$s->execute([(int)($_GET['id']??0)]);$p=$s->fetch();
 if(!$p){echo '<div class="alert alert-warning">Produk tidak ditemukan.</div>';}else{$rs=$pdo->prepare("SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC");$rs->execute([$p['id']]);$reviews=$rs->fetchAll();?>
 <div class="row g-5"><div class="col-md-6"><img class="w-100 rounded-4" style="max-height:470px;object-fit:cover" src="<?=e($p['image']?:'https://placehold.co/700x500?text=Produk+UMKM')?>" onerror="this.src='https://placehold.co/700x500?text=Produk+UMKM'"></div><div class="col-md-6"><span class="category-pill"><?=e($p['category']??'Produk UMKM')?></span><h1 class="section-title mt-3"><?=e($p['name'])?></h1><p class="text-secondary">Dijual oleh <?=e($p['seller'])?></p><h3 class="price"><?=rupiah($p['price'])?></h3><p><?=nl2br(e($p['description']))?></p><p>Stok tersedia: <strong><?=$p['stock']?></strong></p>
 <?php if($p['stock']>0):?><form method="post" class="d-flex gap-2 align-items-center"><input type="hidden" name="action" value="add_cart"><input type="hidden" name="product_id" value="<?=$p['id']?>"><input class="form-control" style="max-width:90px" type="number" name="quantity" min="1" max="<?=$p['stock']?>" value="1"><button class="btn btn-green">Tambah ke Keranjang</button></form><?php else:?><button class="btn btn-secondary" disabled>Stok Habis</button><?php endif;?></div></div>
 <hr class="my-5"><h3 class="section-title">Ulasan Pembeli</h3><?php if(!$reviews):?><p class="text-secondary">Belum ada ulasan.</p><?php endif;?><?php foreach($reviews as $r):?><div class="soft-box mb-2"><strong><?=e($r['name'])?></strong> <span class="text-warning"><?=str_repeat('★',(int)$r['rating'])?></span><p class="mb-0"><?=e($r['comment'])?></p></div><?php endforeach;?>
 <?php }?>
 <?php
}elseif(in_array($page,['register','login'])){
 $isReg=$page==='register';?><div class="row justify-content-center"><div class="col-md-6 col-lg-5"><div class="soft-box"><h2 class="section-title mb-4"><?=$isReg?'Buat Akun Customer':'Masuk ke Akun'?></h2><form method="post"><input type="hidden" name="action" value="<?=$isReg?'register':'login'?>"><?php if($isReg):?><label class="form-label">Nama Lengkap</label><input class="form-control mb-3" name="name" required><label class="form-label">Nomor Telepon</label><input class="form-control mb-3" name="phone"><?php endif;?><label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required><label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required minlength="6"><button class="btn btn-green w-100"><?=$isReg?'Daftar Sekarang':'Login'?></button></form><p class="mt-3 mb-0 small"><?php if($isReg):?>Sudah punya akun? <a href="index.php?page=login">Login</a><?php else:?>Belum punya akun? <a href="index.php?page=register">Daftar</a><?php endif;?></p></div></div></div>
 <?php
}elseif($page==='cart'){
 require_login();$s=$pdo->prepare("SELECT c.id cart_id,c.quantity,p.* FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=?");$s->execute([$_SESSION['user']['id']]);$items=$s->fetchAll();$total=0;?>
 <h1 class="section-title mb-4">Keranjang Belanja</h1><?php if(!$items):?><div class="empty-state"><h4>Keranjang masih kosong</h4><a class="btn btn-green mt-2" href="index.php?page=products">Mulai Belanja</a></div><?php else:?><form method="post"><input type="hidden" name="action" value="update_cart"><div class="soft-box"><div class="table-responsive"><table class="table"><thead><tr><th>Produk</th><th>Harga</th><th width="120">Jumlah</th><th>Subtotal</th></tr></thead><tbody><?php foreach($items as $it):$sub=$it['price']*$it['quantity'];$total+=$sub;?><tr><td><?=e($it['name'])?></td><td><?=rupiah($it['price'])?></td><td><input class="form-control" type="number" min="1" max="<?=$it['stock']?>" name="qty[<?=$it['cart_id']?>]" value="<?=$it['quantity']?>"></td><td><?=rupiah($sub)?><button form="remove<?=$it['cart_id']?>" class="btn btn-sm btn-link text-danger">Hapus</button></td></tr><?php endforeach;?></tbody></table></div><button class="btn btn-outline-success">Perbarui Keranjang</button><div class="text-end mt-3"><h4>Total: <span class="price"><?=rupiah($total)?></span></h4><a class="btn btn-green btn-lg" href="index.php?page=checkout">Lanjut Checkout</a></div></div></form><?php foreach($items as $it):?><form id="remove<?=$it['cart_id']?>" method="post" class="d-none"><input name="action" value="remove_cart"><input name="cart_id" value="<?=$it['cart_id']?>"></form><?php endforeach;?><?php endif;?>
 <?php
}elseif($page==='checkout'){
 require_login();$s=$pdo->prepare("SELECT c.quantity,p.* FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=?");$s->execute([$_SESSION['user']['id']]);$items=$s->fetchAll();$total=0;foreach($items as $it)$total+=$it['price']*$it['quantity'];?>
 <div class="row justify-content-center"><div class="col-lg-8"><div class="soft-box"><h2 class="section-title">Checkout</h2><?php if(!$items):?><p>Keranjang kosong.</p><a href="index.php?page=products">Pilih produk</a><?php else:?><form method="post"><input type="hidden" name="action" value="checkout"><label class="form-label mt-3">Alamat Pengiriman Lengkap</label><textarea class="form-control mb-3" rows="3" name="address" required placeholder="Nama jalan, nomor rumah, kelurahan, kota, kode pos"></textarea><label class="form-label">Metode Pembayaran</label><select class="form-select mb-3" name="payment_method"><option>Transfer Bank</option><option>COD (Bayar di Tempat)</option><option>E-Wallet</option></select><h5>Ringkasan Pesanan</h5><?php foreach($items as $it):?><div class="d-flex justify-content-between py-1"><span><?=e($it['name'])?> × <?=$it['quantity']?></span><span><?=rupiah($it['price']*$it['quantity'])?></span></div><?php endforeach;?><hr><div class="d-flex justify-content-between"><strong>Total</strong><strong class="price"><?=rupiah($total)?></strong></div><button class="btn btn-green w-100 mt-3">Buat Pesanan</button></form><?php endif;?></div></div></div>
 <?php
}elseif($page==='orders'){
 require_login();$s=$pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");$s->execute([$_SESSION['user']['id']]);$orders=$s->fetchAll();?>
 <h1 class="section-title mb-4">Riwayat Pesanan</h1><?php if(!$orders):?><div class="empty-state">Kamu belum memiliki pesanan.</div><?php endif;?><?php foreach($orders as $o):$d=$pdo->prepare("SELECT * FROM order_details WHERE order_id=?");$d->execute([$o['id']]);$details=$d->fetchAll();?><div class="soft-box mb-3"><div class="d-flex flex-wrap justify-content-between"><div><strong><?=e($o['order_code'])?></strong><div class="small text-secondary"><?=date('d M Y H:i',strtotime($o['created_at']))?></div></div><span class="badge badge-status align-self-start"><?=e($o['order_status'])?></span></div><hr><?php foreach($details as $d):?><div class="d-flex justify-content-between"><span><?=e($d['product_name'])?> × <?=$d['quantity']?></span><span><?=rupiah($d['price']*$d['quantity'])?></span></div><?php if($o['order_status']==='Selesai'):?><form method="post" class="row g-2 mt-2"><input type="hidden" name="action" value="review"><input type="hidden" name="order_id" value="<?=$o['id']?>"><input type="hidden" name="product_id" value="<?=$d['product_id']?>"><div class="col-3"><select class="form-select form-select-sm" name="rating"><?php for($i=5;$i>=1;$i--):?><option value="<?=$i?>"><?=$i?> bintang</option><?php endfor;?></select></div><div class="col-7"><input class="form-control form-control-sm" name="comment" placeholder="Tulis ulasan produk"></div><div class="col-2"><button class="btn btn-sm btn-outline-success">Kirim</button></div></form><?php endif;?><?php endforeach;?><hr><div class="d-flex justify-content-between"><span>Metode: <?=e($o['payment_method'])?> · <?=e($o['payment_status'])?></span><strong class="price"><?=rupiah($o['total'])?></strong></div><div class="small text-secondary mt-2">Alamat: <?=e($o['shipping_address'])?></div></div><?php endforeach;?>
 <?php
}else{echo '<div class="alert alert-warning">Halaman tidak ditemukan.</div>';}
require 'includes/footer.php';
