<?php
declare(strict_types=1);

namespace App\Core;

/** A member ID typed by an admin is invalid or already taken. */
final class MemberIdException extends \RuntimeException
{
}
