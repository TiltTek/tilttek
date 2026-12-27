<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tilttek\GameShelf\GameShelves;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelfBundle\Application\Contract\ShelfRegistry;
use Tilttek\GameShelfBundle\Application\Sharing;
use Tilttek\GameShelfBundle\Infrastructure\Form\SharingData;
use Tilttek\GameShelfBundle\Infrastructure\Form\SharingType;

/**
 * Who sees the shelf of the member who looks.
 */
final readonly class SharingController
{
    public const string SHARE = 'tilttek_game_shelf_sharing';

    public function __construct(
        private Screens $screens,
        private GameShelves $shelves,
        private ShelfRegistry $registry,
        private Sharing $sharing,
        private FormFactoryInterface $forms,
    ) {
    }

    public function share(Request $request): Response
    {
        $member = $this->screens->member();
        $shelf = $this->screens->read(fn (): Shelf => $this->shelves->shelf($member));
        $data = new SharingData();
        $data->shelf = $shelf->shelfVisibility;
        $data->wishlist = $shelf->wishlistVisibility;
        $data->nights = $this->registry->showsAtNights($member);

        $form = $this->forms->create(SharingType::class, $data);
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($member, $data): void {
            $this->sharing->share($member, $data->shelf ?? Visibility::Private, $data->wishlist ?? Visibility::Private, $data->nights);
        })) {
            return $this->screens->redirect(self::SHARE, ['saved' => 1]);
        }

        return $this->screens->render($request, 'sharing.html.twig', [
            'member' => $member,
            'shown' => Visibility::Private !== $shelf->shelfVisibility || Visibility::Private !== $shelf->wishlistVisibility,
        ], $form);
    }
}
