<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\Company;
use App\Models\SupportTicketAttachment;
use App\Models\User;
use App\Notifications\SupportTicketReplied;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $staff = $this->isStaff($request->user());
        $query = SupportTicket::with(['company', 'opener', 'assignee'])->latest('last_message_at');

        if (! $staff) {
            $query->where('company_id', $this->companyId($request->user()));
            if ($this->isDriver($request->user())) {
                $query->where('opened_by', $request->user()->id);
            }
        }

        if ($request->filled('status') && array_key_exists($request->status, SupportTicket::STATUS_LABELS)) {
            $query->where('status', $request->status);
        }

        $tickets = $query->paginate(20)->withQueryString();

        return view('admin.supportTickets.index', [
            'tickets' => $tickets,
            'statuses' => SupportTicket::STATUS_LABELS,
            'isStaff' => $staff,
        ]);
    }

    public function create(Request $request)
    {
        $staff = $this->isStaff($request->user());
        abort_unless($staff || $this->companyId($request->user()), 403, 'O utilizador não está associado a uma empresa.');

        return view('admin.supportTickets.create', [
            'isStaff' => $staff,
            'companies' => $staff ? Company::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function store(Request $request)
    {
        if ($this->isStaff($request->user())) {
            $validated = $request->validate([
                'company_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('companies', 'id')->whereNull('deleted_at')],
            ]);
            $companyId = (int) $validated['company_id'];
        } else {
            $companyId = $this->companyId($request->user());
        }
        abort_unless($companyId, 403, 'O utilizador não está associado a uma empresa.');
        $ticket = $this->createTicket($request, $companyId);

        return redirect()->route('admin.support-tickets.show', $ticket)
            ->with('message', 'Ticket aberto. A equipa técnica foi notificada.');
    }

    public function storeMobile(Request $request)
    {
        $companyId = $request->user()->driver()->whereNotNull('company_id')->value('company_id');
        abort_unless($companyId, 403, 'A conta não está associada a um motorista de uma empresa.');

        $ticket = $this->createTicket($request, (int) $companyId);

        return response()->json(['number' => $ticket->number], 201);
    }

    private function createTicket(Request $request, int $companyId): SupportTicket
    {
        $data = $this->validateMessage($request, true);

        return DB::transaction(function () use ($request, $companyId, $data) {
            $ticket = SupportTicket::create([
                'company_id' => $companyId,
                'opened_by' => $request->user()->id,
                'subject' => $data['subject'],
                'status' => SupportTicket::STATUS_AWAITING_TECHNICAL,
                'last_message_at' => now(),
            ]);
            $message = $ticket->messages()->create([
                'sender_id' => $request->user()->id,
                'message' => $data['message'],
            ]);
            $this->storeAttachments($request, $message);
            return $ticket;
        });
    }

    public function show(Request $request, SupportTicket $supportTicket)
    {
        $this->authorizeTicket($request->user(), $supportTicket);
        $supportTicket->load(['company', 'opener', 'assignee', 'messages.sender.roles', 'messages.attachments']);

        return view('admin.supportTickets.show', [
            'ticket' => $supportTicket,
            'isStaff' => $this->isStaff($request->user()),
            'admins' => $this->admins(),
        ]);
    }

    public function reply(Request $request, SupportTicket $supportTicket)
    {
        $this->authorizeTicket($request->user(), $supportTicket);
        abort_if($supportTicket->status === SupportTicket::STATUS_CLOSED, 422, 'Este ticket está encerrado.');
        $data = $this->validateMessage($request);
        // Staff opening their own request act as requester in that conversation.
        $staff = $this->isStaff($request->user())
            && (int) $supportTicket->opened_by !== (int) $request->user()->id;

        DB::transaction(function () use ($request, $supportTicket, $data, $staff) {
            $message = $supportTicket->messages()->create([
                'sender_id' => $request->user()->id,
                'message' => $data['message'],
            ]);
            $this->storeAttachments($request, $message);
            $supportTicket->update([
                'assigned_to' => $staff ? ($supportTicket->assigned_to ?: $request->user()->id) : $supportTicket->assigned_to,
                'status' => $staff ? SupportTicket::STATUS_AWAITING_CUSTOMER : SupportTicket::STATUS_AWAITING_TECHNICAL,
                'last_message_at' => now(),
            ]);
        });

        if ($staff && config('support.email_notifications')) {
            try {
                $customer = $supportTicket->opener;
                if (!$customer || !filter_var($customer->email, FILTER_VALIDATE_EMAIL)) {
                    throw new \RuntimeException('O autor do ticket nao tem um email valido.');
                }
                $customer->notify(new SupportTicketReplied($supportTicket));
            } catch (\Throwable $e) {
                \Log::warning('Falha ao notificar cliente de resposta ao ticket.', [
                    'ticket_id' => $supportTicket->id,
                    'exception_type' => get_class($e),
                ]);
                return back()->with('message', 'Resposta guardada.')
                    ->with('error_message', 'Não foi possível enviar o aviso por email ao cliente. A resposta ficou disponível no ticket.');
            }
        }

        return back()->with('message', 'Resposta enviada.');
    }

    public function assign(Request $request, SupportTicket $supportTicket)
    {
        abort_unless($this->isStaff($request->user()), 403);
        $request->validate(['assigned_to' => ['nullable', 'integer', 'exists:users,id']]);
        if ($request->filled('assigned_to')) {
            abort_unless($this->isStaff(User::findOrFail($request->assigned_to)), 422, 'Selecione um administrador.');
        }
        $supportTicket->update(['assigned_to' => $request->assigned_to]);

        return back()->with('message', 'Responsável atualizado.');
    }

    public function close(Request $request, SupportTicket $supportTicket)
    {
        $this->authorizeTicket($request->user(), $supportTicket);
        if ($supportTicket->status !== SupportTicket::STATUS_CLOSED) {
            $supportTicket->update([
                'status' => SupportTicket::STATUS_CLOSED,
                'closed_by' => $request->user()->id,
                'closed_at' => now(),
            ]);
        }

        return back()->with('message', 'Ticket encerrado.');
    }

    public function attachment(Request $request, SupportTicketAttachment $attachment)
    {
        $attachment->load('message.ticket');
        $this->authorizeTicket($request->user(), $attachment->message->ticket);
        $disk = Storage::disk('local');
        if (! $disk->fileExists($attachment->path)) {
            abort_unless(
                $request->isMethod('GET')
                && in_array($request->getHost(), ['localhost', '127.0.0.1', '::1', '[::1]'], true)
                && in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true),
                404
            );

            return app(\App\Services\ProductionTicketImage::class)->response($attachment->path);
        }

        $name = str_replace(['/', '\\', "\r", "\n"], '_', $attachment->original_name);
        $fallbackName = str_replace(['%', '/', '\\'], '_', Str::ascii($name)) ?: 'anexo';
        $disposition = HeaderUtils::makeDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            $name,
            $fallbackName
        );

        return response()->file($disk->path($attachment->path), [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => $disposition,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function validateMessage(Request $request, bool $withSubject = false): array
    {
        $rules = [
            'message' => ['required', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ];
        if ($withSubject) $rules['subject'] = ['required', 'string', 'max:160'];
        return $request->validate($rules);
    }

    private function storeAttachments(Request $request, $message): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $path = $file->storeAs('support-tickets/'.$message->support_ticket_id, Str::uuid().'.'.$file->extension(), 'local');
            $message->attachments()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }

    private function authorizeTicket(User $user, SupportTicket $ticket): void
    {
        if ($this->isStaff($user)) {
            return;
        }

        $sameCompany = (int) $ticket->company_id === (int) $this->companyId($user);
        $canSeeTicket = ! $this->isDriver($user) || (int) $ticket->opened_by === (int) $user->id;

        abort_unless($sameCompany && $canSeeTicket, 403);
    }

    private function companyId(User $user): ?int
    {
        return optional($user->company)->id
            ?: $user->driver()->whereNotNull('company_id')->value('company_id');
    }

    private function isDriver(User $user): bool
    {
        return $user->hasRole('Driver')
            || (! $user->company()->exists() && $user->driver()->exists());
    }

    private function isStaff(?User $user): bool
    {
        return $user
            && ($user->hasRole('Admin') || $user->hasRole('Gestor'))
            && ! $user->company()->exists();
    }

    private function admins()
    {
        return User::whereDoesntHave('company')
            ->whereHas('roles', fn ($query) => $query->whereIn('title', ['Admin', 'Gestor']))
            ->orderBy('name')->get(['id', 'name']);
    }
}
