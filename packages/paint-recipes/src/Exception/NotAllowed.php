<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Exception;

use DomainException;

/**
 * A member who may not do this: only the author changes, shares or removes a recipe.
 */
final class NotAllowed extends DomainException implements PaintRecipesExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
