<?php

declare(strict_types=1);

use SharpAPI\InvoiceManager\Jobs\ParseAndStoreInvoiceJob;

it('sets a timeout above the SharpAPI polling wait and a single try by default', function () {
    config()->set('sharpapi-invoice-parser.api_job_status_polling_wait', 180);

    $job = new ParseAndStoreInvoiceJob('/tmp/invoice.pdf');

    expect($job->timeout)->toBe(240)
        ->and($job->timeout)->toBeGreaterThan(180)
        ->and($job->tries)->toBe(1)
        ->and($job->backoff)->toBe(60)
        ->and($job->failOnTimeout)->toBeTrue();
});

it('derives the default timeout from the configured polling wait', function () {
    config()->set('sharpapi-invoice-parser.api_job_status_polling_wait', 300);

    expect((new ParseAndStoreInvoiceJob('/tmp/invoice.pdf'))->timeout)->toBe(360);
});

it('honours queue.timeout and queue.tries overrides', function () {
    config()->set('sharpapi-invoice-manager.queue.timeout', '900');
    config()->set('sharpapi-invoice-manager.queue.tries', '2');

    $job = new ParseAndStoreInvoiceJob('/tmp/invoice.pdf');

    expect($job->timeout)->toBe(900)
        ->and($job->tries)->toBe(2);
});

it('writes the timeout and tries into the queued payload', function () {
    config()->set('sharpapi-invoice-manager.queue.timeout', 500);

    $queue = app('queue')->connection('sync');
    $createPayload = fn (object $job) => $this->createPayload($job, 'default');
    $payload = json_decode(
        Closure::bind($createPayload, $queue, $queue::class)(new ParseAndStoreInvoiceJob('/tmp/invoice.pdf')),
        true
    );

    expect($payload['timeout'])->toBe(500)
        ->and($payload['maxTries'])->toBe(1)
        ->and($payload['backoff'])->toBe('60')
        ->and($payload['failOnTimeout'])->toBeTrue();
});
