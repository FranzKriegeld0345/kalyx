<?php

declare(strict_types=1);

namespace Kalyx\Db\Query;

/**
 * One page of results, from Query::paginate().
 *
 * @template T
 */
final readonly class Page
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage,
        public int $page,
    ) {
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->lastPage();
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * Turn every row into something else, usually a record.
     *
     * @template U
     * @param \Closure(T): U $map
     * @return Page<U>
     */
    public function map(\Closure $map): self
    {
        return new self(array_map($map, $this->items), $this->total, $this->perPage, $this->page);
    }
}
