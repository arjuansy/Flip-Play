<?php

declare(strict_types=1);

namespace FlipPlay;

final class Anime extends Media
{
    public function __construct(
        string $id,
        string $title,
        string $genre,
        string $description,
        private ?int $episodes
    ) {
        parent::__construct($id, $title, $genre, $description);
    }

    public function getType(): string
    {
        return 'Anime';
    }

    public function getFormatDetails(): string
    {
        return $this->episodes !== null
            ? $this->episodes . ' episode'
            : 'Jumlah episode belum pasti';
    }
}
