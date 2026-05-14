<?php
  declare(strict_types = 1);

  class Session {
    public function __construct() {
      session_start();
    }

    public function isLoggedIn() : bool {
      return isset($_SESSION['user_id']);
    }

    public function getUserId() : int {
      return (int)($_SESSION['user_id'] ?? 0);
    }

    public function getName() : string {
      return $_SESSION['name'] ?? '';
    }

    public function getCsrf() : string {
      if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
      }
      return $_SESSION['csrf'];
    }

    public function getMessages() : array {
      $messages = $_SESSION['messages'] ?? array();
      unset($_SESSION['messages']);
      return $messages;
    }
  }
?>
