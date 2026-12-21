<?php

declare(strict_types=1);

namespace FlipPlay;

final class Manga extends Media
{
    public function __construct(
        string $id,
        string $title,
        string $genre,
        string $description,
        private int $volumes
    ) {
        parent::__construct($id, $title, $genre, $description);
    }

    public function getType(): string
    {
        return 'Manga';
    }

    public function getFormatDetails(): string
    {
        return $this->volumes . ' volume';
    }
}
