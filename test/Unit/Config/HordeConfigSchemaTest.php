<?php

declare(strict_types=1);

namespace Horde\Horde\Test\Unit\Config;

use DOMDocument;
use DOMXPath;
use Horde\Core\Config\Driver\DriverRepository;
use Horde\Core\Config\Driver\Auth\SqlAuthDriver;
use Horde\Core\Config\Driver\SessionHandler\SessionHandlerDriverMeta;
use Horde\Core\Config\Driver\Sql\PostgreSQLDriver;
use Horde\Core\Config\Legacy\LegacyXmlSchemaImporter;
use Horde\Core\Config\Metadata\FieldType;
use Horde\Core\Factory\DriverRepositoryFactory;
use Horde\Core\Factory\ServiceTypeRegistryFactory;
use Horde\Injector\Injector;
use Horde\Injector\TopLevel;
use Horde\PhpConfigFile\Formatter\ClassicHordeFormatter;
use Horde\PhpConfigFile\LiteralCode;
use Horde\PhpConfigFile\Schema\ConfigSchema;
use Horde\Horde\Config\HordeConfigSchema;
use Horde\Horde\Config\HordeLegacyXmlSpecialFieldResolver;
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
        $this->assertSame('Service type registry factory class.', $node->getAttribute('desc'));
        $this->assertStringStartsWith($node->getAttribute('desc'), $field->description);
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

    private function repositoryWithAllDrivers(): DriverRepository
    {
        return (new DriverRepositoryFactory(new Injector(new TopLevel())))->create();
    }

    public function testLegacyFieldsAreAvailableAlongsideTheDriverSchema(): void
    {
        $schema = new HordeConfigSchema($this->repositoryWithAllDrivers());

        $this->assertNotNull($schema->getField('testdisable'));
        $this->assertNull($schema->getSection('general'));
        $this->assertNotNull($schema->getField('portal.fixed_blocks'));
        $this->assertNotNull($schema->getField('maps.driver.providers'));
        $this->assertNotNull($schema->getField('user.verify_from_addr'));
        $this->assertNotNull($schema->getField('activesync.enabled'));

        $application = $schema->getField('auth.driver.params.app');
        $this->assertNotNull($application);
        $this->assertSame('configspecial:horde:apps', $application->optionsSource);
    }

    public function testEmptyAndUnsetLegacySwitchValuesAreDistinct(): void
    {
        $schema = new HordeConfigSchema(new DriverRepository());

        foreach (['cache.use_memorycache', 'spell.driver'] as $path) {
            $field = $schema->getField($path);
            self::assertNotNull($field);
            self::assertArrayHasKey('', $field->options);
            self::assertTrue($field->allowUnset);
            self::assertTrue($field->validate('')->isValid());
            self::assertTrue($field->validate(null)->isValid());
        }
        self::assertSame('', $schema->getField('spell.driver')?->default);
    }

    public function testLegacyPhpDefaultsAreGeneratedAsPhpExpressions(): void
    {
        $schema = new HordeConfigSchema(new DriverRepository());
        $default = $schema->getDefaultConfig()['debug_level'];

        self::assertInstanceOf(LiteralCode::class, $default);
        self::assertSame(
            "\$conf['debug_level'] = E_ALL & ~E_NOTICE;\n",
            (new ClassicHordeFormatter())->format(['conf' => ['debug_level' => $default]]),
        );
    }

    public function testImporterPreservesNamelessCasesAsUnsetAndEmptyValues(): void
    {
        $xml = tempnam(sys_get_temp_dir(), 'horde-schema-');
        self::assertNotFalse($xml);
        file_put_contents($xml, <<<'XML'
            <?xml version="1.0"?>
            <configuration>
              <configtab name="test">
                <configsection name="storage">
                  <configswitch name="driver">
                    <case desc="Unset">
                      <configstring name="unset_only" />
                    </case>
                    <case name="" desc="Empty string" />
                    <case name="file" desc="Filesystem" />
                  </configswitch>
                </configsection>
              </configtab>
            </configuration>
            XML);

        try {
            $schema = (new LegacyXmlSchemaImporter())->import($xml, schemaName: 'test');
        } finally {
            unlink($xml);
        }

        $field = $schema->getField('storage.driver');
        self::assertNotNull($field);
        self::assertSame(['' => 'Empty string', 'file' => 'Filesystem'], $field->options);
        self::assertTrue($field->allowUnset);
        self::assertNull($field->default);
        self::assertTrue($field->validate(null)->isValid());
        self::assertTrue($field->validate('')->isValid());
        self::assertNotNull($schema->getField('storage.driver.unset_only'));
        self::assertArrayNotHasKey('driver', $schema->getDefaultConfig()['storage']);
    }

    public function testVfsImportPreservesReferenceAndCaseOverrides(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'horde-schema-');
        self::assertNotFalse($file);
        file_put_contents($file, <<<'XML'
            <configuration>
              <configsection name="storage">
                <configvfs switchname="driverconfig">
                  <case name="File">
                    <configstring name="vfsroot">/srv/files</configstring>
                    <configstring name="prefix">documents</configstring>
                  </case>
                </configvfs>
              </configsection>
            </configuration>
            XML);
        $repository = new DriverRepository();
        $importer = new LegacyXmlSchemaImporter();
        try {
            $schema = $importer->import($file, specialFieldResolver: new HordeLegacyXmlSpecialFieldResolver($repository, $importer));
        } finally {
            unlink($file);
        }

        $field = $schema->getField('storage.driverconfig');
        self::assertSame('horde', $field?->default);
        self::assertArrayHasKey('horde', $field?->options ?? []);
        $params = $field?->conditionalFields?->getFieldsForCase('File')[0];
        self::assertNotNull($params);
        $fields = array_column($params->objectFields, null, 'name');
        self::assertSame('/srv/files', $fields['vfsroot']->default);
        self::assertSame('documents', $fields['prefix']->default);
    }

    public function testEveryLegacyFieldHasARepresentedSchemaPath(): void
    {
        $schema = new HordeConfigSchema($this->repositoryWithAllDrivers());
        $xml = new DOMDocument();
        self::assertTrue($xml->load(dirname(__DIR__, 3) . '/config/conf.xml'));

        foreach ($xml->documentElement->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                $this->assertXmlFieldsAreRepresented($node, $schema, null, []);
            }
        }
    }

    private function assertXmlFieldsAreRepresented(
        \DOMElement $node,
        ConfigSchema $schema,
        ?string $section,
        array $path,
    ): void {
        if ($node->tagName === 'configtab') {
            foreach ($node->childNodes as $child) {
                if ($child instanceof \DOMElement) {
                    $this->assertXmlFieldsAreRepresented($child, $schema, $section, $path);
                }
            }
            return;
        }

        if ($node->tagName === 'configsection') {
            $name = $node->getAttribute('name');
            if ($section === null && $path === []) {
                $section = $name === 'db' ? 'sql' : $name;
                $path = [];
            } else {
                $path[] = $name;
            }
            foreach ($node->childNodes as $child) {
                if ($child instanceof \DOMElement) {
                    $this->assertXmlFieldsAreRepresented($child, $schema, $section, $path);
                }
            }
            return;
        }

        if (in_array($node->tagName, ['configheader', 'configdescription', 'configplaceholder'], true)) {
            return;
        }

        if (in_array($node->tagName, [
            'configstring',
            'configinteger',
            'configboolean',
            'configsecret',
            'configpassword',
            'configenum',
            'configmultienum',
            'configlist',
            'configphp',
            'configswitch',
            'configsql',
            'confignosql',
            'configldap',
            'configldapuser',
            'configvfs',
        ], true)) {
            $fieldName = $node->getAttribute('name')
                ?: $node->getAttribute('switchname')
                ?: ($node->tagName === 'configldapuser' ? 'user' : '');
            self::assertNotSame('', $fieldName, "Missing field name for <{$node->tagName}>.");
            $fieldPath = [...$path, $fieldName];
            $lookup = implode('.', array_filter([$section, ...$fieldPath], static fn($part) => $part !== null));
            self::assertNotNull($schema->getField($lookup), "No schema field for XML path {$lookup}.");

            if (in_array($node->tagName, ['configenum', 'configmultienum', 'configlist'], true)) {
                return;
            }
            $path = $fieldPath;
        }

        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->tagName !== 'values') {
                $this->assertXmlFieldsAreRepresented($child, $schema, $section, $path);
            }
        }
    }
}
