<?php
$csrf = generateCSRF();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$isLoggedIn = !empty($_SESSION['student_logged_in']);
$studentName = $_SESSION['student_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="University Online Voting System - Secure Digital Elections">
<title><?= e($pageTitle ?? 'UniVote') ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= isset($basePath) ? $basePath : '' ?>css/style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<meta name="csrf-token" content="<?= e($csrf) ?>">
</head>
<body>
<nav class="navbar" role="navigation" aria-label="Main navigation">
  <a class="nav-brand" href="<?= isset($basePath) ? $basePath : '' ?>index.php" aria-label="UniVote Home">
    <div class="nav-logo" aria-hidden="true">UV</div>
    <span class="nav-title">Uni<span>Vote</span></span>
  </a>
  <ul class="nav-links" id="navLinks" role="list">
    <li><a href="<?= isset($basePath) ? $basePath : '' ?>index.php" class="<?= $currentPage==='index'?'active':'' ?>">Home</a></li>
    <li><a href="<?= isset($basePath) ? $basePath : '' ?>announcements.php" class="<?= $currentPage==='announcements'?'active':'' ?>">Announcements</a></li>
    <li><a href="<?= isset($basePath) ? $basePath : '' ?>results.php" class="<?= $currentPage==='results'?'active':'' ?>">Results</a></li>
    <?php if($isLoggedIn): ?>
    <li><a href="<?= isset($basePath) ? $basePath : '' ?>dashboard.php" class="<?= $currentPage==='dashboard'?'active':'' ?>">Dashboard</a></li>
    <li><a href="<?= isset($basePath) ? $basePath : '' ?>logout.php" class="btn-nav">Logout</a></li>
    <?php else: ?>
    <li><a href="<?= isset($basePath) ? $basePath : '' ?>login.php" class="<?= $currentPage==='login'?'active':'' ?>">Login</a></li>
    <li><a href="<?= isset($basePath) ? $basePath : '' ?>register.php" class="btn-nav">Register</a></li>
    <?php endif; ?>
  </ul>
  <button class="hamburger" id="hamburger" aria-label="Toggle navigation" aria-expanded="false">
    <span></span><span></span><span></span>
  </button>
</nav>
<div class="page-content">
