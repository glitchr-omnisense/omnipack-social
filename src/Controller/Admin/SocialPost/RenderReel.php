<?php

namespace Base\Social\Controller\Admin\SocialPost;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Social\Controller\Admin\Crud\SocialPostCrudController;
use Base\Social\Entity\SocialPost;
use Base\Social\Message\RenderPostMessage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

/** The reels made again (Messenger: the worker renders), to be looked at before they leave. */
#[CrudAction('/{entityId}/render', crud: SocialPostCrudController::class)]
final class RenderReel extends AbstractCrudAction
{
    public function __construct(private readonly MessageBusInterface $bus)
    {
    }

    public function __invoke(string $entityId): Response
    {
        /** @var SocialPost $post */
        $post = $this->findEntity($entityId);
        if (!$post->getEnabledTargets()) {
            $this->addFlash('danger', '@social.admin.post.flash.no_target');

            return $this->redirect($this->crudUrl('preview', $entityId));
        }
        $this->bus->dispatch(new RenderPostMessage((int) $post->getId()));
        $this->addFlash('success', '@social.admin.post.flash.rendering');

        return $this->redirect($this->crudUrl('preview', $entityId));
    }
}
