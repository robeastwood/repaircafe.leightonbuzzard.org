<?php

namespace App\Actions\Legacy;

use RuntimeException;

/**
 * The import cannot go ahead. Messages are shown to whoever is running it.
 */
class LegacyImportException extends RuntimeException {}
