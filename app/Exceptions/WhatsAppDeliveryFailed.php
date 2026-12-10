<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Le code de connexion n'a pas pu être envoyé par WhatsApp.
 */
class WhatsAppDeliveryFailed extends RuntimeException
{
}
