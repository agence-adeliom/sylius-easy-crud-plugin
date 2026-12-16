<?php

declare(strict_types=1);

namespace Tests\Adeliom\SyliusEasyCrudPlugin\Unit\Traits;

use Adeliom\SyliusEasyCrudPlugin\Traits\EntityStatusTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Mapping\ClassMetadataInterface;
use Symfony\Component\Validator\Validation;

/**
 * `Valid` cascades into objects: on the boolean `status` it has nothing to validate, and Symfony 8.2.1 throws
 * `NoSuchMetadataException` on it, so every admin form of an entity using the trait answered 500.
 */
final class EntityStatusTraitTest extends TestCase
{
    public function testTheStatusCarriesNoValidationConstraint(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();

        $metadata = $validator->getMetadataFor(new EntityStatusTraitTestEntity());

        self::assertInstanceOf(ClassMetadataInterface::class, $metadata);
        self::assertSame([], $metadata->getPropertyMetadata('status'));
    }

    public function testAnEntityUsingTheTraitValidates(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $entity = new EntityStatusTraitTestEntity();
        $entity->setStatus(true);

        self::assertCount(0, $validator->validate($entity));
    }
}

final class EntityStatusTraitTestEntity
{
    use EntityStatusTrait;
}
