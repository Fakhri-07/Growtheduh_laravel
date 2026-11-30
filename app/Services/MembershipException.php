<?php

namespace App\Services;

use RuntimeException;

/** A membership rule was violated; the message is safe to show to users. */
class MembershipException extends RuntimeException {}
