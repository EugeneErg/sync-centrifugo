<?php

declare(strict_types=1);

namespace EugeneErg\SyncCentrifugo;

use RuntimeException;

/** Centrifugo is there, and has not taken the signal. */
final class NotSent extends RuntimeException {}
