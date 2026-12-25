<?php

declare(strict_types=1);

namespace EugeneErg\SyncCentrifugo\Tests;

use Override;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Answers always the same, and remembers what it was asked. */
final class Answering implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $asked = [];

    public function __construct(private readonly ResponseInterface $response) {}

    #[Override]
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->asked[] = $request;

        return $this->response;
    }
}
