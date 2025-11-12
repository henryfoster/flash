<?php

declare(strict_types=1);

namespace App\Service\Notifications;

use App\Entity\User;
use App\Entity\UserSubscription;
use App\Repository\UserSubscriptionRepository;
use BenTools\WebPushBundle\Model\Subscription\UserSubscriptionInterface;
use BenTools\WebPushBundle\Model\Subscription\UserSubscriptionManagerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Security\Core\User\UserInterface;

#[AutoconfigureTag('bentools_webpush.subscription_manager', ['user_class' => 'App\Entity\User'])]
readonly class UserSubscriptionManager implements UserSubscriptionManagerInterface
{
    public function __construct(
        private UserSubscriptionRepository $userSubscriptionRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param array<string, mixed|null> $subscription
     * @param array<string, mixed|null> $options
     */
    #[Override]
    public function factory(
        UserInterface $user,
        string $subscriptionHash,
        array $subscription,
        array $options = [],
    ): UserSubscriptionInterface {
        assert($user instanceof User);

        // $options is an arbitrary array that can be provided through the front-end code.
        // You can use it to store meta-data about the subscription: the user agent, the referring domain, ...
        return new UserSubscription(user: $user, subscriptionHash: $subscriptionHash, subscription: $subscription);
    }

    public function hash(string $endpoint, UserInterface $user): string
    {
        return md5($endpoint); // Encode it as you like
    }

    public function getUserSubscription(
        UserInterface $user,
        string $subscriptionHash,
    ): ?UserSubscriptionInterface {
        return $this->userSubscriptionRepository->findOneBy([
            'user' => $user,
            'subscriptionHash' => $subscriptionHash,
        ]);
    }

    public function findByUser(UserInterface $user): iterable
    {
        return $this->userSubscriptionRepository->findBy([
            'user' => $user,
        ]);
    }

    /**
     * @return iterable<UserSubscription>
     */
    public function findByHash(string $subscriptionHash): iterable
    {
        return $this->userSubscriptionRepository->findBy([
            'subscriptionHash' => $subscriptionHash,
        ]);
    }

    public function save(UserSubscriptionInterface $userSubscription): void
    {
        $this->entityManager->persist($userSubscription);
        $this->entityManager->flush();
    }

    public function delete(UserSubscriptionInterface $userSubscription): void
    {
        $this->entityManager->remove($userSubscription);
        $this->entityManager->flush();
    }
}
