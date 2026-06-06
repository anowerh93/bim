<?php

namespace App\Contracts;

use App\Models\BatchSubject;

/**
 * Implemented by anything a file can be attached to whose access is governed by
 * an offering (batch_subject). Lets MaterialService run one ownership check for
 * every attachable type.
 */
interface HasOwningOffering
{
    public function owningOffering(): ?BatchSubject;
}
