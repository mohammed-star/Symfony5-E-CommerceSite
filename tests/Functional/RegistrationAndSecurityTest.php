<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\User;

final class RegistrationAndSecurityTest extends AppWebTestCase
{
    public function testRegistrationCreatesAccountLogsInAndSendsWelcomeEmail(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'registration_form[firstname]' => 'Inès',
            'registration_form[lastname]' => 'Lambert',
            'registration_form[email]' => 'Ines.Lambert@Exemple.be',
            'registration_form[plainPassword][first]' => 'MotDePasse42',
            'registration_form[plainPassword][second]' => 'MotDePasse42',
            'registration_form[agreeTerms]' => true,
        ]);

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailAddressContains($email, 'To', 'ines.lambert@exemple.be');
        self::assertEmailSubjectContains($email, 'Bienvenue');

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Bienvenue Inès');

        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => 'ines.lambert@exemple.be']);
        self::assertNotNull($user, 'L\'email doit être normalisé en minuscules.');
        self::assertNotSame('MotDePasse42', $user->getPassword(), 'Le mot de passe doit être hashé.');

        $this->client->request('GET', '/compte');
        self::assertResponseIsSuccessful();
    }

    public function testRegistrationRejectsDuplicateEmail(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'registration_form[firstname]' => 'Lucas',
            'registration_form[lastname]' => 'Dubois',
            'registration_form[email]' => AppFixtures::CUSTOMER_EMAIL,
            'registration_form[plainPassword][first]' => 'MotDePasse42',
            'registration_form[plainPassword][second]' => 'MotDePasse42',
            'registration_form[agreeTerms]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Un compte existe déjà');
    }

    public function testRegistrationRejectsWeakPassword(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'registration_form[firstname]' => 'Paul',
            'registration_form[lastname]' => 'Petit',
            'registration_form[email]' => 'paul@exemple.be',
            'registration_form[plainPassword][first]' => 'court',
            'registration_form[plainPassword][second]' => 'court',
            'registration_form[agreeTerms]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'au moins 8 caractères');
    }

    public function testLoginWithValidCredentials(): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => AppFixtures::CUSTOMER_EMAIL,
            '_password' => AppFixtures::CUSTOMER_PASSWORD,
        ]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('nav', 'Lucas');
    }

    public function testLoginWithWrongPassword(): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => AppFixtures::CUSTOMER_EMAIL,
            '_password' => 'mauvais',
        ]);

        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }

    public function testAccountRequiresLogin(): void
    {
        $this->client->request('GET', '/compte');

        self::assertResponseRedirects('/connexion');
    }

    public function testAdminIsForbiddenToCustomers(): void
    {
        $this->loginAs(AppFixtures::CUSTOMER_EMAIL);
        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminDashboardForAdmins(): void
    {
        $this->loginAs(AppFixtures::ADMIN_EMAIL);
        $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Chiffre d\'affaires');

        foreach (['product', 'category', 'order', 'user'] as $crud) {
            $this->client->request('GET', '/admin/'.$crud);
            self::assertResponseIsSuccessful(\sprintf('La liste admin "%s" doit s\'afficher.', $crud));
        }
    }
}
