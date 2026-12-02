<?php

declare(strict_types=1);

namespace Agilis\Ads\Tests\Unit;

use Agilis\Ads\AgilisClient;
use Agilis\Ads\Exception\NotFoundException;
use Agilis\Ads\Exception\PermissionException;
use Agilis\Ads\Tests\Support\ClientTestCase;
use Agilis\Ads\Tests\Support\MockHttpClient;
use Agilis\Ads\Upload;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every operation's method, path and query, with no body where none is expected.
 */
final class OperationsTest extends ClientTestCase
{
    /**
     * @return iterable<string, array{0: \Closure(AgilisClient): mixed, 1: string, 2: string, 3: array<string, string>}>
     */
    public static function simpleOperations(): iterable
    {
        yield 'categories.list' => [fn(AgilisClient $c) => $c->categories->list(), 'GET', '/categories', []];
        yield 'interests.list' => [fn(AgilisClient $c) => $c->interests->list(), 'GET', '/interests', []];
        yield 'offers.list' => [fn(AgilisClient $c) => $c->offers->list(['limit' => 5, 'offer_status' => 'active']), 'GET', '/offers', ['limit' => '5', 'offer_status' => 'active', 'environment' => 'test']];
        yield 'offers.get' => [fn(AgilisClient $c) => $c->offers->get(45), 'GET', '/offers/45', []];
        yield 'offers.pause' => [fn(AgilisClient $c) => $c->offers->pause(45), 'POST', '/offers/45/pause', []];
        yield 'offers.resume' => [fn(AgilisClient $c) => $c->offers->resume(45), 'POST', '/offers/45/resume', []];
        yield 'offers.analytics' => [fn(AgilisClient $c) => $c->offers->analytics(45, ['interval' => '7d']), 'GET', '/offers/45/analytics', ['interval' => '7d']];
        yield 'offers.delete' => [fn(AgilisClient $c) => $c->offers->delete(45), 'DELETE', '/offers/45', []];
        yield 'offers.delete dryRun' => [fn(AgilisClient $c) => $c->offers->delete(45, dryRun: true), 'DELETE', '/offers/45', ['dry_run' => 'true']];
        yield 'eventCategories.list' => [fn(AgilisClient $c) => $c->eventCategories->list(), 'GET', '/event-categories', []];
        yield 'eventCurrencies.list' => [fn(AgilisClient $c) => $c->eventCurrencies->list(), 'GET', '/event-currencies', []];
        yield 'eventConfig.get' => [fn(AgilisClient $c) => $c->eventConfig->get(), 'GET', '/event-config', []];
        yield 'balance.addTestFunds' => [fn(AgilisClient $c) => $c->balance->addTestFunds(), 'POST', '/balance/test-funds', []];
        yield 'events.list' => [fn(AgilisClient $c) => $c->events->list(['event_status' => 'upcoming', 'owner_user_id' => 41]), 'GET', '/events', ['event_status' => 'upcoming', 'owner_user_id' => '41', 'environment' => 'test']];
        yield 'events.get' => [fn(AgilisClient $c) => $c->events->get(3104), 'GET', '/events/3104', []];
        yield 'events.cancel' => [fn(AgilisClient $c) => $c->events->cancel(3104), 'POST', '/events/3104/cancel', []];
        yield 'events.cancel dryRun' => [fn(AgilisClient $c) => $c->events->cancel(3104, dryRun: true), 'POST', '/events/3104/cancel', ['dry_run' => 'true']];
        yield 'events.delete' => [fn(AgilisClient $c) => $c->events->delete(3104), 'DELETE', '/events/3104', []];
        yield 'events.delete dryRun' => [fn(AgilisClient $c) => $c->events->delete(3104, dryRun: true), 'DELETE', '/events/3104', ['dry_run' => 'true']];
        yield 'events.analytics' => [fn(AgilisClient $c) => $c->events->analytics(3104, ['interval' => 'all']), 'GET', '/events/3104/analytics', ['interval' => 'all']];
        yield 'webhookEndpoints.list' => [fn(AgilisClient $c) => $c->webhookEndpoints->list(), 'GET', '/webhook-endpoints', []];
        yield 'webhookEndpoints.get' => [fn(AgilisClient $c) => $c->webhookEndpoints->get('we_01ABC'), 'GET', '/webhook-endpoints/we_01ABC', []];
        yield 'webhookEndpoints.delete' => [fn(AgilisClient $c) => $c->webhookEndpoints->delete('we_01ABC'), 'DELETE', '/webhook-endpoints/we_01ABC', []];
        yield 'webhookEvents.list' => [fn(AgilisClient $c) => $c->webhookEvents->list(['type' => 'offer.started', 'delivery_success' => false, 'limit' => 20]), 'GET', '/webhook-events', ['type' => 'offer.started', 'delivery_success' => 'false', 'limit' => '20']];
        yield 'webhookEvents.get' => [fn(AgilisClient $c) => $c->webhookEvents->get('whevt_01XYZ'), 'GET', '/webhook-events/whevt_01XYZ', []];
    }

