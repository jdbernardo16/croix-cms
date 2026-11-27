<?php

namespace App\Seeding;

/**
 * Created/updated counters shared by the seeder classes and the build task.
 */
final class SeederResult
{
    public int $created = 0;

    public int $updated = 0;

    public function add(int $created, int $updated): void
    {
        $this->created += $created;
        $this->updated += $updated;
    }

    public function merge(self $other): void
    {
        $this->add($other->created, $other->updated);
    }
}
