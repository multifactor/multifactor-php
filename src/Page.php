<?php

declare(strict_types=1);

namespace Multifactor;

/**
 * One page of a list call: its items and the cursor of the next. Iterating it
 * gives every item of the list, page by page.
 *
 * @implements \IteratorAggregate<int, array<string, mixed>>
 */
final class Page implements \IteratorAggregate
{
    /** @var list<array<string, mixed>> */
    public readonly array $data;
    public readonly ?string $nextCursor;

    /** @param array<string, mixed> $body */
    public function __construct(array $body, private readonly \Closure $fetch)
    {
        $this->data = $body['data'] ?? [];
        $this->nextCursor = $body['next_cursor'] ?? null;
    }

    public function hasNextPage(): bool
    {
        return $this->nextCursor !== null && $this->nextCursor !== '';
    }

    /** The next page; throws when this is the last. */
    public function nextPage(): self
    {
        if (!$this->hasNextPage()) {
            throw new \OutOfRangeException('This is the last page.');
        }
        return ($this->fetch)($this->nextCursor);
    }

    public function getIterator(): \Generator
    {
        $page = $this;
        while (true) {
            // Keys run on across pages, so iterator_to_array keeps every item.
            foreach ($page->data as $item) {
                yield $item;
            }
            if (!$page->hasNextPage()) {
                return;
            }
            $page = $page->nextPage();
        }
    }
}
