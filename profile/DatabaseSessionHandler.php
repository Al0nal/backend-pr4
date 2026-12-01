<?php

declare(strict_types=1);

class DatabaseSessionHandler implements
    SessionHandlerInterface,
    SessionUpdateTimestampHandlerInterface
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->db->prepare(
            'SELECT data
             FROM sessions
             WHERE id = ?'
        );

        $stmt->bind_param('s', $id);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();

        return $row['data'] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO sessions (id, data, updated_at)
             VALUES (?, ?, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE
                 data = ?,
                 updated_at = CURRENT_TIMESTAMP'
        );

        $stmt->bind_param('sss', $id, $data, $data);

        return $stmt->execute();
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM sessions
             WHERE id = ?'
        );

        $stmt->bind_param('s', $id);

        return $stmt->execute();
    }

    public function gc(int $max_lifetime): int|false
    {
        $offset = -$max_lifetime;

        $stmt = $this->db->prepare(
            'DELETE FROM sessions
             WHERE updated_at <
                 TIMESTAMPADD(SECOND, ?, CURRENT_TIMESTAMP)'
        );

        $stmt->bind_param('i', $offset);
        $stmt->execute();

        return $stmt->affected_rows;
    }

    public function validateId(string $id): bool
    {
        $offset = -(int) ini_get('session.gc_maxlifetime');

        $stmt = $this->db->prepare(
            'SELECT id
             FROM sessions
             WHERE id = ?
               AND updated_at >=
                   TIMESTAMPADD(SECOND, ?, CURRENT_TIMESTAMP)'
        );

        $stmt->bind_param('si', $id, $offset);
        $stmt->execute();

        return $stmt->get_result()->num_rows > 0;
    }

    public function updateTimestamp(
        string $id,
        string $data
    ): bool {
        $stmt = $this->db->prepare(
            'UPDATE sessions
             SET updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );

        $stmt->bind_param('s', $id);

        return $stmt->execute();
    }
}