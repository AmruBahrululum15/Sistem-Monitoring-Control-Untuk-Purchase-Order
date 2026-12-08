<?php
declare(strict_types=1);

final class AuthDatabaseSession implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $lock = null;
    private int $lifetime;

    public function __construct()
    {
        $this->lifetime = max(120, (int) ini_get('session.gc_maxlifetime'));
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->lock !== null) {
            auth_row('SELECT RELEASE_LOCK(?) AS released', [$this->lock]);
            $this->lock = null;
        }
        return true;
    }

    private function acquire(string $id): bool
    {
        $lock = 'cpo:' . substr(hash('sha256', (auth_setting('CONTROLPO_DB_NAME') ?: 'controlpo') . ':' . $id), 0, 60);
        if ($this->lock === $lock) {
            return true;
        }
        $this->close();
        if ((int) auth_row('SELECT GET_LOCK(?, 5) AS acquired', [$lock])['acquired'] !== 1) {
            return false;
        }
        $this->lock = $lock;
        return true;
    }

    public function validateId(string $id): bool
    {
        return auth_row('SELECT 1 FROM auth_sessions WHERE session_id = ? AND expires_at > UTC_TIMESTAMP()', [$id]) !== null;
    }

    public function read(string $id): string|false
    {
        if (!$this->acquire($id)) {
            return false;
        }
        return auth_row('SELECT payload FROM auth_sessions WHERE session_id = ? AND expires_at > UTC_TIMESTAMP()', [$id])['payload'] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        if (!$this->acquire($id)) {
            return false;
        }
        auth_sql('INSERT INTO auth_sessions (session_id, payload, expires_at)
            VALUES (?, ?, TIMESTAMPADD(SECOND, ?, UTC_TIMESTAMP()))
            ON DUPLICATE KEY UPDATE payload = VALUES(payload), expires_at = VALUES(expires_at)',
            [$id, $data, $this->lifetime]);
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        if (!$this->acquire($id)) {
            return false;
        }
        auth_sql('DELETE FROM auth_sessions WHERE session_id = ?', [$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        auth_sql('DELETE FROM auth_sessions WHERE expires_at <= UTC_TIMESTAMP()');
        return auth_db()->affected_rows;
    }
}

