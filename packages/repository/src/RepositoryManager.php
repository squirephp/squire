<?php

namespace Squire;

use Illuminate\Support\Facades\App;
use Squire\Exceptions\SourceNotFoundException;
use Squire\Exceptions\TranslationNotFoundException;

class RepositoryManager
{
    protected array $sources = [];

    public function fetchData(string $name, ?string $locale = null): array
    {
        $source = $this->getSource($name, $locale);

        return $this->fetchDataFromSource($source);
    }

    public function getSource(string $name, ?string $locale = null): string
    {
        if ($locale && ! $this->sourceIsRegistered($name, $locale)) {
            throw new TranslationNotFoundException($name, $locale);
        }

        if (! $locale) {
            $locale = $this->getLocale($name);
        }

        return $this->getSources($name)[$locale];
    }

    public function sourceIsRegistered(string $name, ?string $locale = null): bool
    {
        $name = $this->resolveSourceName($name);

        if (! $locale) {
            return array_key_exists($name, $this->sources);
        }

        return array_key_exists($name, $this->sources) && array_key_exists($locale, $this->sources[$name]);
    }

    public function getLocale(string $name): string
    {
        if ($this->sourceIsRegistered($name, $appLocale = App::getLocale())) {
            return $appLocale;
        }

        if ($this->sourceIsRegistered($name, $appFallbackLocale = config('app.fallback_locale'))) {
            return $appFallbackLocale;
        }

        return array_key_first($this->getSources($name));
    }

    public function getSources(?string $name = null): array | string
    {
        if (! $name) {
            return $this->sources;
        }

        $sourceName = $this->resolveSourceName($name);

        if (! $this->sourceIsRegistered($sourceName) || ! count($this->sources[$sourceName])) {
            throw new SourceNotFoundException($name);
        }

        return $this->sources[$sourceName];
    }

    public function fetchDataFromSource($source): array
    {
        return file($source);
    }

    public function registerSource(string $name, string $locale, string $path): void
    {
        $this->sources[$name][$locale] = realpath($path);
    }

    /**
     * Models that extend another model use its sources, unless they have registered their own.
     */
    protected function resolveSourceName(string $name): string
    {
        $class = $name;

        while ($class && ! array_key_exists($class, $this->sources)) {
            $class = class_exists($class) ? get_parent_class($class) : false;
        }

        return $class ?: $name;
    }
}
