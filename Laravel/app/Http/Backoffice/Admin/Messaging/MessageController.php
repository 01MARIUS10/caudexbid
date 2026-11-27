<?php

namespace App\Http\Backoffice\Admin\Messaging;

use App\Http\Backoffice\Admin\_Shared\MessageBoViewModel;
use App\Http\Controllers\Controller;
use App\Domain\Message\Actions\MarkMessageRead\MarkMessageReadAction;
use App\Domain\Message\Actions\MarkMessageRead\MarkMessageReadInput;
use App\Domain\Message\Actions\SendMessage\SendMessageAction;
use App\Domain\Message\Actions\SendMessage\SendMessageInput;
use App\Domain\Message\Models\Enums\MessageType;
use App\Domain\Message\Repository\MessageRepository;
use App\Domain\User\_UserAuth\Repository\UserAuthRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use Illuminate\Http\RedirectResponse;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tous les messages du site + envoi d'un message au nom de l'administrateur.
 */
class MessageController extends Controller
{
    public function index(Request $request, MessageRepository $messages, UserAuthRepository $users, ListMembersAction $listMembers): View
    {
        $page = $messages->search(
            MessageType::tryFrom((string) $request->query('type')),
            $request->integer('membre') ?: null,
        );
        $directory = MemberDirectory::forColumns($listMembers, $page, 'expediteur_id', 'destinataire_id');

        return view('admin-messaging::index', [
            'messages' => MessageBoViewModel::collection($page, fn ($m) => new MessageBoViewModel($m, $directory)),
            'types' => MessageType::cases(),
            'members' => $users->options(),
        ]);
    }

    public function create(Request $request, UserAuthRepository $users): View
    {
        return view('admin-messaging::create', [
            'expediteur' => $request->user()->identifiant,
            'members' => $users->options()->except($request->user()->id),
            'types' => MessageType::cases(),
        ]);
    }

    public function store(Request $request, SendMessageAction $action): RedirectResponse
    {
        $action->execute(SendMessageInput::fromArray($request->all(), $request->user()));

        return redirect()->route('bo.messages.index')->with('status', 'Message envoyé.');
    }

    public function markRead(Request $request, int $message, MarkMessageReadAction $action): RedirectResponse
    {
        $action->execute(MarkMessageReadInput::fromArray(['message_id' => $message], $request->user()->id));

        return back()->with('status', 'Message marqué comme lu.');
    }
}
