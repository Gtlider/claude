<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ReadRepository
{
    private function db(): PDO
    {
        return Database::connection();
    }

    public function all(): array
    {
        return $this->db()->query('SELECT * FROM read_works ORDER BY created_at DESC, id DESC')->fetchAll();
    }

    public function published(): array
    {
        return $this->db()->query("SELECT id, slug, title, description, genre, cover_image, visibility, created_at
            FROM read_works WHERE status = 'published' ORDER BY created_at DESC, id DESC")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db()->prepare('SELECT * FROM read_works WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function bySlug(string $slug, bool $public = false): ?array
    {
        $stmt = $this->db()->prepare('SELECT * FROM read_works WHERE slug = ?' . ($public ? " AND status = 'published'" : ''));
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function slugExists(string $slug, ?int $except = null): bool
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM read_works WHERE slug = ?' . ($except === null ? '' : ' AND id != ?'));
        $stmt->execute($except === null ? [$slug] : [$slug, $except]);
        return (int) $stmt->fetchColumn() !== 0;
    }

    public function createWork(array $data): void
    {
        $stmt = $this->db()->prepare('INSERT INTO read_works
            (slug,title,description,genre,cover_image,status,visibility,access_revision,created_at,updated_at)
            VALUES (:slug,:title,:description,:genre,:cover_image,:status,:visibility,:access_revision,:created_at,:updated_at)');
        $stmt->execute($data + [
            'access_revision' => bin2hex(random_bytes(12)),
            'created_at' => date('c'),
            'updated_at' => date('c'),
        ]);
    }

    public function updateWork(int $id, array $data): void
    {
        $stmt = $this->db()->prepare('UPDATE read_works SET
            slug=:slug,title=:title,description=:description,genre=:genre,cover_image=:cover_image,
            status=:status,visibility=:visibility,access_revision=:access_revision,updated_at=:updated_at WHERE id=:id');
        $stmt->execute($data + [
            'id' => $id,
            'access_revision' => bin2hex(random_bytes(12)),
            'updated_at' => date('c'),
        ]);
    }

    public function touch(int $id): void
    {
        $stmt = $this->db()->prepare('UPDATE read_works SET access_revision=?,updated_at=? WHERE id=?');
        $stmt->execute([bin2hex(random_bytes(12)), date('c'), $id]);
    }

    public function deleteWork(int $id): void
    {
        $stmt = $this->db()->prepare('DELETE FROM read_works WHERE id=?');
        $stmt->execute([$id]);
    }

    public function chapters(int $workId): array
    {
        $stmt = $this->db()->prepare('SELECT id,work_id,chapter_no,title,content_format,created_at,updated_at
            FROM read_chapters WHERE work_id=? ORDER BY chapter_no,id');
        $stmt->execute([$workId]);
        return $stmt->fetchAll();
    }

    public function chapter(int $id, int $workId = 0): ?array
    {
        $stmt = $this->db()->prepare('SELECT * FROM read_chapters WHERE id=?' . ($workId > 0 ? ' AND work_id=?' : ''));
        $stmt->execute($workId > 0 ? [$id,$workId] : [$id]);
        return $stmt->fetch() ?: null;
    }

    public function saveChapter(?int $id, int $workId, int $number, string $title, string $cipher, string $format): void
    {
        if ($id === null) {
            $stmt = $this->db()->prepare('INSERT INTO read_chapters
                (work_id,chapter_no,title,content_ciphertext,content_format,created_at,updated_at)
                VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$workId,$number,$title,$cipher,$format,date('c'),date('c')]);
        } else {
            $stmt = $this->db()->prepare('UPDATE read_chapters SET
                chapter_no=?,title=?,content_ciphertext=?,content_format=?,updated_at=? WHERE id=? AND work_id=?');
            $stmt->execute([$number,$title,$cipher,$format,date('c'),$id,$workId]);
        }
        $this->touch($workId);
    }

    public function deleteChapter(int $id, int $workId): void
    {
        $stmt = $this->db()->prepare('DELETE FROM read_chapters WHERE id=? AND work_id=?');
        $stmt->execute([$id,$workId]);
        $this->touch($workId);
    }

    /** The plaintext access code is returned ONCE to the administrator. */
    public function issueCode(int $workId): string
    {
        $code = strtoupper(bin2hex(random_bytes(7))); // 56 random bits
        $stmt = $this->db()->prepare('INSERT INTO read_codes (work_id,code_hash,expires_at,created_at) VALUES (?,?,?,?)');
        $stmt->execute([$workId,hash('sha256',$code),time()+7*86400,date('c')]);
        return $code;
    }

    public function activeCodes(int $workId): int
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM read_codes WHERE work_id=? AND used_at IS NULL AND expires_at>?');
        $stmt->execute([$workId,time()]);
        return (int) $stmt->fetchColumn();
    }

    public function revokeCodes(int $workId): void
    {
        $stmt = $this->db()->prepare('UPDATE read_codes SET used_at=? WHERE work_id=? AND used_at IS NULL');
        $stmt->execute([time(),$workId]);
        $this->touch($workId);
    }

    /**
     * Limit all invalid private attempts by an IP+work fingerprint.
     * An accepted code is atomically consumed and can never be reused.
     */
    public function redeemCode(int $workId, string $code): bool
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $key = hash('sha256', $ip . ':' . $workId);
        $now = time();
        $pdo = $this->db();
        $stmt = $pdo->prepare('SELECT attempts,window_started FROM read_attempts WHERE client_key=?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if ($row && (int) $row['window_started'] > $now-900 && (int) $row['attempts'] >= 5) {
            return false;
        }
        $stmt = $pdo->prepare('INSERT INTO read_attempts(client_key,attempts,window_started) VALUES(?,?,?)
            ON CONFLICT(client_key) DO UPDATE SET
            attempts=CASE WHEN window_started<? THEN 1 ELSE attempts+1 END,
            window_started=CASE WHEN window_started<? THEN excluded.window_started ELSE window_started END');
        $stmt->execute([$key,1,$now,$now-900,$now-900]);
        if (!preg_match('/^[A-F0-9]{14}$/',strtoupper($code))) {
            return false;
        }
        $stmt = $pdo->prepare('UPDATE read_codes SET used_at=? WHERE work_id=? AND code_hash=?
            AND used_at IS NULL AND expires_at>=?');
        $stmt->execute([$now,$workId,hash('sha256',strtoupper($code)),$now]);
        if ($stmt->rowCount() !== 1) {
            return false;
        }
        $pdo->prepare('DELETE FROM read_attempts WHERE client_key=?')->execute([$key]);
        return true;
    }

    public function issueToken(int $workId): string
    {
        $token = bin2hex(random_bytes(32));
        $work = $this->find($workId);
        if (!$work || $work['status'] !== 'published') {
            throw new \RuntimeException('Asar topilmadi yoki e’lon qilinmagan.');
        }
        $stmt = $this->db()->prepare('INSERT INTO read_tokens(work_id,token_hash,expires_at,created_at,access_revision,was_private) VALUES(?,?,?,?,?,?)');
        $stmt->execute([$workId,hash('sha256',$token),time()+600,date('c'),$work['access_revision'],$work['visibility']==='private' ? 1 : 0]);
        return $token;
    }

    public function redeemToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }
        $pdo = $this->db();
        $stmt = $pdo->prepare("SELECT t.id AS ticket_id,w.* FROM read_tokens t
            JOIN read_works w ON w.id=t.work_id
            WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at>=? AND w.status='published'
            AND t.access_revision=w.access_revision AND t.was_private=(CASE WHEN w.visibility='private' THEN 1 ELSE 0 END)");
        $stmt->execute([hash('sha256',$token),time()]);
        $work = $stmt->fetch();
        if (!$work) {
            return null;
        }
        if ($work['visibility']==='private' && !\App\Support\ReadAccess::isMobile()) {
            return null;
        }
        $stmt = $pdo->prepare('UPDATE read_tokens SET used_at=? WHERE id=? AND used_at IS NULL');
        $stmt->execute([time(),(int)$work['ticket_id']]);
        return $stmt->rowCount()===1 ? $work : null;
    }
}
