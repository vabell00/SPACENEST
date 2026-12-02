<!DOCTYPE html>

<html lang="id" data-page="<?= esc($page ?? '') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $this->include('partials/theme') ?>
    <title><?= esc($title ?? 'SPACENEST FTST') ?></title>
    <?= $this->renderSection('head') ?>
</head>
<body class="<?= esc($bodyClass ?? '') ?>">
<?php
$_snPage = (string) ($page ?? '');
$_snPublic = ['index.php', 'login.php', 'register.php', 'lupa_password.php', ''];
$_snShowNav = $showAppNav ?? (!empty(session()->get('user_id')) && !in_array($_snPage, $_snPublic, true));
if ($_snShowNav) {
    echo view('partials/navbar', get_defined_vars());
}
?>
    <?= $this->renderSection('content') ?>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
