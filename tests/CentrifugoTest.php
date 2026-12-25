<?php

declare(strict_types=1);

namespace EugeneErg\SyncCentrifugo\Tests;

use EugeneErg\SyncCentrifugo\Centrifugo;
use EugeneErg\SyncCentrifugo\NotSent;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;

/**
 * @internal
 */
#[CoversNamespace('EugeneErg\SyncCentrifugo')]
final class CentrifugoTest extends TestCase
{
    /**
     * @throws ClientExceptionInterface
     * @throws NotSent
     */
    public function testEveryTopicIsAChannel(): void
    {
        $server = new Answering(new Response(200, [], '{"result":{"responses":[{"result":{"offset":1}},{"result":{}}]}}'));
        $factory = new Psr17Factory();
        (new Centrifugo($server, $factory, $factory, 'http://centrifugo:8000/', 'the key'))->send(['a', 'b-_1']);

        $request = $server->asked[0] ?? null;
        self::assertSame('POST', $request?->getMethod());
        self::assertSame('http://centrifugo:8000/api/broadcast', (string) $request->getUri());
        self::assertSame('the key', $request->getHeaderLine('X-API-Key'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('{"channels":["sync:a","sync:b-_1"],"data":{}}', (string) $request->getBody());

        (new Centrifugo($server, $factory, $factory, 'http://centrifugo:8000', '', prefix: 'shop.'))->send(['a']);
        self::assertStringContainsString('["shop.a"]', (string) ($server->asked[1] ?? null)?->getBody());
    }

    /**
     * @throws ClientExceptionInterface
     * @throws NotSent
     */
    #[DataProvider('provideARefusalIsToldCases')]
    public function testARefusalIsTold(int $status, string $body, string $message): void
    {
        $factory = new Psr17Factory();
        $centrifugo = new Centrifugo(new Answering(new Response($status, [], $body)), $factory, $factory, 'http://centrifugo:8000', 'the key');

        $this->expectExceptionObject(new NotSent($message));
        $centrifugo->send(['a']);
    }

    /** @return iterable<string, array{int, string, string}> */
    public static function provideARefusalIsToldCases(): iterable
    {
        yield 'a wrong key' => [401, '{}', 'Centrifugo has answered 401.'];

        yield 'the whole request' => [200, '{"error":{"code":107,"message":"bad request"}}', 'Centrifugo has refused: {"code":107,"message":"bad request"}'];

        yield 'one of the channels' => [200, '{"result":{"responses":[{"result":{}},{"error":{"code":102,"message":"unknown channel"}}]}}', 'Centrifugo has refused: {"code":102,"message":"unknown channel"}'];

        yield 'another server' => [200, '<html>', 'Centrifugo has answered something else than JSON.'];
    }
}
