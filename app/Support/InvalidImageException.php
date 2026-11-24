<?php

namespace App\Support;

use RuntimeException;

/** An uploaded photo that can't be used (unreadable, unsupported, too small or too big). The message is safe to show users. */
class InvalidImageException extends RuntimeException
{
    public static function unreadable(): self
    {
        return new self("We couldn't read this photo. Please use a JPG, PNG or WebP image.");
    }

    public static function tooSmall(int $min): self
    {
        return new self("This photo is too small. Use one at least {$min}px on its shortest side.");
    }

    public static function tooLarge(): self
    {
        return new self('Photo too large, please use a smaller one.');
    }
}
