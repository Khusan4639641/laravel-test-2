<?php

namespace App\Services\ShortLinks;

use App\Models\ShortLink;
use RuntimeException;

class ShortCodeGenerator
{
    public const ALPHABET = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    public function __construct(
        private readonly string $alphabet = self::ALPHABET,
        private readonly int $defaultLength = 6,
        private readonly int $fallbackLength = 8,
        private readonly int $maxAttempts = 10,
        private readonly mixed $randomizer = null,
    ) {}

    public function generate(): string
    {
        foreach ([$this->defaultLength, $this->fallbackLength] as $length) {
            for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
                $code = $this->randomCode($length);

                if (! ShortLink::query()->where('short_code', $code)->exists()) {
                    return $code;
                }
            }
        }

        throw new RuntimeException('Unable to generate a unique short code after 20 attempts.');
    }

    private function randomCode(int $length): string
    {
        if (is_callable($this->randomizer)) {
            return (string) ($this->randomizer)($length, $this->alphabet);
        }

        $alphabetLength = strlen($this->alphabet);
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $this->alphabet[random_int(0, $alphabetLength - 1)];
        }

        return $code;
    }
}
