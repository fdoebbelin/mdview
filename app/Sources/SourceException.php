<?php

namespace App\Sources;

use RuntimeException;

/**
 * Expected failure of a source (unreachable, unknown branch, bad credentials …).
 * The message is shown to administrators in the sync log.
 */
class SourceException extends RuntimeException {}
