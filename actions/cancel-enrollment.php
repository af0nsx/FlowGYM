<?php
  declare(strict_types = 1);
  require_once __DIR__ . '/../database/connection.db.php';
  require_once __DIR__ . '/../database/Enrollment.class.php';
  require_once __DIR__ . '/../utils/session.php';

  $session = new Session();

  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/booking.php');
    exit;
  }

  if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf'] ?? '')) {
    die('CSRF check failed');
  }

  if (!$session->isLoggedIn()) {
    header('Location: ../pages/booking.php');
    exit;
  }

  $sessionId = (isset($_POST['session_id']) && ctype_digit((string)$_POST['session_id']))
    ? (int)$_POST['session_id']
    : 0;

  if ($sessionId === 0) {
    header('Location: ../pages/booking.php');
    exit;
  }

  $db = getDatabaseConnection();
  Enrollment::cancel($db, $session->getUserId(), $sessionId);
  $_SESSION['messages'][] = array('type' => 'success', 'text' => 'Inscrição cancelada.');
  header('Location: ../pages/booking.php?session_id=' . $sessionId);
  exit;
?>
