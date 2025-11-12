<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Entity\UserSubscription;
use App\Repository\UserSubscriptionRepository;
use BenTools\WebPushBundle\Model\Response\PushResponse;
use BenTools\WebPushBundle\Sender\PushMessageSender;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

class NotifyCommandTest extends KernelTestCase
{
    public function testNotify(): void
    {
        $kernel = self::bootKernel();

        $container = static::getContainer();

        $userSub = new UserSubscription(
            new User('test@test.de'),
            '123',
            ['test' => 1]
        );

        $pushSender = $this->createMock(PushMessageSender::class);

        $pushSender->expects($this->once())
            ->method('setMaxPaddingLength')
            ->with(false)
            ->willReturn($pushSender);

        $pushSender->expects($this->once())
            ->method('push')
            ->willReturn([
                new PushResponse(
                    $userSub,
                    PushResponse::SUCCESS,
                )
            ])
        ;
        $container->set(PushMessageSender::class, $pushSender);

        $subRepository = $this->createMock(UserSubscriptionRepository::class);
        $subRepository->expects($this->once())
            ->method('getSubscriptionsForNotifications')
            ->willReturn([
                $userSub,
            ]);
        $container->set(UserSubscriptionRepository::class, $subRepository);
        $application = new Application(self::$kernel);
        $command = $application->find('app:notify');
        $commandTester = new CommandTester($command);

        $commandTester->execute([]);

        $commandTester->assertCommandIsSuccessful();
        $output = $commandTester->getDisplay();
        $this->assertStringContainsString('Subscriptions: 1', $output);
        $this->assertStringContainsString('Subscribtions send', $output);
        $this->assertStringContainsString('not expired', $output);
    }
}
