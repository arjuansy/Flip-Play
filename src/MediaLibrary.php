<?php

declare(strict_types=1);

namespace FlipPlay;

use InvalidArgumentException;

final class MediaLibrary
{
    /** @var list<Media> */
    private array $media;

    /** @param list<Media> $media */
    public function __construct(array $media = [])
    {
        $this->media = [];
        foreach ($media as $item) {
            $this->add($item);
        }
    }

    public function add(Media $item): void
    {
        if ($this->findById($item->getId()) !== null) {
            throw new InvalidArgumentException('ID media sudah digunakan.');
        }

        $this->media[] = $item;
    }

    /** @return list<Media> */
    public function all(): array
    {
        return $this->media;
    }

    public function findById(string $id): ?Media
    {
        foreach ($this->media as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }

        return null;
    }

    /** @return list<Media> */
    public function search(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return $this->all();
        }

        return array_values(array_filter(
            $this->media,
            static fn (Media $item): bool =>
                stripos($item->getTitle(), $query) !== false
                || stripos($item->getGenre(), $query) !== false
        ));
    }
}