    /**
     * @param \Closure(AgilisClient): mixed $call
     * @param array<string, string>         $query
     */
    #[DataProvider('simpleOperations')]
    public function testOperation(\Closure $call, string $method, string $path, array $query): void
    {
        $call($this->client());

        $request = $this->http->last();
        self::assertSame($method, $request->getMethod());
        self::assertSame('ads.agilis.dating', $request->getUri()->getHost());
        self::assertSame('https', $request->getUri()->getScheme());
        self::assertSame($path, $request->getUri()->getPath());
        self::assertEquals($query, self::query($request));
        self::assertSame('', (string) $request->getBody());
        self::assertFalse($request->hasHeader('Idempotency-Key'));
        self::assertSame(self::TEST_KEY, $request->getHeaderLine('x-api-key'));
        self::assertCount(1, $this->http->requests);
    }

    public function testListUsesTheCallersEnvironment(): void
    {
        $this->client()->offers->list(['environment' => 'TEST']);

        self::assertSame(['environment' => 'TEST'], self::query($this->http->last()));
    }

    public function testListsUseTheLiveModeOfALiveKey(): void
    {
        $client = $this->client(self::LIVE_KEY);
        $client->offers->list();
        $client->events->list();

        self::assertSame('/offers', $this->http->requests[0]->getUri()->getPath());
        self::assertSame('environment=live', $this->http->requests[0]->getUri()->getQuery());
        self::assertSame('/events', $this->http->requests[1]->getUri()->getPath());
        self::assertSame('environment=live', $this->http->requests[1]->getUri()->getQuery());
    }

