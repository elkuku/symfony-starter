<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LogoutTest extends WebTestCase
{
    public function testLogoutWithGetIsNotAllowed(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getUser());

        $client->request('GET', '/logout');
        self::assertResponseStatusCodeSame(405);

        // A link or a prefetch must not end the session.
        $client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutWithoutCsrfTokenIsRejected(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getUser());

        $client->request('POST', '/logout');

        // A CSRF-less logout request must not end the session.
        $client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutFormFromNavBarLogsOut(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getUser());

        $crawler = $client->request('GET', '/');
        $form = $crawler->filter('button[title="Logout"]')->form();

        self::assertSame('POST', $form->getMethod());
        self::assertArrayHasKey('_csrf_token', $form->getValues());
        // Loads the double-submit script: once a form used double-submit, the session requires it for logout too.
        self::assertSelectorExists('form[action="/logout"] input[name="_csrf_token"][data-controller="csrf-protection"]');

        // Simulate a submission from our own site.
        $client->submit($form, serverParameters: ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseRedirects('/');

        // Anonymous users are sent to the login page.
        $client->request('GET', '/profile');
        self::assertResponseRedirects('/login');
    }

    private function getUser(): \App\Entity\User
    {
        /** @var UserRepository $repository */
        $repository = static::getContainer()->get(UserRepository::class);

        $user = $repository->findOneBy(['identifier' => 'user']);
        self::assertNotNull($user);

        return $user;
    }
}
