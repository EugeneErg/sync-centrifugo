<?php

declare(strict_types=1);

namespace EugeneErg\SyncCentrifugo;

use EugeneErg\Sync\Contracts\SignalSender;
use JsonException;
use Override;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;
use stdClass;

/** Sends the signals to Centrifugo, which has a channel for every topic. There is nothing in them: only the topic is told. */
final readonly class Centrifugo implements SignalSender
{
    /**
     * @param ClientInterface $client with a short timeout: whoever has changed the data waits for it
     * @param string          $url    of the server itself, not of its API: "http://127.0.0.1:8000"
     * @param string          $key    "http_api.key" of its settings
     * @param string          $prefix what the names of the channels begin with: the namespace, the same as at the client
     */
    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private string $url,
        #[SensitiveParameter]
        private string $key,
        private string $prefix = 'sync:',
    ) {}

    /**
     * @throws ClientExceptionInterface
     * @throws NotSent
     */
    #[Override]
    public function send(array $topics): void
    {
        $channels = array_map(fn(string $topic): string => $this->prefix . $topic, $topics);
        $request = $this->requests->createRequest('POST', rtrim($this->url, '/') . '/api/broadcast')
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-API-Key', $this->key)
            ->withBody($this->streams->createStream((string) json_encode(['channels' => $channels, 'data' => new stdClass()])))
        ;
        $response = $this->client->sendRequest($request);

        if ($response->getStatusCode() !== 200) {
            throw new NotSent("Centrifugo has answered {$response->getStatusCode()}.");
        }

        $this->check((string) $response->getBody());
    }

    /**
     * Its mistakes come with 200: of the whole request, or of each channel.
     *
     * @throws NotSent
     */
    private function check(string $body): void
    {
        try {
            $answer = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new NotSent('Centrifugo has answered something else than JSON.', previous: $exception);
        }

        foreach ([$answer, ...self::in(self::in($answer, 'result'), 'responses')] as $one) {
            $error = self::in($one, 'error');

            if ($error !== []) {
                throw new NotSent('Centrifugo has refused: ' . json_encode($error));
            }
        }
    }

    /** @return array<mixed> empty when there is no such thing */
    private static function in(mixed $data, string $name): array
    {
        $found = \is_array($data) ? $data[$name] ?? [] : [];

        return \is_array($found) ? $found : [];
    }
}
