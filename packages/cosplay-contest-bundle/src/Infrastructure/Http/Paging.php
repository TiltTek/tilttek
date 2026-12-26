<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;

/**
 * Which page of a list to show: the one the address asks for, or the nearest there is.
 *
 * @internal
 */
final readonly class Paging
{
    private function __construct(
        public int $page,
        public int $pages,
        public int $count,
        public int $size,
    ) {
    }

    /**
     * @param int<0, max>  $count
     * @param positive-int $size
     */
    public static function of(Request $request, int $count, int $size): self
    {
        $asked = $request->query->getString('page');
        $pages = max(1, (int) ceil($count / $size));

        return new self(min($pages, 1 === preg_match('/^[1-9]\d{0,5}$/D', $asked) ? (int) $asked : 1), $pages, $count, $size);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->size;
    }
}
