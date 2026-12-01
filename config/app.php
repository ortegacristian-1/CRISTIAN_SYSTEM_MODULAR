<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Strict']);
    session_start();
}
require_once __DIR__ . '/database.php';
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($v): string { return 'Bs ' . number_format((float)$v, 2, ',', '.'); }
function require_login(): void { if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; } }
function require_role(array $roles): void { require_login(); if (!in_array($_SESSION['role'] ?? '', $roles, true)) { http_response_code(403); exit('403 - No tienes permisos para esta operación.'); } }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(): void { if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Token de seguridad inválido. Recarga la página.'); } }
function audit(PDO $pdo, string $action, string $entity='', ?int $id=null, string $details=''): void { $s=$pdo->prepare('INSERT INTO audit_logs(user_id,action,entity,entity_id,details,ip) VALUES(?,?,?,?,?,?)'); $s->execute([$_SESSION['user_id']??null,$action,$entity,$id,$details,$_SERVER['REMOTE_ADDR']??'']); }
function flash(string $msg, string $type='success'): void { $_SESSION['flash']=['msg'=>$msg,'type'=>$type]; }
function go(string $url='index.php'): never { header('Location: '.$url); exit; }
check_csrf();
