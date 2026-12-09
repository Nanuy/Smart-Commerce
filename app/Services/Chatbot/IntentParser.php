<?php

namespace App\Services\Chatbot;

interface IntentParser
{
    /**
     * @param  array  $context  Previous filters and the product page the buyer is on, if any.
     */
    public function parse(string $message, array $context): ParsedQuery;
}
