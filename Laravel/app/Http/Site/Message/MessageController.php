<?php

namespace App\Http\Site\Message;

use App\Domain\Message\Actions\ListMessageRecipients\ListMessageRecipientsAction;
use App\Domain\Message\Actions\ListMessageRecipients\ListMessageRecipientsInput;
use App\Domain\Message\Actions\MarkMessageRead\MarkMessageReadAction;
use App\Domain\Message\Actions\MarkMessageRead\MarkMessageReadInput;
use App\Domain\Message\Actions\SendMessage\SendMessageAction;
use App\Domain\Message\Actions\SendMessage\SendMessageInput;
use App\Domain\Message\Repository\MessageRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Domain\User\_UserAuth\Models\UserAuth;
use App\Http\Controllers\Controller;
use App\Http\Site\_Shared\MemberShell;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menus « Messages reçus », « Messages envoyés » et « Envoyer un message » du site.
 * Règles (qui écrit à qui, demande de statut) : SendMessageValidation ; destinataires proposés : ListMessageRecipientsAction.
 */
class MessageController extends Controller
{
    public function inbox(Request $request, MemberShell $shell, MessageRepository $messages, ListMembersAction $members): View
    {
        return $this->box('inbox', $request->user(), $shell, $messages->inbox($request->user()->id), $members);
    }

    public function outbox(Request $request, MemberShell $shell, MessageRepository $messages, ListMembersAction $members): View
    {
        return $this->box('outbox', $request->user(), $shell, $messages->outbox($request->user()->id), $members);
    }

    /** Lecture d'un message (expéditeur ou destinataire seulement) ; le destinataire le marque lu en l'ouvrant. */
    public function show(Request $request, int $message, MemberShell $shell, MessageRepository $messages, MarkMessageReadAction $markRead, ListMembersAction $members): View
    {
        /** @var UserAuth $user */
        $user = $request->user();
        $model = $messages->find($message);
        abort_if(! $model || ! in_array($user->id, [$model->expediteur_id, $model->destinataire_id], true), 404);

        if ($model->destinataire_id === $user->id && $model->lu_le === null) {
            $model = $markRead->execute(new MarkMessageReadInput($user->id, $model->id));
        }

        return view('message::show', [
            ...$shell->data($user),
            'active' => $model->destinataire_id === $user->id ? 'inbox' : 'outbox',
            'message' => (new MessageViewModel($model, $user, MemberDirectory::forColumns($members, [$model], 'expediteur_id', 'destinataire_id')))->toArray(),
        ]);
    }

    /** Écrire : ?a={id} présélectionne le destinataire, ?type= le type (ex. demande de statut). */
    public function create(Request $request, MemberShell $shell, ListMessageRecipientsAction $recipients): View
    {
        /** @var UserAuth $user */
        $user = $request->user();

        return view('message::create', [
            ...$shell->data($user),
            'form' => (new MessageFormViewModel(
                $user,
                $recipients->execute(new ListMessageRecipientsInput($user)),
                $request->integer('a') ?: null,
                $request->query('type'),
            ))->toArray(),
        ]);
    }

    public function store(Request $request, SendMessageAction $action): RedirectResponse
    {
        $action->execute(SendMessageInput::fromArray($request->only('destinataire_id', 'type', 'memo'), $request->user()));

        return redirect()->route('site.messages.outbox')->with('success', __('message.sent'));
    }

    private function box(string $box, UserAuth $user, MemberShell $shell, LengthAwarePaginator $page, ListMembersAction $members): View
    {
        $directory = MemberDirectory::forColumns($members, $page->getCollection(), 'expediteur_id', 'destinataire_id');

        return view('message::index', [
            ...$shell->data($user),
            'box' => $box,
            'messages' => MessageViewModel::collection($page, fn ($m) => new MessageViewModel($m, $user, $directory)),
        ]);
    }
}
