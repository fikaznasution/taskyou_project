<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../auth.php';

requireLoginApi();

$pdo    = getConnection();
$userId = currentUserId();
$action = $_GET['action'] ?? '';

function input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}

function respond(bool $success, $data = null, string $message = ''): void
{
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}

function validatePriority(string $p): bool
{
    return in_array($p, ['rendah', 'sedang', 'tinggi'], true);
}

function validateStatus(string $s): bool
{
    return in_array($s, ['belum', 'proses', 'selesai'], true);
}

switch ($action) {

    case 'list':
        $subject  = trim($_GET['subject']  ?? '');
        $status   = trim($_GET['status']   ?? '');
        $priority = trim($_GET['priority'] ?? '');
        $q        = trim($_GET['q']        ?? '');

        $sql    = 'SELECT * FROM tasks WHERE user_id = :user_id';
        $params = [':user_id' => $userId];

        if ($subject !== '' && $subject !== 'semua') {
            $sql .= ' AND subject = :subject';
            $params[':subject'] = $subject;
        }
        if ($status !== '' && $status !== 'semua') {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }
        if ($priority !== '' && $priority !== 'semua') {
            $sql .= ' AND priority = :priority';
            $params[':priority'] = $priority;
        }
        if ($q !== '') {
            $sql .= ' AND (title LIKE :q OR subject LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $sql .= ' ORDER BY FIELD(status, "belum","proses","selesai"), deadline ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        respond(true, $stmt->fetchAll());
        break;

    case 'stats':
        $base = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE user_id = :uid');
        $base->execute([':uid' => $userId]);
        $total = (int) $base->fetchColumn();

        $q1 = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = :uid AND status='selesai'");
        $q1->execute([':uid' => $userId]);
        $selesai = (int) $q1->fetchColumn();

        $q2 = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = :uid AND status='proses'");
        $q2->execute([':uid' => $userId]);
        $proses = (int) $q2->fetchColumn();

        $q3 = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = :uid AND status='belum'");
        $q3->execute([':uid' => $userId]);
        $belum = (int) $q3->fetchColumn();

        $q4 = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = :uid AND deadline < NOW() AND status != 'selesai'");
        $q4->execute([':uid' => $userId]);
        $overdue = (int) $q4->fetchColumn();

        respond(true, [
            'total'    => $total,
            'selesai'  => $selesai,
            'proses'   => $proses,
            'belum'    => $belum,
            'overdue'  => $overdue,
            'progress' => $total > 0 ? round(($selesai / $total) * 100) : 0,
        ]);
        break;

    case 'create':
        $d = input();

        $title    = trim($d['title']    ?? '');
        $subject  = trim($d['subject']  ?? '');
        $deadline = trim($d['deadline'] ?? '');
        $priority = trim($d['priority'] ?? 'sedang');
        $status   = trim($d['status']   ?? 'belum');
        $notes    = trim($d['notes']    ?? '');

        if ($title === '' || $subject === '' || $deadline === '') {
            respond(false, null, 'Judul, mata pelajaran, dan deadline wajib diisi.');
        }
        if (!validatePriority($priority)) $priority = 'sedang';
        if (!validateStatus($status)) $status = 'belum';

        $stmt = $pdo->prepare(
            'INSERT INTO tasks (user_id, title, subject, deadline, priority, status, notes)
             VALUES (:user_id, :title, :subject, :deadline, :priority, :status, :notes)'
        );
        $stmt->execute([
            ':user_id'  => $userId,
            ':title'    => $title,
            ':subject'  => $subject,
            ':deadline' => $deadline,
            ':priority' => $priority,
            ':status'   => $status,
            ':notes'    => $notes,
        ]);

        respond(true, ['id' => $pdo->lastInsertId()], 'Tugas berhasil ditambahkan.');
        break;

    case 'update':
        $d  = input();
        $id = (int) ($d['id'] ?? 0);

        if ($id <= 0) respond(false, null, 'ID tugas tidak valid.');

        $title    = trim($d['title']    ?? '');
        $subject  = trim($d['subject']  ?? '');
        $deadline = trim($d['deadline'] ?? '');
        $priority = trim($d['priority'] ?? 'sedang');
        $status   = trim($d['status']   ?? 'belum');
        $notes    = trim($d['notes']    ?? '');

        if ($title === '' || $subject === '' || $deadline === '') {
            respond(false, null, 'Judul, mata pelajaran, dan deadline wajib diisi.');
        }
        if (!validatePriority($priority)) $priority = 'sedang';
        if (!validateStatus($status)) $status = 'belum';

        $stmt = $pdo->prepare(
            'UPDATE tasks SET title=:title, subject=:subject, deadline=:deadline,
             priority=:priority, status=:status, notes=:notes
             WHERE id=:id AND user_id=:user_id'
        );
        $stmt->execute([
            ':title'    => $title,
            ':subject'  => $subject,
            ':deadline' => $deadline,
            ':priority' => $priority,
            ':status'   => $status,
            ':notes'    => $notes,
            ':id'       => $id,
            ':user_id'  => $userId,
        ]);

        if ($stmt->rowCount() === 0) {
            respond(false, null, 'Tugas tidak ditemukan atau bukan milikmu.');
        }

        respond(true, null, 'Tugas berhasil diperbarui.');
        break;

    case 'status':
        $d      = input();
        $id     = (int) ($d['id'] ?? 0);
        $status = trim($d['status'] ?? '');

        if ($id <= 0 || !validateStatus($status)) {
            respond(false, null, 'Data tidak valid.');
        }

        $stmt = $pdo->prepare('UPDATE tasks SET status=:status WHERE id=:id AND user_id=:user_id');
        $stmt->execute([':status' => $status, ':id' => $id, ':user_id' => $userId]);

        if ($stmt->rowCount() === 0) {
            respond(false, null, 'Tugas tidak ditemukan atau bukan milikmu.');
        }

        respond(true, null, 'Status tugas diperbarui.');
        break;

    case 'delete':
        $d  = input();
        $id = (int) ($d['id'] ?? 0);

        if ($id <= 0) respond(false, null, 'ID tugas tidak valid.');

        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id=:id AND user_id=:user_id');
        $stmt->execute([':id' => $id, ':user_id' => $userId]);

        if ($stmt->rowCount() === 0) {
            respond(false, null, 'Tugas tidak ditemukan atau bukan milikmu.');
        }

        respond(true, null, 'Tugas berhasil dihapus.');
        break;

    default:
        http_response_code(400);
        respond(false, null, 'Action tidak dikenali.');
}
