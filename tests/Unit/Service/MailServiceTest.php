<?php declare(strict_types=1);
/**
 * @link      https://github.com/monarc-project for the canonical source repository
 * @copyright Copyright (c) 2016-2026 Luxembourg House of Cybersecurity LHC.lu - Licensed under GNU Affero GPL v3
 * @license   MONARC is licensed under GNU Affero General Public License version 3
 */

namespace Monarc\Core\Tests\Unit\Service;

use Monarc\Core\Service\ConfigService;
use Monarc\Core\Service\MailService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\AbstractStream;

/** @coversNothing */
class MailServiceTest extends TestCase
{
    public function testDefaultLocalRelayDoesNotAttemptStartTls(): void
    {
        $transport = $this->transport([]);
        self::assertSame('localhost', $transport->getStream()->getHost());
        self::assertSame(25, $transport->getStream()->getPort());
        $stream = $this->useRelayStream($transport);

        $transport->start();
        $transport->stop();
        self::assertStringStartsWith('HELO ', $stream->commands[0]);
        self::assertNotContains("STARTTLS\r\n", $stream->commands);
    }

    public function testExplicitSmtpStillAttemptsAdvertisedStartTls(): void
    {
        $transport = $this->transport(['host' => 'smtp.example.org', 'port' => 587]);
        $this->useRelayStream($transport);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Fixture TLS handshake failed');
        $transport->start();
    }

    public function testExplicitSmtpsRetainsEncryptionAndCredentials(): void
    {
        $transport = $this->transport([
            'host' => 'smtp.example.org',
            'port' => 465,
            'connection_config' => [
                'ssl' => 'ssl',
                'username' => 'fixture@example.org',
                'password' => 'fixture:p@ss/word',
            ],
        ]);

        self::assertTrue($transport->getStream()->isTLS());
        self::assertSame('smtp.example.org', $transport->getStream()->getHost());
        self::assertSame(465, $transport->getStream()->getPort());
        self::assertSame('fixture@example.org', $transport->getUsername());
        self::assertSame('fixture:p@ss/word', $transport->getPassword());
    }

    private function transport(array $smtpOptions): SmtpTransport
    {
        $service = new MailService(new ConfigService(['smtpOptions' => $smtpOptions]));

        return (new \ReflectionMethod(MailService::class, 'createTransport'))->invoke($service);
    }

    private function useRelayStream(SmtpTransport $transport): AbstractStream
    {
        $stream = new class extends AbstractStream {
            public array $commands = [];

            private array $responses = ["220 relay.example ESMTP\r\n"];

            public function initialize(): void
            {
            }

            public function write(string $bytes, bool $debug = true): void
            {
                $this->commands[] = $bytes;
                $this->responses = match (true) {
                    str_starts_with($bytes, 'QUIT') => ["221 Bye\r\n"],
                    str_starts_with($bytes, 'STARTTLS') => ["220 Ready for TLS\r\n"],
                    default => ["250-relay.example\r\n", "250 STARTTLS\r\n"],
                };
            }

            public function readLine(): string
            {
                return array_shift($this->responses) ?? '';
            }

            public function isTLS(): bool
            {
                return false;
            }

            public function startTLS(): bool
            {
                throw new TransportException('Fixture TLS handshake failed');
            }

            protected function getReadConnectionDescription(): string
            {
                return 'fixture relay';
            }
        };
        (new \ReflectionProperty(SmtpTransport::class, 'stream'))->setValue($transport, $stream);

        return $stream;
    }
}
