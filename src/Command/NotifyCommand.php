<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserSubscriptionRepository;
use BenTools\WebPushBundle\Model\Message\PushNotification;
use BenTools\WebPushBundle\Sender\PushMessageSender;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Scheduler\Attribute\AsCronTask;

#[AsCommand(
    name: 'app:notify',
    description: 'Notify Users to practice',
)]
#[AsCronTask('0 10-22/3 * * *')]
class NotifyCommand extends Command
{
    public function __construct(
        private readonly PushMessageSender $sender,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly UserSubscriptionRepository $userSubscriptionRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $subscriptions = $this->userSubscriptionRepository->getSubscriptionsForNotifications();

        $io->info('Subscriptions: '.count($subscriptions));

        $relativePathSm2 = $this->urlGenerator->generate(
            name: 'app_learn_index',
            parameters: [
                'algorithm' => 'sm2_mode',
                'cardCount' => 5,
            ],
            referenceType: UrlGeneratorInterface::RELATIVE_PATH
        );

        $io->info('url: '.$relativePathSm2);

        if (false === empty($subscriptions)) {
            $notification = new PushNotification('Time to practice!', [
                PushNotification::BODY => 'How about a quick flash session?',
                PushNotification::ICON => '/flash.png',
                PushNotification::REQUIREINTERACTION => true,
                PushNotification::DATA => [
                    'url' => 'https://flash.eventbyte.io/'.$relativePathSm2,
                ],
            ]);
            $responses = $this->sender->setMaxPaddingLength(false)->push($notification->createMessage(), $subscriptions);
            foreach ($responses as $response) {
                $io->info((string) $response->getStatusCode());
                $io->info($response->isSuccessFul() ? 'yay' : 'ney');
                $io->info($response->isExpired() ? 'expired' : 'not expired');
            }
        }

        $io->success('Subscribtions send');

        return Command::SUCCESS;
    }
}
