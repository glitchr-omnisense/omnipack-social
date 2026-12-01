# Changelog

## [3.0.0]

Doctrine is the site's choice: the bundle requires no Doctrine package and runs on omnibridge/eloquent as on
omnibridge/doctrine (omnisense/omnibase 7.2, omnibridge/symfony 3.2).

### Changed

- The back office's actions are pages of their own (omnipack/admin 2.2's `#[CrudAction]`, required):
  `Controller\Admin\SocialPost\Preview`, `RenderReel`, `Publish`, `Retry`, `Reel` and `SocialMedia\Visibility`, each
  with the services it uses. `SocialPostCrudController::setSocialServices()` takes the accounts alone. Routes,
  addresses, tokens and permissions unchanged.
- `doctrine/orm`, `doctrine/doctrine-bundle` and `symfony/doctrine-bridge` leave `require` (they stay in
  `require-dev` for the Doctrine half of the suite). A site on Doctrine requires them itself, with
  `omnibridge/doctrine`; one on Eloquent requires `omnibridge/eloquent`. `doctrine/collections` (the entities'
  collections, no ORM) is required; `omnisense/omnibase` `^7.2`, `omnibridge/symfony` `^3.2`.
- The post's and the target's template are chosen with omnibase's `SelectType` in place of Symfony's `EntityType`.
- Tested without Doctrine: `tests/WithoutDoctrineTest` boots the bundle on `Base\Testing\PackageKernel`, Doctrine's
  namespaces absent, makes the schema with `omnibridge:schema:create` and writes and reads through its repositories.

## 2.0.0

omnibase/social: the site's social accounts - their feeds read, posts published through omnisense/omnipost, the templates of a post - on omnisense/omnibase 7.0's agnostic repositories (the finder language), any persistence behind them.
