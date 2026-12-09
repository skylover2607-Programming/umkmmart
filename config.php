<?php
declare(strict_types=1);
session_start();

$host = 'localhost';
$db   = 'umkm_mart';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal. Pastikan MySQL aktif dan database umkm_mart sudah diimpor. Detail: " . htmlspecialchars($e->getMessage()));
}

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function rupiah($value): string { return 'Rp ' . number_format((float)$value, 0, ',', '.'); }
function redirect(string $url): never { header("Location: $url"); exit; }
function flash(string $message, string $type='success'): void { $_SESSION['flash'] = [$message, $type]; }
function require_login(): void {
    if (empty($_SESSION['user'])) { flash('Silakan login terlebih dahulu.', 'warning'); redirect('index.php?page=login'); }
}
function require_admin(): void {
    if (empty($_SESSION['admin'])) { redirect('admin.php'); }
}
function cart_count(PDO $pdo): int {
    if (empty($_SESSION['user'])) return 0;
    $s=$pdo->prepare("SELECT COALESCE(SUM(quantity),0) n FROM cart WHERE user_id=?");
    $s->execute([$_SESSION['user']['id']]); return (int)$s->fetch()['n'];
}
function setting(string $key, string $default=''): string { return $default; }
