<?php

declare(strict_types=1);

namespace Horde\Horde\Test\Unit\Service\Health;

use Horde\Db\Adapter as ModernAdapter;
use Horde\Horde\HordeConfig;
use Horde\Horde\Service\Health\HealthCheckService;
use Horde\Injector\Injector;
use Horde_Db_Adapter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HealthCheckService::class)]
final class HealthCheckServiceTest extends TestCase
{
    public function testDatabaseChecksLegacyAndModernAdapters(): void
    {
        $legacy = $this->createMock(Horde_Db_Adapter::class);
        $legacy->expects(self::once())
            ->method('selectValue')
            ->with('SELECT 1')
            ->willReturn(1);

        $modern = $this->createMock(ModernAdapter::class);
        $modern->expects(self::once())
            ->method('selectValue')
            ->with('SELECT 1')
            ->willReturn(1);

        $injector = $this->createMock(Injector::class);
        $injector->method('getInstance')->willReturnMap([
            [Horde_Db_Adapter::class, $legacy],
            [ModernAdapter::class, $modern],
        ]);

        $service = new HealthCheckService(
            $injector,
            new HordeConfig(['sql' => ['phptype' => 'mysqli']])
        );

        $result = $service->checkDatabase();

        self::assertSame('ok', $result['status']);
        self::assertSame('Database connection successful', $result['message']);
        self::assertSame('ok', $result['details']['adapters']['legacy']['status']);
        self::assertSame('ok', $result['details']['adapters']['modern']['status']);
    }

    public function testDatabaseReportsWhichAdapterFailed(): void
    {
        $legacy = $this->createMock(Horde_Db_Adapter::class);
        $legacy->expects(self::once())
            ->method('selectValue')
            ->with('SELECT 1')
            ->willThrowException(new \RuntimeException('legacy query failed'));

        $modern = $this->createMock(ModernAdapter::class);
        $modern->expects(self::once())
            ->method('selectValue')
            ->with('SELECT 1')
            ->willReturn(1);

        $injector = $this->createMock(Injector::class);
        $injector->method('getInstance')->willReturnMap([
            [Horde_Db_Adapter::class, $legacy],
            [ModernAdapter::class, $modern],
        ]);

        $service = new HealthCheckService(
            $injector,
            new HordeConfig(['sql' => ['phptype' => 'mysqli']])
        );

        $result = $service->checkDatabase();

        self::assertSame('error', $result['status']);
        self::assertStringContainsString('legacy: legacy query failed', $result['message']);
        self::assertSame('error', $result['details']['adapters']['legacy']['status']);
        self::assertSame('ok', $result['details']['adapters']['modern']['status']);
    }

    public function testCacheReportsUnconfiguredDriver(): void
    {
        $injector = $this->createMock(Injector::class);
        $injector->expects(self::never())->method('get');

        $service = new HealthCheckService(
            $injector,
            new HordeConfig(['cache' => ['driver' => 'none']])
        );

        $result = $service->checkCache();

        self::assertSame('not_configured', $result['status']);
        self::assertSame('Cache is not configured', $result['message']);
        self::assertFalse($result['details']['configured']);
    }

    public function testJwtReportsDisabledAsUnconfigured(): void
    {
        $service = new HealthCheckService(
            $this->createMock(Injector::class),
            new HordeConfig(['auth' => ['jwt' => ['enabled' => false]]])
        );

        $result = $service->checkJwt();

        self::assertSame('not_configured', $result['status']);
        self::assertSame('JWT authentication is not configured', $result['message']);
        self::assertFalse($result['details']['configured']);
    }
}
