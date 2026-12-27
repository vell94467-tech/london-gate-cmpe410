<?php

namespace App\Services;

class VisaCatalogue
{
    public function path(): string
    {
        return config('visas.catalogue_path');
    }

    public function read(): array
    {
        $handle = fopen($this->path(), 'r');
        if (! $handle || ! flock($handle, LOCK_SH)) {
            abort(503, 'The visa catalogue is temporarily unavailable.');
        }

        try {
            return json_decode(stream_get_contents($handle), true, 512, JSON_THROW_ON_ERROR);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function find(string $id): ?array
    {
        foreach ($this->read()['visas'] ?? [] as $visa) {
            if ($visa['id'] === $id) {
                return $visa;
            }
        }

        return null;
    }

    public function publicEntries(): array
    {
        $fields = array_flip(['id', 'g', 'flag', 'name', 'type', 'price', 'proc', 'val', 'stay', 'note', 'docs']);

        return array_map(fn ($visa) => array_intersect_key($visa, $fields), $this->read()['visas'] ?? []);
    }
}
