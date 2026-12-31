<?php

declare(strict_types=1);

namespace Horde\Horde\Test\Unit\Config;

use DOMDocument;
use DOMXPath;
use Horde\Core\Config\Driver\DriverRepository;
use Horde\Core\Config\Driver\Auth\SqlAuthDriver;
use Horde\Core\Config\Driver\SessionHandler\SessionHandlerDriverMeta;
use Horde\Core\Config\Driver\Sql\PostgreSQLDriver;
use Horde\Core\Config\Metadata\FieldType;
use Horde\Core\Factory\ServiceTypeRegistryFactory;
use Horde\Horde\Config\HordeConfigSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HordeConfigSchema::class)]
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

    public function testServiceTypeRegistryFactoryMatchesXml(): void
    {
        $schema = new HordeConfigSchema(new DriverRepository());
        $field = $schema->getField('service_types.registry_factory');
        $this->assertNotNull($field);
        $this->assertSame(FieldType::TEXT, $field->type);
        $this->assertFalse($field->required);
        $this->assertSame(ServiceTypeRegistryFactory::class, $field->default);
        $this->assertTrue($field->validate('')->isValid());
        $this->assertSame(ServiceTypeRegistryFactory::class, $schema->getDefaultConfig()['service_types']['registry_factory']);

        $xml = new DOMDocument();
        $this->assertTrue($xml->load(dirname(__DIR__, 3) . '/config/conf.xml'));
        $nodes = (new DOMXPath($xml))->query('//configsection[@name="service_types"]/configstring[@name="registry_factory"]');
        $this->assertCount(1, $nodes);
        $node = $nodes->item(0);
        $this->assertSame('false', $node->getAttribute('required'));
        $this->assertSame($field->description, $node->getAttribute('desc'));
        $this->assertSame($field->default, $node->textContent);
    }

    public function testAuthenticationAndSessionAliasesMatchXml(): void
    {
        $xml = new DOMDocument();
        self::assertTrue($xml->load(dirname(__DIR__, 3) . '/config/conf.xml'));
        $xpath = new DOMXPath($xml);
        $node = $xpath->query('//configsection[@name="auth"]/configswitch[@name="driver"]/case[@name="sql"]/configsection[@name="params"]/configenum[@name="encryption"]/values/value[@aliases="bcrypt"]')->item(0);
        self::assertNotNull($node);

        $fields = (new SqlAuthDriver())->getFields();
        $encryption = array_values(array_filter($fields, static fn($field) => $field->name === 'encryption'))[0];
        self::assertSame($node->textContent, $encryption->normalizeValue('bcrypt'));
        $options = $xpath->query('//configsection[@name="auth"]/configswitch[@name="driver"]/case[@name="sql"]/configsection[@name="params"]/configenum[@name="encryption"]/values/value');
        self::assertSame(array_keys($encryption->options), array_map(
            static fn($value) => $value->textContent,
            iterator_to_array($options)
        ));
        foreach (['sha1', 'sha256', 'ssha256'] as $option) {
            self::assertTrue($encryption->validate($option)->isValid());
            self::assertSame(1, $xpath->query('//configsection[@name="auth"]/configswitch[@name="driver"]/case[@name="sql"]/configsection[@name="params"]/configenum[@name="encryption"]/values/value[text()="' . $option . '"]')->length);
        }

        $session = (new SessionHandlerDriverMeta(new DriverRepository()))->getFields()[0];
        foreach ($session->aliases as $alias => $canonical) {
            $query = '//configsection[@name="sessionhandler"]/configswitch[@name="type"]/case[@name="' . $canonical . '" and @aliases="' . $alias . '"]';
            self::assertSame(1, $xpath->query($query)->length);
        }
    }
}
