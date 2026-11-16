<?php

namespace App\Enums\Concerns;

/** Pour les Enum qui définissent transitionsAutorisees(). */
trait HasTransitions
{
    public function peutPasserA(self $cible): bool
    {
        return in_array($cible, $this->transitionsAutorisees(), true);
    }

    public function estTerminal(): bool
    {
        return $this->transitionsAutorisees() === [];
    }
}