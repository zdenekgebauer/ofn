<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Entity\ExampleNotice;
use Tests\Support\Entity\Stop;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\RequiredAny;
use ZdenekGebauer\Ofn\Attribute\Type;
use ZdenekGebauer\Ofn\Internal\MetadataReader;

class MetadataReaderTest extends Unit
{
    protected UnitTester $tester;

    public function testChildInheritsTypeAndRequiredProperties(): void
    {
        $metadata = new MetadataReader()->read(ExampleNotice::class);
        $this->tester->assertSame(['Digitální objekt', 'Informace na úřední desce'], $metadata->types);
        $this->tester->assertSame(['iri', 'název', 'vyvěšení', 'relevantní_do'], $metadata->required);
        $this->tester->assertArrayHasKey('popis', $metadata->properties);
        $this->tester->assertArrayHasKey('odbor', $metadata->properties);
    }

    public function testClassWithoutType(): void
    {
        $entity = new class() implements OfnObject {
        };
        $this->tester->expectThrowable(
            new \LogicException('Class ' . $entity::class . ' has no attribute ' . Type::class),
            static function () use ($entity): void {
                new MetadataReader()->read($entity::class);
            },
        );
    }

    public function testMetadataAreKeptInMemory(): void
    {
        $reader = new MetadataReader();
        $this->tester->assertSame($reader->read(Stop::class), $reader->read(Stop::class));
    }

    public function testOverriddenPropertyReplacesParent(): void
    {
        $entity = new #[Type('A')] class() extends Notice {
            #[Property('revize', '^[0-9]+$')]
            public ?string $revision = null;
        };
        $property = new MetadataReader()->read($entity::class)->properties['revize'];
        $this->tester->assertSame('^[0-9]+$', $property->attribute->pattern);
    }

    public function testRepeatedRequiredProperty(): void
    {
        $entity = new #[Required('název', 'revize')] class() extends Notice {
        };
        $this->tester->assertSame(
            ['iri', 'název', 'vyvěšení', 'relevantní_do', 'revize'],
            new MetadataReader()->read($entity::class)->required,
        );
    }

    public function testRequiredDependsOnClass(): void
    {
        $reader = new MetadataReader();
        $this->tester->assertSame([], $reader->read(DigitalObject::class)->required);
        $this->tester->assertContains('název', $reader->read(Notice::class)->required);
        $this->tester->assertSame(
            [['iri', 'geometrie', 'název', 'adresa']],
            $reader->read(Location::class)->requiredAny,
        );
    }

    public function testUnknownRequiredProperty(): void
    {
        $entity = new #[Type('A')] #[Required('b')] #[RequiredAny('c')] class() implements OfnObject {
        };
        $this->tester->expectThrowable(
            new \LogicException('Class ' . $entity::class . ' requires unknown properties: b, c'),
            static function () use ($entity): void {
                new MetadataReader()->read($entity::class);
            },
        );
    }
}
