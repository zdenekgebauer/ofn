<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

/**
 * Stable codes, applications can use them to show their own messages
 */
enum ViolationCode: string
{
    case COORDINATES_OUT_OF_RANGE = 'coordinates_out_of_range';
    case INTERVAL_REVERSED = 'interval_reversed';
    case INVALID_DATE = 'invalid_date';
    case INVALID_ENCODING = 'invalid_encoding';
    case INVALID_FORMAT = 'invalid_format';
    case INVALID_IRI = 'invalid_iri';
    case INVALID_LANGUAGE_CODE = 'invalid_language_code';
    case INVALID_NUMBER = 'invalid_number';
    case LINE_TOO_SHORT = 'line_too_short';
    case MISSING_LANGUAGE = 'missing_language';
    case MISSING_RECOMMENDED = 'missing_recommended';
    case MISSING_REQUIRED = 'missing_required';
    case MISSING_REQUIRED_ANY = 'missing_required_any';
    case OUTSIDE_EXPECTED_AREA = 'outside_expected_area';
    case RELEVANT_UNTIL_BEFORE_POSTED = 'relevant_until_before_posted';
    case RING_NOT_CLOSED = 'ring_not_closed';
    case RING_ORIENTATION = 'ring_orientation';
    case RING_TOO_SHORT = 'ring_too_short';
    case SCHEMA = 'schema';
}
