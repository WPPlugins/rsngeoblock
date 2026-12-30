<?php

declare(strict_types=1);

namespace RSNGeoBlock\Vendor\MaxMind\Db\Reader;

/**
 * This class should be thrown when unexpected data is found in the database.
 *
 * @final
 */
// phpcs:disable
class InvalidDatabaseException extends \Exception {}
