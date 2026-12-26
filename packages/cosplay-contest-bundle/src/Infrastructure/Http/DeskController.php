<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Http;

use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Tilttek\CosplayContestBundle\Application\Contract\ContestAccess;
use Tilttek\CosplayContestBundle\Application\Contract\ContestantDirectory;
use Tilttek\CosplayContestBundle\Application\JuryRoom;
use Tilttek\CosplayContestBundle\Application\Registry;
use Tilttek\CosplayContestBundle\Domain\Exception\ContestRefused;
use Tilttek\CosplayContestBundle\Infrastructure\Form\ContestData;
use Tilttek\CosplayContestBundle\Infrastructure\Form\ContestType;

/**
 * What the organisers run: the settings of a contest, its entries, its judges and its file.
 */
final readonly class DeskController
{
    public const string DESK = 'tilttek_cosplay_contest_desk';

    public const string CREATE = 'tilttek_cosplay_contest_create';

    public const string SETTINGS = 'tilttek_cosplay_contest_settings';

    public const string DELETE = 'tilttek_cosplay_contest_delete';

    public const string JUDGE = 'tilttek_cosplay_contest_judge';

    public const string EXPORT = 'tilttek_cosplay_contest_export';

    public function __construct(
        private Screens $screens,
        private Registry $registry,
        private JuryRoom $jury,
        private People $people,
        private EntryExport $export,
        private ContestAccess $access,
        private ContestantDirectory $directory,
        private FormFactoryInterface $forms,
    ) {
    }

    public function desk(Request $request, string $contest): Response
    {
        $show = $this->screens->run($contest);
        $judges = $this->directory->judges($contest);
        asort($judges, \SORT_NATURAL | \SORT_FLAG_CASE);

        return $this->screens->render($request, 'desk.html.twig', $show, ['names' => $this->people->of($show), 'offered' => $judges]);
    }

    public function create(Request $request): Response
    {
        if (!$this->access->creates($this->screens->member())) {
            throw new AccessDeniedException('This member opens no contest.');
        }

        $data = ContestData::blank();
        $form = $this->forms->create(ContestType::class, $data, ['is_new' => true]);
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($data): null {
            $this->registry->open($data->contest($data->id ?? ''), $data->timetable(), $data->published, $data->bestInShow);

            return null;
        })) {
            return $this->screens->redirect(self::DESK, ['contest' => $data->id ?? '', 'saved' => 1]);
        }

        return $this->screens->render($request, 'settings.html.twig', null, [], $form);
    }

    public function settings(Request $request, string $contest): Response
    {
        $show = $this->screens->run($contest);
        $data = ContestData::of($show);
        $form = $this->forms->create(ContestType::class, $data);
        $form->handleRequest($request);

        if ($this->screens->submit($form, function () use ($data, $contest): null {
            $this->registry->configure($data->contest($contest), $data->timetable(), $data->published, $data->bestInShow, $data->seen ?? '');

            return null;
        })) {
            return $this->screens->redirect(self::DESK, ['contest' => $contest, 'saved' => 1]);
        }

        return $this->screens->render($request, 'settings.html.twig', $show, [], $form);
    }

    public function delete(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);
        $isConfirmed = '1' === $request->request->getString('confirm');

        return $this->screens->act($request, function () use ($contest): null {
            $this->registry->delete($contest);

            return null;
        }, $isConfirmed ? ContestsController::INDEX : self::SETTINGS, $isConfirmed ? [] : ['contest' => $contest], $isConfirmed);
    }

    /**
     * Names a judge of a division, one the directory offers, or takes one out.
     */
    public function judge(Request $request, string $contest): RedirectResponse
    {
        $this->screens->run($contest);
        $person = $request->request->getString('person');
        $seated = '1' !== $request->request->getString('remove');

        return $this->screens->act($request, function () use ($request, $contest, $person, $seated): null {
            if ($seated && !isset($this->directory->judges($contest)[$person])) {
                throw ContestRefused::judge();
            }

            $this->jury->seat($contest, $request->request->getString('division'), $person, $seated);

            return null;
        }, self::DESK, ['contest' => $contest]);
    }

    public function export(string $contest): Response
    {
        $show = $this->screens->run($contest);
        $response = new Response($this->export->csv($show), Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $contest.'.csv'),
            'X-Content-Type-Options' => 'nosniff',
        ]);

        return Screens::private($response);
    }
}
