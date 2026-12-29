<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Částka')]
#[Required('výše', 'měna')]
final readonly class Money implements OfnObject
{
    /** @param string $currency IRI, e.g. http://publications.europa.eu/resource/authority/currency/CZK */
    public function __construct(
        #[Property('výše')]
        public float|int $amount,
        #[Property('měna', '^http\://publications\.europa\.eu/resource/authority/currency/.*$', true)]
        public string $currency,
    ) {
    }
}
