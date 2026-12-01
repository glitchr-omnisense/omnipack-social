<?php

namespace Base\Social\Controller\Admin\SocialPost;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Social\Controller\Admin\Crud\SocialPostCrudController;
use Base\Social\Entity\SocialPost;
use Base\Social\Entity\SocialPostTarget;
use Base\Social\Enum\TargetState;
use Base\Social\Message\RenderPostMessage;
use Base\Social\Service\Publisher;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Sent to every enabled network - after each was checked against what
 * the network takes: one refusal and nothing leaves, the reasons shown.
 * Rendered first when it is not yet.
 */
#[CrudAction('/{entityId}/publish', crud: SocialPostCrudController::class)]
final class Publish extends AbstractCrudAction
{
    public function __construct(private readonly MessageBusInterface $bus, private readonly Publisher $publisher)
    {
    }

    public function __invoke(string $entityId): Response
    {
        /** @var SocialPost $post */
        $post = $this->findEntity($entityId);
        $targets = $post->getEnabledTargets();
        if (!$targets) {
            $this->addFlash('danger', '@social.admin.post.flash.no_target');

            return $this->redirect($this->crudUrl('preview', $entityId));
        }

        $refusals = [];
        foreach ($targets as $target) {
            foreach ($this->publisher->validate($target) as $violation) {
                $refusals[] = $target->getPlatformLabel().' · '.$violation;
            }
        }
        if ($refusals) {
            // The admin prints flashes as HTML: the reasons are escaped here, one a line.
            $this->addFlash('danger', implode('<br>', array_map('htmlspecialchars', $refusals)));

            return $this->redirect($this->crudUrl('preview', $entityId));
        }

        $rendered = array_filter($targets, fn (SocialPostTarget $target) => TargetState::RENDERED === $target->getState() && $target->hasRendering());
        if (\count($rendered) === \count($targets)) {
            $this->publisher->dispatchPublish($post);
        } else {
            $this->bus->dispatch(new RenderPostMessage((int) $post->getId(), true));
        }
        $this->addFlash('success', $post->getScheduledAt() && $post->getScheduledAt() > new \DateTime() ? '@social.admin.post.flash.scheduled' : '@social.admin.post.flash.publishing');

        return $this->redirect($this->crudUrl('preview', $entityId));
    }
}
