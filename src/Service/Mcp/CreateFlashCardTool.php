<?php

declare(strict_types=1);

namespace App\Service\Mcp;

use App\Entity\User;
use App\Model\Mcp\CreateFlashCardInput;
use App\Repository\DeckRepository;
use App\Service\Factory\CardFactory;
use Doctrine\ORM\EntityManagerInterface;
use Ecourty\McpServerBundle\Attribute\AsTool;
use Ecourty\McpServerBundle\Attribute\ToolAnnotations;
use Ecourty\McpServerBundle\IO\TextToolResult;
use Ecourty\McpServerBundle\IO\ToolResult;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Throwable;

#[AsTool(
    name: 'create_flashcards',
    description: 'Creates multiple flashcards in a specified deck and saves them to the database.
    IMPORTANT: Before calling this tool, always:
    1. Show the user a clear preview of all cards you plan to create
    2. Display each card with its front and back content
    3. Ask for confirmation: "Should I create these [X] flashcards in your [deck] deck?"
    4. Only call this tool after the user explicitly approves.
    5. Use markdown with proper line breaks (newlines).',
    annotations: new ToolAnnotations(
        title: 'Create Flashcards',
        readOnlyHint: false,         // This modifies data
        destructiveHint: false,      // Not destructive (can be undone)
        idempotentHint: false,       // Multiple calls = multiple cards
        openWorldHint: false         // No external API calls
    )
)]
readonly class CreateFlashCardTool
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DeckRepository $deckRepository,
        private Security $security,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(CreateFlashCardInput $input): ToolResult
    {
        try {
            /** @var User|null $user */
            $user = $this->security->getUser();

            if (!$user) {
                return new ToolResult(
                    elements: [new TextToolResult('Authentication required')],
                    isError: true,
                );
            }

            $deck = $this->deckRepository->findByUserAndDeckName($user, $input->deck);

            if (!$deck) {
                $this->logger->error("MCP: DECK with name {$input->deck} NOT FOUND!!");

                return new ToolResult(
                    elements: [new TextToolResult('Deck with name: '.$input->deck.' not found!')],
                    isError: true,
                );
            }

            $this->logger->info('MCP: DECK FOUND');

            $createdCards = [];

            foreach ($input->cards as $cardData) {
                $front = str_replace('\n', "\n", $cardData->front);
                $back = str_replace('\n', "\n", $cardData->back);
                $newCard = CardFactory::create($front, $back, $deck);
                $this->entityManager->persist($newCard);
                $createdCards[] = $cardData;
            }
            $this->logger->info('MCP: flushed to DB');
            $this->entityManager->flush();

            $count = count($createdCards);
            $message = "✅ Successfully created {$count} flashcard".(1 !== $count ? 's' : '')." in '{$deck->getName()}' deck";

            return new ToolResult(
                elements: [new TextToolResult($message)]
            );
        } catch (Throwable $exception) {
            $this->logger->error('MCP: '.$exception->getMessage(), [$exception]);
        }

        return new ToolResult(
            elements: [new TextToolResult('Some error occurred')],
            isError: true,
        );
    }
}
