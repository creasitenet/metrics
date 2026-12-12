<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    public function testHealthEndpointIsPublic(): void
    {
        $client = self::createClient();
        $this->resetSchema();
        $client->request('GET', '/healthz');

        self::assertResponseIsSuccessful();
        self::assertResponseFormatSame('json');
        self::assertJsonStringEqualsJsonString('{"status":"ok"}', (string) $client->getResponse()->getContent());
    }

    public function testDashboardIsPubliclyAccessible(): void
    {
        $client = self::createClient();
        $this->resetSchema();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.sidebar');
    }

    /**
     * Keep the functional suite runnable on its own: without this, it only
     * passed because integration tests had created the schema earlier.
     */
    private function resetSchema(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }
}
