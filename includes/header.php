<?php
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> · QuickCommerce</title>
    <link rel="stylesheet" href="<?= h(BASE) ?>/css/style.css">
    <script src="<?= h(BASE) ?>/js/script.js" defer></script>
</head>
<body>
<div class="app-shell">
<?php require ROOT . '/includes/sidebar.php'; ?>
<main class="main-content">
    <div class="topbar"><span>QUICKCOMMERCE / ADMIN</span><span class="top-badge"><i></i> Management console</span></div>
    <div class="content">
    <div class="page-heading"><div><p class="eyebrow">ADMIN WORKSPACE</p><h1><?= h($title) ?></h1></div></div>
    <?php if ($notice): ?><div class="notice <?= h($notice[1]) ?>" role="status"><?= h($notice[0]) ?></div><?php endif; ?>
