<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Exception;

use DomainException;
use Tilttek\GmScreen\PanelKind;

/**
 * A panel names a reference table or a condition its index lacks: the screen is not kept.
 */
final class UnknownReference extends DomainException implements GmScreenException
{
    /**
     * @param string    $panel     the key of the panel that names it
     * @param PanelKind $kind      what the panel shows: tables or conditions
     * @param string    $reference the key of the table, or the identifier of the condition
     */
    public function __construct(public readonly string $panel, public readonly PanelKind $kind, public readonly string $reference)
    {
        parent::__construct(\sprintf('The panel %s names the %s %s, which its index lacks.', $panel, PanelKind::Conditions === $kind ? 'condition' : 'table', $reference));
    }

    public static function in(string $panel, PanelKind $kind, string $reference): self
    {
        return new self($panel, $kind, $reference);
    }
}
