<?php
  declare(strict_types = 1);

  class ClassSession {
    public int $id;
    public string $typeName;
    public string $category;
    public string $difficultyLevel;
    public int $durationMinutes;
    public int $trainerId;
    public string $trainerName;
    public string $roomName;
    public string $startTime;
    public string $endTime;
    public int $capacity;
    public string $status;
    public int $enrolledCount;

    // Populados apenas por getById()
    public ?string $typeDescription       = null;
    public ?string $trainerBio            = null;
    public ?string $trainerSpecializations = null;
    public ?int    $trainerYearsExp       = null;
    public ?string $trainerPhoto          = null;

    public function __construct(
      int $id,
      string $typeName,
      string $category,
      string $difficultyLevel,
      int $durationMinutes,
      int $trainerId,
      string $trainerName,
      string $roomName,
      string $startTime,
      string $endTime,
      int $capacity,
      string $status,
      int $enrolledCount
    ) {
      $this->id             = $id;
      $this->typeName       = $typeName;
      $this->category       = $category;
      $this->difficultyLevel = $difficultyLevel;
      $this->durationMinutes = $durationMinutes;
      $this->trainerId      = $trainerId;
      $this->trainerName    = $trainerName;
      $this->roomName       = $roomName;
      $this->startTime      = $startTime;
      $this->endTime        = $endTime;
      $this->capacity       = $capacity;
      $this->status         = $status;
      $this->enrolledCount  = $enrolledCount;
    }

    public function getSpotsLeft() : int {
      return $this->capacity - $this->enrolledCount;
    }

    // Devolve todas as sessões da semana dada (segunda a domingo)
    static function getWeekSessions(PDO $db, string $mondayDate) : array {
      $sundayDate = date('Y-m-d', strtotime($mondayDate . ' +6 days'));
      $stmt = $db->prepare(
        'SELECT cs.id, ct.name AS type_name, ct.category, ct.difficulty_level,
                ct.default_duration_minutes, u.id AS trainer_id, u.name AS trainer_name,
                r.name AS room_name, cs.start_time, cs.end_time, cs.capacity, cs.status,
                COUNT(ce.id) AS enrolled_count
         FROM class_sessions cs
         JOIN class_types ct ON cs.class_type_id = ct.id
         JOIN users u ON cs.trainer_id = u.id
         JOIN rooms r ON cs.room_id = r.id
         LEFT JOIN class_enrollments ce
                ON ce.class_session_id = cs.id AND ce.status = \'enrolled\'
         WHERE cs.start_time >= ? AND cs.start_time <= ?
           AND cs.status != \'cancelled\'
         GROUP BY cs.id
         ORDER BY cs.start_time'
      );
      $stmt->execute(array($mondayDate . ' 00:00:00', $sundayDate . ' 23:59:59'));

      $sessions = array();
      while ($row = $stmt->fetch()) {
        $sessions[] = new ClassSession(
          (int)$row['id'],
          $row['type_name'],
          $row['category'],
          $row['difficulty_level'],
          (int)$row['default_duration_minutes'],
          (int)$row['trainer_id'],
          $row['trainer_name'],
          $row['room_name'],
          $row['start_time'],
          $row['end_time'],
          (int)$row['capacity'],
          $row['status'],
          (int)$row['enrolled_count']
        );
      }
      return $sessions;
    }

    // Devolve uma sessão pelo id, com detalhes completos do trainer
    static function getById(PDO $db, int $id) : ?ClassSession {
      $stmt = $db->prepare(
        'SELECT cs.id, ct.name AS type_name, ct.description AS type_description,
                ct.category, ct.difficulty_level, ct.default_duration_minutes,
                u.id AS trainer_id, u.name AS trainer_name, u.photo AS trainer_photo,
                t.bio AS trainer_bio, t.specializations AS trainer_specializations,
                t.years_experience AS trainer_years_exp,
                r.name AS room_name, cs.start_time, cs.end_time, cs.capacity, cs.status,
                COUNT(ce.id) AS enrolled_count
         FROM class_sessions cs
         JOIN class_types ct ON cs.class_type_id = ct.id
         JOIN users u ON cs.trainer_id = u.id
         LEFT JOIN trainers t ON t.user_id = u.id
         JOIN rooms r ON cs.room_id = r.id
         LEFT JOIN class_enrollments ce
                ON ce.class_session_id = cs.id AND ce.status = \'enrolled\'
         WHERE cs.id = ?
         GROUP BY cs.id'
      );
      $stmt->execute(array($id));
      $row = $stmt->fetch();
      if (!$row) return null;

      $s = new ClassSession(
        (int)$row['id'],
        $row['type_name'],
        $row['category'],
        $row['difficulty_level'],
        (int)$row['default_duration_minutes'],
        (int)$row['trainer_id'],
        $row['trainer_name'],
        $row['room_name'],
        $row['start_time'],
        $row['end_time'],
        (int)$row['capacity'],
        $row['status'],
        (int)$row['enrolled_count']
      );
      $s->typeDescription        = $row['type_description'];
      $s->trainerBio             = $row['trainer_bio'];
      $s->trainerSpecializations = $row['trainer_specializations'];
      $s->trainerYearsExp        = $row['trainer_years_exp'] !== null ? (int)$row['trainer_years_exp'] : null;
      $s->trainerPhoto           = $row['trainer_photo'];
      return $s;
    }

    // Devolve stats resumidas da semana para o hero da página
    static function getWeekStats(PDO $db, string $mondayDate) : array {
      $sundayDate = date('Y-m-d', strtotime($mondayDate . ' +6 days'));
      $range = array($mondayDate . ' 00:00:00', $sundayDate . ' 23:59:59');

      $stmt = $db->prepare(
        'SELECT COUNT(*) AS total FROM class_sessions
         WHERE start_time >= ? AND start_time <= ? AND status != \'cancelled\''
      );
      $stmt->execute($range);
      $total = (int)$stmt->fetch()['total'];

      // Hora com mais sessões
      $stmt = $db->prepare(
        'SELECT strftime(\'%H\', start_time) AS hour, COUNT(*) AS cnt
         FROM class_sessions
         WHERE start_time >= ? AND start_time <= ? AND status != \'cancelled\'
         GROUP BY hour ORDER BY cnt DESC LIMIT 1'
      );
      $stmt->execute($range);
      $peakRow  = $stmt->fetch();
      $peakTime = '—';
      if ($peakRow) {
        $h = (int)$peakRow['hour'];
        $peakTime = sprintf('%02d:00 - %02d:00', $h, $h + 2);
      }

      // Categorias distintas presentes na semana
      $stmt = $db->prepare(
        'SELECT DISTINCT ct.category
         FROM class_sessions cs
         JOIN class_types ct ON cs.class_type_id = ct.id
         WHERE cs.start_time >= ? AND cs.start_time <= ? AND cs.status != \'cancelled\''
      );
      $stmt->execute($range);
      $categories = array();
      while ($row = $stmt->fetch()) {
        $categories[] = ucfirst($row['category']);
      }

      return array('total' => $total, 'peakTime' => $peakTime, 'categories' => $categories);
    }

    // Devolve coaches, categorias e níveis presentes na semana para os filtros
    static function getFilterOptions(PDO $db, string $mondayDate) : array {
      $sundayDate = date('Y-m-d', strtotime($mondayDate . ' +6 days'));
      $range = array($mondayDate . ' 00:00:00', $sundayDate . ' 23:59:59');

      $stmt = $db->prepare(
        'SELECT DISTINCT u.id, u.name
         FROM class_sessions cs JOIN users u ON cs.trainer_id = u.id
         WHERE cs.start_time >= ? AND cs.start_time <= ? AND cs.status != \'cancelled\'
         ORDER BY u.name'
      );
      $stmt->execute($range);
      $trainers = array();
      while ($row = $stmt->fetch()) {
        $trainers[] = array('id' => (int)$row['id'], 'name' => $row['name']);
      }

      $stmt = $db->prepare(
        'SELECT DISTINCT ct.category
         FROM class_sessions cs JOIN class_types ct ON cs.class_type_id = ct.id
         WHERE cs.start_time >= ? AND cs.start_time <= ? AND cs.status != \'cancelled\'
         ORDER BY ct.category'
      );
      $stmt->execute($range);
      $categories = array();
      while ($row = $stmt->fetch()) {
        $categories[] = $row['category'];
      }

      $stmt = $db->prepare(
        'SELECT DISTINCT ct.difficulty_level
         FROM class_sessions cs JOIN class_types ct ON cs.class_type_id = ct.id
         WHERE cs.start_time >= ? AND cs.start_time <= ? AND cs.status != \'cancelled\'
         ORDER BY ct.difficulty_level'
      );
      $stmt->execute($range);
      $levels = array();
      while ($row = $stmt->fetch()) {
        $levels[] = $row['difficulty_level'];
      }

      return array('trainers' => $trainers, 'categories' => $categories, 'levels' => $levels);
    }
  }
?>
