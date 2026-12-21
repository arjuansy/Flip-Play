<?php

declare(strict_types=1);

namespace FlipPlay;

abstract class Media
{
    public function __construct(
        private string $id,
        private string $title,
        private string $genre,
        private string $description
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    abstract public function getType(): string;

    abstract public function getFormatDetails(): string;
}
