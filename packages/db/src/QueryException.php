<?php

declare(strict_types=1);

namespace Kalyx\Db;

/**
 * A statement the database refused. The message holds the SQL with placeholders, never
 * the bound values: they may be passwords or personal data, and messages end up in logs.
 */
final class QueryException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $sql,
        public readonly string $connection,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(sprintf('%s [connection: %s, SQL: %s]', $message, $connection, $sql), 0, $previous);
    }

    /** The SQLSTATE error code, like "23000" for a broken unique or foreign key. */
    public function sqlState(): ?string
    {
        $previous = $this->getPrevious();

        return $previous instanceof \PDOException && is_array($previous->errorInfo) && is_string($previous->errorInfo[0] ?? null)
            ? $previous->errorInfo[0]
            : null;
    }

    /** True when a unique index, primary key or foreign key refused the statement. */
    public function isConstraintViolation(): bool
    {
        return str_starts_with($this->sqlState() ?? '', '23');
    }
}
