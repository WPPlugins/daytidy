<?php
namespace DayTidy\Connect;

use RuntimeException;

/** Only local translated messages, never remote error text or credentials. */
final class OperationException extends RuntimeException
{
}
