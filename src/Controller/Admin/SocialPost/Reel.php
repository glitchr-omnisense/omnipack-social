<?php

namespace Base\Social\Controller\Admin\SocialPost;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Social\Controller\Admin\Crud\SocialPostCrudController;
use Base\Social\Entity\SocialPost;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/** The rendered film or its cover, for the preview: the back office's own way to it, open whatever the state. */
#[CrudAction('/{entityId}/reel/{target}/{what}', methods: ['GET'], requirements: ['target' => '\d+', 'what' => 'video|cover'], crud: SocialPostCrudController::class)]
final class Reel extends AbstractCrudAction
{
    public function __invoke(string $entityId, int $target, string $what): Response
    {
        /** @var SocialPost $post */
        $post = $this->findEntity($entityId);
        foreach ($post->getTargets() as $candidate) {
            if ($candidate->getId() !== $target) {
                continue;
            }
            $path = 'cover' === $what ? $candidate->getCoverPath() : $candidate->getRenderedPath();
            if ($path && is_file($path)) {
                return new BinaryFileResponse($path, 200, ['Cache-Control' => 'private, no-cache'], false, ResponseHeaderBag::DISPOSITION_INLINE);
            }
        }

        throw $this->createNotFoundException();
    }
}
