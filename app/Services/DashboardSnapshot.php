<?php

namespace App\Services;

use RuntimeException;

class DashboardSnapshot
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $data = null;

    /**
     * Load the default dashboard dataset that was extracted from the original dashboard.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        if ($this->data === null) {
            $path = database_path('data/sanmedica.json');
            $contents = file_get_contents($path);

            if ($contents === false) {
                throw new RuntimeException('Dashboard snapshot file is missing: '.$path);
            }

            $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($decoded)) {
                throw new RuntimeException('Dashboard snapshot file could not be decoded.');
            }

            $this->data = $decoded;
        }

        return $this->data;
    }
}
