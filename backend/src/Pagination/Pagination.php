<?php

namespace App\Pagination;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * Pagination simple des listes (QueryBuilder Doctrine).
 */
final class Pagination
{
    /** @param array<int, mixed> $elements */
    private function __construct(
        public readonly array $elements,
        public readonly int $total,
        public readonly int $page,
        public readonly int $parPage,
    ) {
    }

    public static function paginer(QueryBuilder $qb, int $page, int $parPage = 15): self
    {
        $page = max(1, $page);
        $qb->setFirstResult(($page - 1) * $parPage)->setMaxResults($parPage);
        $paginator = new Paginator($qb, true);
        $total = count($paginator);
        $pages = max(1, (int) ceil($total / $parPage));
        if ($page > $pages) {
            return self::paginer($qb, $pages, $parPage);
        }

        return new self(iterator_to_array($paginator->getIterator()), $total, $page, $parPage);
    }

    public function getPages(): int
    {
        return max(1, (int) ceil($this->total / $this->parPage));
    }

    public function getDebut(): int
    {
        return $this->total === 0 ? 0 : ($this->page - 1) * $this->parPage + 1;
    }

    public function getFin(): int
    {
        return min($this->total, $this->page * $this->parPage);
    }
}
