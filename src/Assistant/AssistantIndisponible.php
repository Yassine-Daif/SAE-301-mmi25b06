<?php

namespace App\Assistant;

/** L'assistant ne peut pas répondre : clé absente, quota atteint ou API injoignable. */
final class AssistantIndisponible extends \RuntimeException
{
}
