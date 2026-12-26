<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use RuntimeException;

class CannotSaveZip extends RuntimeException
{
    public static function extensionMissing(): self
    {
        return new self('The PHP extension "zip" is needed to save a ZIP file. Install it, or use toXml() and compress the file yourself.');
    }

    public static function notWritable(string $path): self
    {
        return new self("The ZIP file could not be written to \"{$path}\". Check that the folder exists and can be written to.");
    }
}
