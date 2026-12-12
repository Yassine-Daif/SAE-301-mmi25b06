<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Le labo n'est déclaré qu'en environnement dev : hors dev (ici test, comme en prod), il doit répondre 404.
 */
final class LaboTest extends WebTestCase
{
    public function testLaboAbsentHorsDev(): void
    {
        $client = static::createClient();
        $client->request('GET', '/labo');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/labo/zone-grands/grands-fiche.html');
        $this->assertResponseStatusCodeSame(404);
    }
}
