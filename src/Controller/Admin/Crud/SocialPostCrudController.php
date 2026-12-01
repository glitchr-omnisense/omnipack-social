<?php

namespace Base\Social\Controller\Admin\Crud;

use Base\Admin\Config\Action;
use Base\Admin\Config\Actions;
use Base\Admin\Controller\AbstractCrudController;
use Base\Admin\Filter\Filters;
use Base\Field\AssociationField;
use Base\Field\BooleanField;
use Base\Field\CollectionField;
use Base\Field\DateTimeField;
use Base\Field\DateTimePickerField;
use Base\Field\IdField;
use Base\Field\ImageField;
use Base\Field\NumberField;
use Base\Field\SelectField;
use Base\Field\TextareaField;
use Base\Field\TextField;
use Base\Field\VideoField;
use Base\Social\Entity\SocialPost;
use Base\Social\Entity\SocialPostTarget;
use Base\Social\Entity\Template;
use Base\Social\Form\TargetType;
use Base\Social\Service\Accounts;
use Omnipost\Model\PostKind;
use Base\Field\Type\SelectType;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Writing a post for the networks: the film as shot (or a picture), the
 * caption and its hashtags, a title for the networks that want one, the
 * template, the hour; below, each network it goes to and what it says
 * there. Then: render (the reels made, to look at in the preview), publish
 * (checked first against what each network takes), retry a network that
 * failed - pages of their own beside it (Controller\Admin\SocialPost\Preview,
 * RenderReel, Publish, Retry, Reel); the buttons are here.
 */
class SocialPostCrudController extends AbstractCrudController
{
    private Accounts $accounts;

    #[Required]
    public function setSocialServices(Accounts $accounts): void
    {
        $this->accounts = $accounts;
    }

    public static function getEntityFqcn(): string
    {
        return SocialPost::class;
    }

    public static function getPreferredIcon(): ?string
    {
        return 'fa-solid fa-film';
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('state')->add('template');
    }

    public function configureFields(string $pageName): iterable
    {
        $kinds = [];
        foreach ([PostKind::REEL, PostKind::IMAGE] as $kind) {
            $kinds['@social.admin.post.kind_'.$kind->value] = $kind->value;
        }

        yield IdField::new('id')->onlyOnIndex();
        yield TextField::new('title', '@social.admin.post.title')->setRequired(false)->setColumns(6)->setHelp('@social.admin.post.title_help');
        yield SelectField::new('kind', '@social.admin.post.kind')->setChoices($kinds)->setColumns(3);
        yield SelectField::new('state', '@social.admin.post.state')->setColumns(3)->hideOnForm();
        yield VideoField::new('video', '@social.admin.post.video')->setRequired(false)->setColumns(6)->hideOnIndex()->setHelp('@social.admin.post.video_help');
        yield ImageField::new('image', '@social.admin.post.image')->setColumns(6)->hideOnIndex()->setRequired(false);
        yield TextareaField::new('caption', '@social.admin.post.caption')->setRequired(false)->hideOnIndex();
        yield SelectField::new('tags', '@social.admin.post.tags')->allowMultipleChoices()->allowTags([',', ' ', ';'])->setRequired(false)->setColumns(12)->hideOnIndex()->setHelp('@social.admin.post.tags_help');
        // Chosen in the list of the site's templates (omnibase's SelectType), not edited from here:
        // AssociationType embeds the template's own form in the post's.
        yield AssociationField::new('template', '@social.admin.post.template')->setRequired(false)->setColumns(4)->setHelp('@social.admin.post.template_help')
            ->setFormType(SelectType::class)->setFormTypeOptions(['class' => Template::class, 'placeholder' => '']);
        yield BooleanField::new('useTemplate', '@social.admin.post.use_template')->setColumns(2)->hideOnIndex();
        yield NumberField::new('coverSecond', '@social.admin.post.cover_second')->setColumns(2)->hideOnIndex()->setHelp('@social.admin.post.cover_second_help');
        yield DateTimePickerField::new('scheduledAt', '@social.admin.post.scheduled_at')->setColumns(4)->setRequired(false)->setHelp('@social.admin.post.scheduled_at_help');
        yield TextField::new('link', '@social.admin.post.link')->setColumns(12)->hideOnIndex()->setRequired(false);
        yield CollectionField::new('targets', '@social.admin.post.targets')->setEntryType(TargetType::class)->allowAdd()->allowDelete()->allowObject()->hideOnIndex()
            ->setFormTypeOptions(['by_reference' => false]);
        yield DateTimeField::new('createdAt', '@social.admin.post.created_at')->onlyOnIndex();
    }

    public function configureActions(Actions $actions): Actions
    {
        $actions = parent::configureActions($actions);
        foreach ([Actions::PAGE_INDEX, Actions::PAGE_DETAIL, Actions::PAGE_EDIT] as $page) {
            $actions
                ->add($page, Action::new('preview', '@social.admin.post.action.preview', 'fa-solid fa-eye')->linkToCrudAction('preview'))
                ->add($page, Action::new('render', '@social.admin.post.action.render', 'fa-solid fa-wand-magic-sparkles')->linkToCrudAction('renderReel'))
                ->add($page, Action::new('publish', '@social.admin.post.action.publish', 'fa-solid fa-paper-plane')->linkToCrudAction('publish')
                    ->askConfirmation('@social.admin.post.action.publish_confirm'));
        }

        return $actions;
    }

    /** A post written gets the site's networks, each enabled: the author takes away what it does not go to. */
    public function createEntity(string $entityFqcn): object
    {
        $post = new SocialPost();
        foreach ($this->accounts->names() as $name) {
            $post->addTarget(new SocialPostTarget($name));
        }

        return $post;
    }
}
