<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Cipher;

/**
 * The outline of a cell of the pigpen grids, written with the character that draws it: the nine cells of the
 * tic-tac-toe grid, read row by row, then the four wedges of the X — top, left, right, bottom.
 */
enum PigpenShape: string
{
    case TopLeft = '⌟';
    case Top = '⊔';
    case TopRight = '⌞';
    case Left = '⊐';
    case Centre = '□';
    case Right = '⊏';
    case BottomLeft = '⌝';
    case Bottom = '⊓';
    case BottomRight = '⌜';
    case WedgeTop = '∨';
    case WedgeLeft = '⟩';
    case WedgeRight = '⟨';
    case WedgeBottom = '∧';
}
