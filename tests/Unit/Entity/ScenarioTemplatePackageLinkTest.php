<?php declare(strict_types=1);
/**
 * @link      https://github.com/monarc-project for the canonical source repository
 * @copyright Copyright (c) 2016-2026 Luxembourg House of Cybersecurity LHC.lu - Licensed under GNU Affero GPL v3
 * @license   MONARC is licensed under GNU Affero General Public License version 3
 */

namespace Monarc\Core\Tests\Unit\Entity;

use InvalidArgumentException;
use Monarc\Core\Entity\ScenarioTemplatePackageLink;
use Monarc\Core\Tests\Fixture\MappingTestEnvironment;
use PHPUnit\Framework\TestCase;

/** @covers \Monarc\Core\Entity\ScenarioTemplatePackageLink */
final class ScenarioTemplatePackageLinkTest extends TestCase
{
    public function testDoctrineMapsTheSourceTypeAsANonNullableStringLimitedToThirtyCharacters(): void
    {
        require_once dirname(__DIR__, 2) . '/Fixture/MappingTestEnvironment.php';
        $config = require dirname(__DIR__, 3) . '/config/module.config.php';
        $em = MappingTestEnvironment::create($config['doctrine']['driver'], 'orm_default');
        try {
            self::assertContains(
                ScenarioTemplatePackageLink::class,
                $em->getConfiguration()->getMetadataDriverImpl()->getAllClassNames()
            );
            $metadata = $em->getClassMetadata(ScenarioTemplatePackageLink::class);
            self::assertSame('scenario_catalog_template_package_links', $metadata->getTableName());
            $mapping = $metadata->getFieldMapping('sourceType');
            self::assertSame('source_type', $mapping['columnName']);
            self::assertSame('string', $mapping['type']);
            self::assertSame(30, $mapping['length']);
            self::assertFalse($mapping['nullable']);
            self::assertSame(
                ['template_id', 'source_type', 'source_identity'],
                $metadata->table['uniqueConstraints']['scenario_package_source']['columns']
            );
            self::assertSame(
                ['template_id', 'position'],
                $metadata->table['uniqueConstraints']['scenario_package_position']['columns']
            );
        } finally {
            $em->close();
        }
    }

    public function testSourceTypesAreValidatedAgainstTheEntityConstants(): void
    {
        $link = new ScenarioTemplatePackageLink();
        foreach (ScenarioTemplatePackageLink::SOURCE_TYPES as $type) {
            self::assertSame($type, $link->setSourceType($type)->getSourceType());
        }
        self::assertContains(
            ScenarioTemplatePackageLink::SOURCE_TYPE_REFERENTIAL,
            ScenarioTemplatePackageLink::AUTHORABLE_SOURCE_TYPES
        );
        self::assertNotContains(
            ScenarioTemplatePackageLink::SOURCE_TYPE_CONTROL,
            ScenarioTemplatePackageLink::AUTHORABLE_SOURCE_TYPES
        );
    }

    public function testRemovedRecommendationTypeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ScenarioTemplatePackageLink())->setSourceType('recommendation');
    }
}
