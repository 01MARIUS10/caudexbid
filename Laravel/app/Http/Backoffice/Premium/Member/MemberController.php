<?php

namespace App\Http\Backoffice\Premium\Member;

use App\Domain\Message\Actions\ListMemberRequests\ListMemberRequestsAction;
use App\Domain\Message\Actions\ListMemberRequests\ListMemberRequestsInput;
use App\Domain\User\_UserAuth\Actions\CreateMember\CreateMemberAction;
use App\Domain\User\_UserAuth\Actions\CreateMember\CreateMemberInput;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Domain\User\_UserAuth\Repository\UserAuthRepository;
use App\Domain\User\_UserGrad\Actions\ChangeGrade\ChangeGradeAction;
use App\Domain\User\_UserGrad\Actions\ChangeGrade\ChangeGradeInput;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use App\Domain\User\_UserGrad\Repository\UserGradeRepository;
use App\Domain\User\_UserProfil\Repository\UserProfileRepository;
use App\Http\Backoffice\_Shared\UserGradeBoViewModel;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Membres, vus par un membre premium :
 * - liste de tous les membres (recherche sur l'identifiant ; filtres grade et « mes filleuls / demandes reçues ») ;
 * - fiche (coordonnées des filleuls et demandeurs seulement : PremiumMemberViewModel) ;
 * - création d'un membre G ou M dont il devient le parrain (CreateMemberValidation) ;
 * - changement de grade G <-> M (ChangeGradeValidation : demande de statut, parrain, adjudications non soldées).
 */
class MemberController extends Controller
{
    public function index(Request $request, UserAuthRepository $users, UserProfileRepository $profiles, ListMemberRequestsAction $requests): View
    {
        $relations = PremiumRelations::of($request->user(), $profiles, $requests);
        $ids = match ($request->query('lien')) {
            'filleuls' => $relations->filleulIds,
            'demandes' => $relations->demandeurIds,
            default => null,
        };
        $page = $users->search(GradeCode::tryFrom((string) $request->query('grade')), $request->query('q'), identifiantOnly: true, ids: $ids);

        return view('premium-member::index', [
            'members' => PremiumMemberViewModel::collection($page, fn (UserAuth $u) => new PremiumMemberViewModel($u, $relations)),
        ]);
    }

    public function show(Request $request, int $member, UserAuthRepository $users, UserProfileRepository $profiles, ListMemberRequestsAction $requests, UserGradeRepository $userGrades): View
    {
        /** @var UserAuth $premium */
        $premium = $request->user();
        $user = $users->findById($member) ?? abort(404);
        $user->load('profile.parrain');
        $relations = PremiumRelations::of($premium, $profiles, $requests);
        $related = $relations->seesContact($user->id);

        return view('premium-member::show', [
            'member' => (new PremiumMemberViewModel($user, $relations))->toArray(),
            // Historique des grades et demandes de statut : filleuls et demandeurs seulement.
            'history' => $related ? UserGradeBoViewModel::collection($userGrades->history($user->id))->toArray() : null,
            'requests' => $relations->isDemandeur($user->id)
                ? $requests->execute(ListMemberRequestsInput::fromArray(['premium_id' => $premium->id, 'requester_id' => $user->id]))
                    ->map(fn ($m) => ['id' => $m->id, 'memo' => $m->memo, 'envoye_le' => $m->envoye_le])->all()
                : [],
        ]);
    }

    public function create(): View
    {
        return view('premium-member::create');
    }

    /** Le premium crée un membre G ou M et en devient le parrain (le parrain envoyé par le formulaire est ignoré). */
    public function store(Request $request, CreateMemberAction $action): RedirectResponse
    {
        $member = $action->execute(CreateMemberInput::fromArray(
            ['parrain_id' => $request->user()->id] + $request->except('parrain_id', '_token'),
            $request->user(),
        ));

        return redirect()->route('bo.premium.members.show', $member->id)->with('status', 'Membre créé : vous êtes son parrain.');
    }

    public function changeGrade(Request $request, int $member, ChangeGradeAction $action): RedirectResponse
    {
        $grade = $action->execute(ChangeGradeInput::fromArray(['user_id' => $member, 'grade_code' => $request->input('grade_code')], $request->user()));

        return back()->with('status', 'Grade changé : '.__('member.grades.'.$grade->grade->code, [], 'fr').'.');
    }
}
