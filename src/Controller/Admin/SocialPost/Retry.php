<?php

namespace Base\Social\Controller\Admin\SocialPost;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Social\Controller\Admin\Crud\SocialPostCrudController;
use Base\Social\Entity\SocialPost;
use Base\Social\Service\Publisher;
use Symfony\Component\HttpFoundation\Response;

/** One network sent again - its film rendered again first if it is gone. */
#[CrudAction('/{entityId}/retry/{target}', requirements: ['target' => '\d+'], crud: SocialPostCrudController::class)]
final class Retry extends AbstractCrudAction
{
    public function __construct(private readonly Publisher $publisher)
    {
    }

    public function __invoke(string $entityId, int $target): Response
    {
        /** @var SocialPost $post */
        $post = $this->findEntity($entityId);
        $found = null;
        foreach ($post->getTargets() as $candidate) {
            if ($candidate->getId() === $target) {
                $found = $candidate;
            }
        }
        if (null === $found) {
            throw $this->createNotFoundException();
        }
        $this->publisher->retry($found);
        $this->addFlash('success', '@social.admin.post.flash.retried');

        return $this->redirect($this->crudUrl('preview', $entityId));
    }
}
