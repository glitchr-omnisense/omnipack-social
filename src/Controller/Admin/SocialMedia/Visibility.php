<?php

namespace Base\Social\Controller\Admin\SocialMedia;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Social\Controller\Admin\Crud\SocialMediaCrudController;
use Base\Social\Entity\SocialMedia;
use Symfony\Component\HttpFoundation\Response;

#[CrudAction('/{entityId}/visibility', crud: SocialMediaCrudController::class)]
final class Visibility extends AbstractCrudAction
{
    public function __invoke(string $entityId): Response
    {
        /** @var SocialMedia $media */
        $media = $this->findEntity($entityId);
        $media->setHidden(!$media->isHidden());
        $this->unitOfWork()->flush();
        $this->addFlash('success', $media->isHidden() ? '@social.admin.media.flash.hidden' : '@social.admin.media.flash.shown');

        return $this->redirectToIndex();
    }
}
