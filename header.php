<?php
$pageTitle = $pageTitle ?? 'UMKM Mart';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | UMKM Mart</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark nav-main">
 <div class="container">
  <a class="navbar-brand fw-bold" href="index.php">UMKM<span>Mart.</span></a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nav">
   <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
    <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
    <li class="nav-item"><a class="nav-link" href="index.php?page=products">Produk</a></li>
    <?php if (!empty($_SESSION['user'])): ?>
      <li class="nav-item"><a class="nav-link" href="index.php?page=orders">Pesanan Saya</a></li>
      <li class="nav-item"><a class="nav-link" href="index.php?page=cart">Keranjang (<?= cart_count($pdo) ?>)</a></li>
      <li class="nav-item"><span class="nav-link text-white-50">Hai, <?= e($_SESSION['user']['name']) ?></span></li>
      <li class="nav-item"><a class="btn btn-sm btn-light" href="index.php?page=logout">Keluar</a></li>
    <?php else: ?>
      <li class="nav-item"><a class="nav-link" href="index.php?page=login">Masuk</a></li>
      <li class="nav-item"><a class="btn btn-sm btn-light" href="index.php?page=register">Daftar</a></li>
    <?php endif; ?>
   </ul>
  </div>
 </div>
</nav>
<main class="container py-4">
<?php if (!empty($_SESSION['flash'])): [$msg,$type]=$_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="alert alert-<?= e($type) ?> alert-dismissible fade show"><?= e($msg) ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
