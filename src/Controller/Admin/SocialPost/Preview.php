<?php

namespace Base\Social\Controller\Admin\SocialPost;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Social\Controller\Admin\Crud\SocialPostCrudController;
use Base\Social\Entity\SocialPost;
use Base\Social\Service\Accounts;
use Base\Social\Service\Publisher;
use Omnipost\Exception\OmnipostException;
use Omnipost\PublisherInterface;
use Symfony\Component\HttpFoundation\Response;

/** Each network: its reel, its cover, what the network would refuse, where it is. */
#[CrudAction('/{entityId}/preview', methods: ['GET'], crud: SocialPostCrudController::class)]
final class Preview extends AbstractCrudAction
{
    public function __construct(private readonly Accounts $accounts, private readonly Publisher $publisher)
    {
    }

    public function __invoke(string $entityId): Response
    {
        /** @var SocialPost $post */
        $post = $this->findEntity($entityId);
        $rows = [];
        foreach ($post->getTargets() as $target) {
            $capabilities = null;
            try {
                $provider = $this->accounts->provider((string) $target->getPlatform());
                $capabilities = $provider instanceof PublisherInterface ? $provider->capabilities() : null;
            } catch (OmnipostException) {
            }
            $rows[] = [
                'target' => $target,
                'violations' => $target->isEnabled() ? $this->publisher->validate($target) : [],
                'capabilities' => $capabilities,
                'connected' => $this->accounts->has((string) $target->getPlatform()) && $this->accounts->connected((string) $target->getPlatform()),
            ];
        }

        return $this->renderCrud('@Social/admin/post/preview.html.twig', [
            'post' => $post,
            'rows' => $rows,
        ]);
    }
}
