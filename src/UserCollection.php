<?php

declare(strict_types=1);

namespace FlipPlay;

final class UserCollection
{
    /** @var array<string, Media> */
    private array $media = [];

    /** @param list<Media> $media */
    public function __construct(array $media = [])
    {
        foreach ($media as $item) {
            $this->add($item);
        }
    }

    public function add(Media $item): bool
    {
        if (isset($this->media[$item->getId()])) {
            return false;
        }

        $this->media[$item->getId()] = $item;
        return true;
    }

    public function remove(string $id): bool
    {
        if (!isset($this->media[$id])) {
            return false;
        }

        unset($this->media[$id]);
        return true;
    }

    /** @return list<Media> */
    public function all(): array
    {
        return array_values($this->media);
    }

    public function count(): int
    {
        return count($this->media);
    }
}
