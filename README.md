# eugene-erg/sync-centrifugo

Sends the signals of [eugene-erg/sync](https://github.com/EugeneErg/sync) through [Centrifugo](https://centrifugal.dev/). When somebody changes the data, everybody who looks at them reads again at once, and not after a minute.

```bash
composer require eugene-erg/sync-centrifugo
```

PHP 8.3+, any client of PSR-18 and any factories of PSR-17.

```php
use EugeneErg\Sync\{Signals, Topics};
use EugeneErg\SyncCentrifugo\Centrifugo;

$centrifugo = new Centrifugo($http, $requests, $streams, 'http://127.0.0.1:8000', $key);
$signals = new Signals(new Topics($secret), $logger, $centrifugo);

new Sync(/* … */ signals: $signals);      // by the commands
$signals->changed("book:{$id}");          // by a job, cron, an address of its own
```

- **There is nothing in a signal** but the hash of a topic. The data and the rights stay with your server.
- **Give the client a short timeout**, a second or less: whoever has changed the data waits for the signal to go. `Signals` tells the log of a failure, and nothing else happens: the clients read again by time.
- **Every topic is a channel** `sync:<topic>`. Another beginning is `prefix:`; say the same to the client.

## Centrifugo

Version 6. The namespace `sync` lets everybody listen: the name of a topic cannot be guessed, and only those who read the data know it.

```json
{
  "http_api": { "key": "…" },
  "client": { "allow_anonymous_connect_without_token": true, "allowed_origins": ["https://shop.example"], "channel_limit": 1000 },
  "channel": { "namespaces": [{
    "name": "sync", "allow_subscribe_for_client": true, "allow_subscribe_for_anonymous": true,
    "history_size": 10, "history_ttl": "300s", "force_recovery": true
  }] }
}
```

On the other side is `@eugene-erg/sync/centrifugo` of [the client](https://github.com/EugeneErg/sync-js#signals).

## What is promised

Only a major version changes this: the class `Centrifugo` with the names of its parameters, the exception `NotSent`, and what goes to Centrifugo — an empty publication in the channel `prefix` + topic. New parameters may come at the end, all with defaults: give them by their names. The texts of the errors may change.

## Development

```bash
composer check   # code style, PHPStan at the highest level, tests, mutation tests
```

## License

MIT
