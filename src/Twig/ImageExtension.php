<?php

namespace App\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class ImageExtension extends AbstractExtension
{
    /** @var array<string, array{width: int, height: int}|null> */
    private array $dimensionsCache = [];

    public function __construct(#[Autowire('%kernel.project_dir%')] private string $projectDir)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('solaris_image_dimensions', [$this, 'dimensions'])];
    }

    /** @return array{width: int, height: int}|null */
    public function dimensions(?string $path): ?array
    {
        if (!$path || !preg_match('~^/?(?:images|uploads)/[a-zA-Z0-9_./-]+\.(?:webp|png|jpe?g|gif|avif)$~i', $path)) {
            return null;
        }

        $relative = ltrim($path, '/');
        if (in_array('..', explode('/', $relative), true)) {
            return null;
        }

        if (array_key_exists($relative, $this->dimensionsCache)) {
            return $this->dimensionsCache[$relative];
        }

        $public = realpath($this->projectDir.'/public');
        $file = $public === false ? false : realpath($public.DIRECTORY_SEPARATOR.$relative);
        if ($public === false || $file === false || !str_starts_with($file, $public.DIRECTORY_SEPARATOR) || !is_file($file)) {
            return $this->dimensionsCache[$relative] = null;
        }

        $size = @getimagesize($file);
        if ($size === false || $size[0] <= 0 || $size[1] <= 0) {
            return $this->dimensionsCache[$relative] = null;
        }

        return $this->dimensionsCache[$relative] = ['width' => $size[0], 'height' => $size[1]];
    }
}