    public function testEstimatePriceSendsJson(): void
    {
        $this->client()->offers->estimatePrice([
            'start_datetime' => new \DateTimeImmutable('2027-07-10 09:00:00', new \DateTimeZone('Europe/London')),
            'end_datetime' => '2027-07-12T20:30:00Z',
            'location' => [51.5074, -0.1278],
            'radius' => 10,
            'gender' => ['Male', 'Female'],
            'interests' => [3, 7],
        ]);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/offers/price-estimate', $request->getUri()->getPath());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame([
            'start_datetime' => '2027-07-10T08:00:00Z',
            'end_datetime' => '2027-07-12T20:30:00Z',
            'location' => [51.5074, -0.1278],
            'radius' => 10,
            'gender' => ['Male', 'Female'],
            'interests' => [3, 7],
            'environment' => 'TEST',
        ], self::jsonBody($request));
        self::assertFalse($request->hasHeader('Idempotency-Key'));
    }

    public function testCreateOfferSendsMultipartWithTheImage(): void
    {
        $this->client()->offers->create([
            'category_id' => 1,
            'title' => '20% off summer sale',
            'description' => 'Discount valid through July',
            'push_notification_title' => '20% off this summer',
            'push_notification_message' => 'Show this at the till.',
            'button_preset' => 'book_now',
            'url' => 'https://example.com/offer',
            'image' => Upload::fromBytes('PNGDATA', 'offer.png'),
            'location' => [51.5074, -0.1278],
            'radius' => 10,
            'gender' => ['Male', 'Female'],
            'interests' => [3, 7],
            'start_datetime' => '2027-07-10T08:00:00Z',
            'expiry_datetime' => '2027-07-12T20:30:00Z',
            'payment_method' => 'B',
        ], idempotencyKey: 'my-key-1');

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/offers', $request->getUri()->getPath());
        self::assertSame('', $request->getUri()->getQuery());
        self::assertSame('my-key-1', $request->getHeaderLine('Idempotency-Key'));

        self::assertSame([
            'category_id' => ['1'],
            'title' => ['20% off summer sale'],
            'description' => ['Discount valid through July'],
            'push_notification_title' => ['20% off this summer'],
            'push_notification_message' => ['Show this at the till.'],
            'button_preset' => ['book_now'],
            'url' => ['https://example.com/offer'],
            'location[]' => ['51.5074', '-0.1278'],
            'radius' => ['10'],
            'gender[]' => ['Male', 'Female'],
            'interests[]' => ['3', '7'],
            'start_datetime' => ['2027-07-10T08:00:00Z'],
            'expiry_datetime' => ['2027-07-12T20:30:00Z'],
            'payment_method' => ['B'],
            'environment' => ['TEST'],
        ], self::fields($request));

        $files = array_values(array_filter(self::parts($request), fn(array $p): bool => $p['filename'] !== null));
        self::assertCount(1, $files);
        self::assertSame(['name' => 'image', 'filename' => 'offer.png', 'type' => 'image/png', 'value' => 'PNGDATA'], $files[0]);
    }

    public function testCreateOfferGeneratesAUuidIdempotencyKey(): void
    {
        $client = $this->client();
        $client->offers->create(self::offerParams());
        $first = $this->http->last()->getHeaderLine('Idempotency-Key');
        $client->offers->create(self::offerParams());
        $second = $this->http->last()->getHeaderLine('Idempotency-Key');

        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $first);
        self::assertNotSame($first, $second, 'each call gets its own key');
    }

    public function testCreateOfferDryRun(): void
    {
        $this->client()->offers->create(self::offerParams(), dryRun: true);

        $request = $this->http->last();
        self::assertSame(['dry_run' => 'true'], self::query($request));
        self::assertTrue($request->hasHeader('Idempotency-Key'));
    }

    public function testPreviewEventSendsMultipartWithCrop(): void
    {
        $this->client()->events->preview([
            'title' => 'Beginners Cuban Salsa',
            'image' => Upload::fromBytes('JPEGDATA', 'salsa.JPG'),
            'crop' => ['x' => 0, 'y' => 120, 'w' => 1920],
        ]);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/events/preview', $request->getUri()->getPath());
        self::assertFalse($request->hasHeader('Idempotency-Key'));
        self::assertSame([
            'title' => ['Beginners Cuban Salsa'],
            'crop[x]' => ['0'],
            'crop[y]' => ['120'],
            'crop[w]' => ['1920'],
            'environment' => ['TEST'],
        ], self::fields($request));
        $parts = self::parts($request);
        self::assertSame('image', $parts[1]['name']);
        self::assertSame('salsa.JPG', $parts[1]['filename']);
        self::assertSame('image/jpeg', $parts[1]['type']);
    }

    public function testPublishEvent(): void
    {
        $this->client(self::LIVE_KEY)->events->publish(self::eventParams(), idempotencyKey: 'evt-key', dryRun: true);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/events', $request->getUri()->getPath());
        self::assertSame(['dry_run' => 'true'], self::query($request));
        self::assertSame('evt-key', $request->getHeaderLine('Idempotency-Key'));
        $fields = self::fields($request);
        self::assertSame(['51.5133', '-0.13'], $fields['location[]']);
        self::assertSame(['12'], $fields['price_min']);
        self::assertSame(['12.5'], $fields['price_max']);
        self::assertSame(['B'], $fields['payment_method']);
        self::assertSame(['LIVE'], $fields['environment']);
        self::assertSame(['2027-10-16T18:30:00Z'], $fields['starts_at']);
    }

    public function testEditEventWithoutAFileIsAMultipartPostWithTheOverrideHeader(): void
    {
        $this->client()->events->edit(3104, [
            'title' => 'Thursday Comedy Club',
            'location' => [51.5, -0.12],
            'crop' => ['x' => 10, 'y' => 20, 'w' => 1280],
        ]);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/events/3104', $request->getUri()->getPath());
        self::assertSame('PATCH', $request->getHeaderLine('X-HTTP-Method-Override'));
        self::assertStringStartsWith('multipart/form-data; boundary=', $request->getHeaderLine('Content-Type'));
        self::assertSame([
            'title' => ['Thursday Comedy Club'],
            'location[]' => ['51.5', '-0.12'],
            'crop[x]' => ['10'],
            'crop[y]' => ['20'],
            'crop[w]' => ['1280'],
        ], self::fields($request));
        self::assertSame([], array_filter(self::parts($request), fn(array $p): bool => $p['filename'] !== null), 'no file part');
    }

    public function testEditEventWithAFileIsAPostWithTheOverrideHeader(): void
    {
        $this->client()->events->edit(3104, [
            'title' => 'Thursday Comedy Club',
            'image' => Upload::fromBytes('JPEGDATA', 'new.jpeg'),
        ]);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/events/3104', $request->getUri()->getPath());
        self::assertSame('PATCH', $request->getHeaderLine('X-HTTP-Method-Override'));
        self::assertSame(['title' => ['Thursday Comedy Club']], self::fields($request));
        self::assertSame('new.jpeg', self::parts($request)[1]['filename']);
    }

    public function testRescheduleEvent(): void
    {
        $this->client()->events->reschedule(3104, ['starts_at' => '2027-10-23T18:30:00Z', 'ends_at' => '2027-10-23T23:00:00Z']);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/events/3104/reschedule', $request->getUri()->getPath());
        self::assertSame(['starts_at' => '2027-10-23T18:30:00Z', 'ends_at' => '2027-10-23T23:00:00Z'], self::jsonBody($request));
    }

    public function testCreateWebhookEndpoint(): void
    {
        $this->client()->webhookEndpoints->create([
            'url' => 'https://example.com/hooks/agilis',
            'enabled_events' => ['offer.started', 'event.published'],
            'description' => 'Main',
        ]);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/webhook-endpoints', $request->getUri()->getPath());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame([
            'url' => 'https://example.com/hooks/agilis',
            'enabled_events' => ['offer.started', 'event.published'],
            'description' => 'Main',
        ], self::jsonBody($request));
    }

    public function testUpdateWebhookEndpoint(): void
    {
        $this->client()->webhookEndpoints->update('we_01ABC', ['status' => 'disabled']);

        $request = $this->http->last();
        self::assertSame('PATCH', $request->getMethod());
        self::assertSame('/webhook-endpoints/we_01ABC', $request->getUri()->getPath());
        self::assertSame(['status' => 'disabled'], self::jsonBody($request));
    }

    public function testRollWebhookSecret(): void
    {
        $this->client()->webhookEndpoints->rollSecret('we_01ABC', ['expires_in' => '24h']);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/webhook-endpoints/we_01ABC/roll-secret', $request->getUri()->getPath());
        self::assertSame(['expires_in' => '24h'], self::jsonBody($request));
    }

    public function testSendTestWebhookWithNoParametersSendsAnEmptyObject(): void
    {
        $this->client()->webhookEndpoints->sendTest('we_01ABC');

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/webhook-endpoints/we_01ABC/test', $request->getUri()->getPath());
        self::assertSame('{}', (string) $request->getBody());
    }

    public function testResendWebhookEvent(): void
    {
        $this->client()->webhookEvents->resend('whevt_01XYZ', ['endpoint_id' => 'we_01ABC']);

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/webhook-events/whevt_01XYZ/resend', $request->getUri()->getPath());
        self::assertSame(['endpoint_id' => 'we_01ABC'], self::jsonBody($request));
    }

    public function testPathParametersAreEncoded(): void
    {
        $this->client()->webhookEndpoints->get('we/../x y');

        self::assertSame('/webhook-endpoints/we%2F..%2Fx%20y', $this->http->last()->getUri()->getPath());
    }

    /**
     * @return array{category_id: int, title: string, description: string, push_notification_title: string, push_notification_message: string, url: string, image: Upload, location: array{0: float, 1: float}, radius: int, start_datetime: string, expiry_datetime: string, payment_method: 'B'}
     */
    private static function offerParams(): array
    {
        return [
            'category_id' => 1,
            'title' => 'Offer',
            'description' => 'Description',
            'push_notification_title' => 'Title here',
            'push_notification_message' => 'Message here',
            'url' => 'https://example.com',
            'image' => Upload::fromBytes('PNG', 'a.png'),
            'location' => [51.5, -0.1],
            'radius' => 10,
            'start_datetime' => '2027-07-10T08:00:00Z',
            'expiry_datetime' => '2027-07-12T20:30:00Z',
            'payment_method' => 'B',
        ];
    }

    /**
     * @return array{title: string, description: string, venue_name: string, address: string, city: string, country_code: string, location: array{0: float, 1: float}, starts_at: \DateTimeImmutable, ends_at: string, url: string, price_min: int, price_max: float, currency: string, image: Upload}
     */
    private static function eventParams(): array
    {
        return [
            'title' => 'Beginners Cuban Salsa',
            'description' => 'Drop-in class.',
            'venue_name' => 'Bar Salsa',
            'address' => '96 Charing Cross Road',
            'city' => 'London',
            'country_code' => 'GB',
            'location' => [51.5133, -0.13],
            'starts_at' => new \DateTimeImmutable('2027-10-16T18:30:00Z'),
            'ends_at' => '2027-10-16T23:00:00Z',
            'url' => 'https://example.com/classes',
            'price_min' => 12,
            'price_max' => 12.5,
            'currency' => 'GBP',
            'image' => Upload::fromBytes('JPEG', 'salsa.jpg'),
        ];
    }

    public function testGetOfferReturnsTheOffer(): void
    {
        $this->http->queueJson([
            'offer_id' => 45,
            'title' => '20% off summer sale',
            'category' => 'Retail',
            'advertised_name' => null,
            'gender' => ['Male', 'Female'],
            'interests' => [['interest_id' => 3, 'interest_name' => 'Cooking']],
            'offer_status' => 'Active',
            'status' => 'enabled',
        ]);

        $result = $this->client()->offers->get(45);

        self::assertSame(200, $result->statusCode);
        self::assertSame(45, $result['offer_id']);
        self::assertSame('Active', $result['offer_status']);
        self::assertNull($result['advertised_name']);
    }

    public function testGetOfferNotFound(): void
    {
        $this->http->queue(MockHttpClient::json(['return_code' => 'E1', 'message' => 'Offer not found'], 404));

        try {
            $this->client(maxRetries: 0)->offers->get(99999);
            self::fail('expected a NotFoundException');
        } catch (NotFoundException $e) {
            self::assertSame(404, $e->httpStatus);
            self::assertSame('E1', $e->returnCode);
        }
    }

    public function testAddTestFunds(): void
    {
        $this->http->queueJson([
            'return_code' => 'S1',
            'amount_added' => 100,
            'currency' => 'GBP',
            'balance' => 2391.22,
            'organisation_balance' => 2391.22,
            'message' => 'Test funds added. Nothing was charged.',
        ]);

        $result = $this->client()->balance->addTestFunds();

        $request = $this->http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/balance/test-funds', $request->getUri()->getPath());
        self::assertSame('', $request->getUri()->getQuery());
        self::assertSame('', (string) $request->getBody());
        self::assertFalse($request->hasHeader('Idempotency-Key'));
        self::assertSame(self::TEST_KEY, $request->getHeaderLine('x-api-key'));
        self::assertSame(200, $result->statusCode);
        self::assertSame('S1', $result->returnCode());
        self::assertSame(100, $result['amount_added']);
        self::assertSame('GBP', $result['currency']);
        self::assertSame(2391.22, $result['balance']);
        self::assertSame(2391.22, $result['organisation_balance']);
        self::assertSame('Test funds added. Nothing was charged.', $result['message']);
    }

    public function testAddTestFundsWithALiveKeyIsAPermissionError(): void
    {
        $message = 'Test funds can only be added with a Test key. Live balances are topped up in the Ad Portal.';
        $this->http->queue(MockHttpClient::json(['return_code' => 'E1', 'message' => $message], 403));

        try {
            $this->client(self::LIVE_KEY)->balance->addTestFunds();
            self::fail('expected a PermissionException');
        } catch (PermissionException $e) {
            self::assertSame(403, $e->httpStatus);
            self::assertSame('E1', $e->returnCode);
            self::assertSame($message, $e->getMessage());
        }

        self::assertCount(1, $this->http->requests);
        self::assertSame('POST', $this->http->last()->getMethod());
        self::assertSame('/balance/test-funds', $this->http->last()->getUri()->getPath());
    }

    public function testOfferAnalyticsByDayAndDemographics(): void
    {
        $groups = [];
        foreach (['18-24', '25-34', '35-44', '45-54', '55-64', '65+'] as $age) {
            foreach (['Female', 'Male', 'Non-binary'] as $gender) {
                $groups[] = ['age_group' => $age, 'gender' => $gender, 'count' => 0, 'hidden' => false];
            }
        }
        $views = $groups;
        $views[3] = ['age_group' => '25-34', 'gender' => 'Female', 'count' => 12, 'hidden' => false];
        $views[4] = ['age_group' => '25-34', 'gender' => 'Male', 'count' => null, 'hidden' => true];
        $genders = static fn(int $female) => [
            ['gender' => 'Female', 'count' => $female],
            ['gender' => 'Male', 'count' => 0],
            ['gender' => 'Non-binary', 'count' => 0],
        ];

        $this->http->queueJson([
            'offer_id' => 45,
            'interval' => '7d',
            'start_datetime' => '2027-07-10T08:00:00Z',
            'end_datetime' => '2027-07-12T20:30:00Z',
            'status' => 'Active',
            'metrics' => ['views' => 20, 'clicks' => 0],
            'time_zone' => 'Europe/London',
            'by_day' => [
                ['date' => '2027-07-10', 'views' => 8, 'clicks' => 0],
                ['date' => '2027-07-11', 'views' => 12, 'clicks' => 0],
            ],
            'demographics' => [
                'min_group_size' => 5,
                'views' => ['total' => 12, 'has_hidden_groups' => true, 'by_gender' => $genders(12), 'groups' => $views],
                'clicks' => ['total' => 0, 'has_hidden_groups' => false, 'by_gender' => $genders(0), 'groups' => $groups],
            ],
        ]);

        $result = $this->client()->offers->analytics(45, ['interval' => '7d']);

        $metrics = $result['metrics'];
        self::assertIsArray($metrics);
        self::assertSame(20, $metrics['views']);
        self::assertSame('Europe/London', $result['time_zone']);

        $byDay = $result['by_day'];
        self::assertIsList($byDay);
        self::assertCount(2, $byDay);
        self::assertSame(['date' => '2027-07-11', 'views' => 12, 'clicks' => 0], $byDay[1]);

        $demographics = $result['demographics'];
        self::assertIsArray($demographics);
        self::assertSame(5, $demographics['min_group_size']);
        $viewSplit = $demographics['views'];
        self::assertIsArray($viewSplit);
        self::assertTrue($viewSplit['has_hidden_groups']);
        $viewGroups = $viewSplit['groups'];
        self::assertIsList($viewGroups);
        self::assertCount(18, $viewGroups);
        self::assertSame(['age_group' => '25-34', 'gender' => 'Male', 'count' => null, 'hidden' => true], $viewGroups[4]);
        self::assertSame(['age_group' => '25-34', 'gender' => 'Female', 'count' => 12, 'hidden' => false], $viewGroups[3]);
    }
}
