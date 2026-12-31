<?php

declare(strict_types=1);

namespace Tilttek\Generator;

use Tilttek\Generator\Exception\InvalidDefinition;

/**
 * The bounds that stop a generator gone wild: the depth of calls from one generator to another, the picks, the steps,
 * the memory and the time spent on one result, the attempts at a unique result, the results of one draw, the cells of
 * one map, the time and the memory spent on a whole draw — its results and every attempt of a unique draw —, and the
 * longest text a `replace` or a `join` makes. And those that stop a document or a catalog too large before it costs: the
 * files read, their bytes and the values they hold, the templates compiled, the letters a Markov list learns.
 *
 * The times are read on the generator's `Timer`: processor time by default, without what a busy machine makes a draw wait.
 */
final readonly class Limits
{
    /**
     * @param int $steps         the turns of every loop and the `set` assignments of one result, and the values an
     *                           array holds when an expression goes through it, a `where` or a `not` included
     * @param int $bytes         the longest text a `replace` or a `join` returns, in bytes of UTF-8
     * @param int $megabytes     the memory one result may grow by, checked at each step, pick and copy of a text
     * @param int $drawMegabytes the memory a whole draw may grow by, its results included
     * @param int $files         the files one loading reads
     * @param int $fileBytes     the bytes of one file
     * @param int $loadBytes     the bytes of all the files of one loading
     * @param int $values        the values and arrays the documents of one loading hold, the YAML aliases unfolded
     * @param int $templates     the templates of a catalog
     * @param int $templateBytes the bytes of one template, its filters included
     * @param int $catalogBytes  the bytes of all the templates of a catalog
     * @param int $letters       the letters a Markov list learns from, the end of each entry included; and those of all
     *                           the lists the engine keeps learnt
     */
    public function __construct(
        public int $depth = 8,
        public int $picks = 1000,
        public int $milliseconds = 250,
        public int $attempts = 10,
        public int $results = 100,
        public int $cells = 2500,
        public int $drawMilliseconds = 1000,
        public int $steps = 10_000,
        public int $bytes = 65_536,
        public int $megabytes = 16,
        public int $drawMegabytes = 64,
        public int $files = 1000,
        public int $fileBytes = 2_097_152,
        public int $loadBytes = 16_777_216,
        public int $values = 1_000_000,
        public int $templates = 5000,
        public int $templateBytes = 65_536,
        public int $catalogBytes = 1_048_576,
        public int $letters = 100_000,
    ) {
        foreach (get_object_vars($this) as $name => $value) {
            if ($value < 1) {
                throw InvalidDefinition::at('limits', \sprintf('the limit "%s" is a whole number of at least 1', $name));
            }
        }
    }
}
