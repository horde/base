<?php

declare(strict_types=1);

namespace Horde\Horde\Test\Unit\Config;

use Horde\Core\Config\Driver\DriverRepository;
use Horde\Core\Config\Driver\Sql\PostgreSQLDriver;
use Horde\Horde\Config\HordeConfigSchema;
use PHPUnit\Framework\TestCase;

class HordeConfigSchemaTest extends TestCase
{
    public function testBaseSchemaContainsComposableSubsystems(): void
    {
        $repository = new DriverRepository();
        $repository->register(new PostgreSQLDriver());
        $schema = new HordeConfigSchema($repository);

        $this->assertNotNull($schema->getSection('sessionhandler'));
        $this->assertNotNull($schema->getField('mailer.type'));
        $this->assertNotNull($schema->getField('token.driver'));
        $this->assertNotNull($schema->getField('vfs.type'));
    }
}
