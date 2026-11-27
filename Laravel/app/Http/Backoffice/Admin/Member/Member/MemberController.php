<?php

namespace App\Http\Backoffice\Admin\Member\Member;

use App\Http\Backoffice\Admin\_Shared\MessageBoViewModel;
use App\Http\Backoffice\_Shared\ProductBoViewModel;
use App\Http\Backoffice\Admin\Member\Member\SponsoredMemberBoViewModel;
use App\Http\Backoffice\_Shared\UserGradeBoViewModel;
use App\Http\_Shared\GradeViewModel;
use App\Http\Backoffice\Admin\_Shared\MemberBoViewModel;
use App\Http\Controllers\Controller;
use App\Domain\Message\Repository\MessageRepository;
use App\Domain\Product\Repository\ProductRepository;
use App\Domain\User\_UserAuth\Actions\CreateMember\CreateMemberAction;
use App\Domain\User\_UserAuth\Actions\CreateMember\CreateMemberInput;
use App\Domain\User\_UserAuth\Repository\UserAuthRepository;
use App\Domain\User\_UserGrad\Models\Enums\GradeCode;
use App\Domain\User\_UserGrad\Repository\GradeRepository;
use App\Domain\User\_UserGrad\Repository\UserGradeRepository;
use App\Domain\User\_UserProfil\Repository\UserProfileRepository;
use Illuminate\Http\RedirectResponse;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Membres : liste, fiche, création.
 */
class MemberController extends Controller
{
    public function index(Request $request, UserAuthRepository $users, GradeRepository $grades): View
    {
        $grade = GradeCode::tryFrom((string) $request->query('grade'));

        return view('admin-member::index', [
            'members' => MemberBoViewModel::collection($users->search($grade, $request->query('q'))),
            'grades' => GradeViewModel::collection($grades->all()),
        ]);
    }

    public function create(UserAuthRepository $users, GradeRepository $grades): View
    {
        return view('admin-member::create', [
            'grades' => GradeViewModel::collection($grades->all()),
            'premiums' => $users->options(GradeCode::Premium),
        ]);
    }

    public function store(Request $request, CreateMemberAction $action): RedirectResponse
    {
        $member = $action->execute(CreateMemberInput::fromArray($request->all(), $request->user()));

        return redirect()->route('bo.members.show', $member->id)->with('status', 'Membre créé.');
    }

    public function show(
        int $member,
        UserAuthRepository $users,
        UserProfileRepository $profiles,
        UserGradeRepository $userGrades,
        GradeRepository $grades,
        ProductRepository $products,
        MessageRepository $messages,
        ListMembersAction $listMembers,
    ): View {
        $user = $users->findById($member) ?? abort(404);
        $user->load('profile.parrain', 'preference');
        $unsettled = $products->unsettled([$user->id]);
        $page = $messages->search(membreId: $user->id, perPage: 10);
        $winners = MemberDirectory::load($listMembers, $unsettled->flatMap(fn ($p) => [$p->auteur_prix_actuel_id, $p->achat?->acheteur_id]));
        $correspondents = MemberDirectory::forColumns($listMembers, $page, 'expediteur_id', 'destinataire_id');

        return view('admin-member::show', [
            'member' => MemberBoViewModel::make($user),
            'history' => UserGradeBoViewModel::collection($userGrades->history($user->id)),
            'grades' => GradeViewModel::collection($grades->all()),
            'filleuls' => SponsoredMemberBoViewModel::collection($profiles->sponsored($user->id)),
            'nonSoldes' => ProductBoViewModel::collection($unsettled, fn ($p) => new ProductBoViewModel($p, $winners)),
            'messages' => MessageBoViewModel::collection($page, fn ($m) => new MessageBoViewModel($m, $correspondents)),
        ]);
    }
}
