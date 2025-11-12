<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\Container;
use Zenstruck\Foundry\Test\ResetDatabase;

class UserCreateCommandTest extends KernelTestCase
{
    use ResetDatabase;
    public function testCreateUser(): void
    {
        self::bootKernel();
        $application = new Application(self::$kernel);

        $command = $application->find('app:user:create');
        $commandTester = new CommandTester($command);

        $commandTester->execute([
            'email' => 'test@test.de',
            'password' => 'test123',
            'roles' => ['ROLE_USER'],
        ]);

        $commandTester->assertCommandIsSuccessful();

        $output = $commandTester->getDisplay();
        $this->assertStringContainsString('You have created a new user.', $output);

        $userRepository = self::getContainer()->get(UserRepository::class);
        assert($userRepository instanceof UserRepository);

        $user = $userRepository->findOneBy(['email' => 'test@test.de']);
        $this->assertNotNull($user);
    }
}
