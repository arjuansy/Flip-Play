<?php

declare(strict_types=1);

namespace FlipPlay;

final class Drama extends Media
{
    public function __construct(
        string $id,
        string $title,
        string $genre,
        string $description,
        private int $episodes
    ) {
        parent::__construct($id, $title, $genre, $description);
    }

    public function getType(): string
    {
        return 'Drama';
    }

    public function getFormatDetails(): string
    {
        return $this->episodes . ' episode';
    }
}
