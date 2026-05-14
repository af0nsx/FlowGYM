<?php
  declare(strict_types = 1);

  class Enrollment {
    public int $id;
    public int $memberId;
    public int $sessionId;
    public string $status;
    public ?int $waitlistPosition;
    public string $enrolledAt;

    public function __construct(
      int $id,
      int $memberId,
      int $sessionId,
      string $status,
      ?int $waitlistPosition,
      string $enrolledAt
    ) {
      $this->id               = $id;
      $this->memberId         = $memberId;
      $this->sessionId        = $sessionId;
      $this->status           = $status;
      $this->waitlistPosition = $waitlistPosition;
      $this->enrolledAt       = $enrolledAt;
    }

    // Inscreve o membro na sessão. Devolve 'enrolled', 'waitlist' ou o status existente.
    static function enroll(PDO $db, int $memberId, int $sessionId) : string {
      // Verifica se já existe inscrição activa
      $stmt = $db->prepare(
        'SELECT status FROM class_enrollments
         WHERE member_id = ? AND class_session_id = ? AND status != \'cancelled\''
      );
      $stmt->execute(array($memberId, $sessionId));
      $existing = $stmt->fetch();
      if ($existing) return $existing['status'];

      // Verifica lugares disponíveis
      $stmt = $db->prepare(
        'SELECT cs.capacity, COUNT(ce.id) AS enrolled
         FROM class_sessions cs
         LEFT JOIN class_enrollments ce
                ON ce.class_session_id = cs.id AND ce.status = \'enrolled\'
         WHERE cs.id = ?
         GROUP BY cs.id'
      );
      $stmt->execute(array($sessionId));
      $row = $stmt->fetch();
      if (!$row) throw new Exception('Sessão não encontrada.');

      if ((int)$row['enrolled'] < (int)$row['capacity']) {
        $stmt = $db->prepare(
          'INSERT INTO class_enrollments (member_id, class_session_id, status)
           VALUES (?, ?, \'enrolled\')'
        );
        $stmt->execute(array($memberId, $sessionId));
        return 'enrolled';
      }

      // Sem lugares — adiciona à lista de espera
      $stmt = $db->prepare(
        'SELECT COUNT(*) AS pos FROM class_enrollments
         WHERE class_session_id = ? AND status = \'waitlist\''
      );
      $stmt->execute(array($sessionId));
      $pos = (int)$stmt->fetch()['pos'] + 1;

      $stmt = $db->prepare(
        'INSERT INTO class_enrollments (member_id, class_session_id, status, waitlist_position)
         VALUES (?, ?, \'waitlist\', ?)'
      );
      $stmt->execute(array($memberId, $sessionId, $pos));
      return 'waitlist';
    }

    // Cancela a inscrição do membro na sessão
    static function cancel(PDO $db, int $memberId, int $sessionId) : void {
      $stmt = $db->prepare(
        'UPDATE class_enrollments SET status = \'cancelled\'
         WHERE member_id = ? AND class_session_id = ?'
      );
      $stmt->execute(array($memberId, $sessionId));
    }

    // Devolve [session_id => status] para as sessões da semana do utilizador
    static function getStatusForWeek(PDO $db, int $memberId, string $mondayDate) : array {
      $sundayDate = date('Y-m-d', strtotime($mondayDate . ' +6 days'));
      $stmt = $db->prepare(
        'SELECT ce.class_session_id, ce.status
         FROM class_enrollments ce
         JOIN class_sessions cs ON ce.class_session_id = cs.id
         WHERE ce.member_id = ?
           AND cs.start_time >= ? AND cs.start_time <= ?
           AND ce.status != \'cancelled\''
      );
      $stmt->execute(array($memberId, $mondayDate . ' 00:00:00', $sundayDate . ' 23:59:59'));
      $result = array();
      while ($row = $stmt->fetch()) {
        $result[(int)$row['class_session_id']] = $row['status'];
      }
      return $result;
    }

    // Devolve o status do membro para uma sessão específica, ou null se não inscrito
    static function getStatusForSession(PDO $db, int $memberId, int $sessionId) : ?string {
      $stmt = $db->prepare(
        'SELECT status FROM class_enrollments
         WHERE member_id = ? AND class_session_id = ? AND status != \'cancelled\''
      );
      $stmt->execute(array($memberId, $sessionId));
      $row = $stmt->fetch();
      return $row ? $row['status'] : null;
    }
  }
?>
