<?php

namespace Tests\Fakes;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * An HTTP client for the Anthropic SDK that answers from memory and keeps what it was sent.
 */
final class FakeAnthropicTransport implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /**
     * @param  array<string, mixed>  $body  the answer to the first request
     * @param  list<array<string, mixed>>  $laterBodies  the answers to the requests after it
     */
    public function __construct(
        private readonly int $status,
        private readonly array $body,
        private array $laterBodies = [],
    ) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $body = $this->requests === [] ? $this->body : array_shift($this->laterBodies) ?? $this->body;
        $this->requests[] = $request;

        return new Response($this->status, ['Content-Type' => 'application/json'], (string) json_encode($body));
    }

    /**
     * @return array<string, mixed>
     */
    public function sentBody(): array
    {
        return json_decode((string) $this->requests[0]->getBody(), true);
    }
}
