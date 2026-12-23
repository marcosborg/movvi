<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\User;
use App\Notifications\SupportTicketReplied;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use DatabaseTransactions;

    private function attachmentFixture(): array
    {
        Storage::fake('local');
        $user = User::create(['name' => 'Ticket Admin', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'test']);
        $user->roles()->attach(Role::firstOrCreate(['title' => 'Admin']));
        $company = Company::create([
            'name' => 'Attachment Company', 'vat' => uniqid('vat-'), 'address' => 'Test',
            'zip' => '0000-000', 'location' => 'Test', 'email' => uniqid().'@example.test',
            'user_id' => $user->id,
        ]);
        $ticket = SupportTicket::create([
            'company_id' => $company->id,
            'opened_by' => $user->id,
            'subject' => 'Anexo',
            'status' => SupportTicket::STATUS_AWAITING_TECHNICAL,
        ]);
        $message = $ticket->messages()->create(['sender_id' => $user->id, 'message' => 'Imagem anexa.']);
        $path = 'support-tickets/'.$ticket->id.'/capture.png';
        Storage::disk('local')->put($path, 'fake-png');
        $attachment = SupportTicketAttachment::create([
            'support_ticket_message_id' => $message->id,
            'path' => $path,
            'original_name' => 'Captura de ecrã.png',
            'mime_type' => 'image/png',
            'size' => 8,
        ]);

        return [$user, $attachment];
    }

    public function test_authorized_user_can_open_attachment_with_accented_filename_inline(): void
    {
        [$user, $attachment] = $this->attachmentFixture();
        Http::fake();
        $response = $this->actingAs($user)
            ->get(route('admin.support-tickets.attachment', $attachment, false));

        $response->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('x-content-type-options', 'nosniff');
        $this->assertStringContainsString('inline;', $response->headers->get('content-disposition'));
        $this->assertStringContainsString("filename*=utf-8''Captura%20de%20ecr%C3%A3.png", $response->headers->get('content-disposition'));
        Http::assertNothingSent();
    }

    public function test_local_pdf_with_percent_and_accents_does_not_use_remote_reader(): void
    {
        [$user, $attachment] = $this->attachmentFixture();
        Http::fake();
        $attachment->update(['mime_type' => 'application/pdf', 'original_name' => 'Revisão 100%.pdf',
            'path' => 'support-tickets/'.$attachment->message->support_ticket_id.'/report.pdf']);
        Storage::disk('local')->put($attachment->path, '%PDF-test');
        $url = 'http://localhost'.route('admin.support-tickets.attachment', $attachment, false);
        $response = $this->actingAs($user)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('Revis%C3%A3o%20100%25.pdf', $response->headers->get('content-disposition'));
        Storage::disk('local')->delete($attachment->path);
        $this->get($url)->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_only_authorized_local_requests_can_fetch_missing_images(): void
    {
        [$user, $attachment] = $this->attachmentFixture();
        $other = User::create(['name' => 'Other', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'test']);
        config(['support.production_image_key' => str_repeat('a', 64), 'app.production_url' => 'https://movvi.com.pt']);
        Http::fake(['movvi.com.pt/*' => Http::response('remote', 200, ['Content-Type' => 'image/png'])]);
        $attachment->update(['path' => 'support-tickets/'.$attachment->message->support_ticket_id.'/'.\Illuminate\Support\Str::uuid().'.png']);
        $path = route('admin.support-tickets.attachment', $attachment, false);
        $this->actingAs($other)->get('http://localhost'.$path)->assertForbidden();
        $this->actingAs($user)->get('https://movvi.com.pt'.$path)->assertNotFound();
        Http::assertNothingSent();
        $this->get('http://localhost'.$path)->assertOk()->assertContent('remote');
        Http::assertSentCount(1);
    }

    public function test_customer_and_admin_can_converse_and_close_ticket(): void
    {
        Notification::fake();
        config(['support.email_notifications' => true]);
        $customer = User::create(['name' => 'Ticket Customer', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'test']);
        $company = Company::create([
            'name' => 'Ticket Company', 'vat' => uniqid('vat-'), 'address' => 'Test',
            'zip' => '0000-000', 'location' => 'Test', 'email' => uniqid().'@example.test',
            'user_id' => $customer->id,
        ]);
        $admin = User::create(['name' => 'Ticket Admin', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'test']);
        $adminRole = Role::firstOrCreate(['title' => 'Admin']);
        $customer->roles()->attach($adminRole);
        $admin->roles()->attach($adminRole);

        $this->actingAs($customer)->post(route('admin.support-tickets.store'), [
            'subject' => 'Erro no relatório',
            'message' => 'O valor apresentado não está correto.',
        ])->assertRedirect();

        $ticket = SupportTicket::where('company_id', $company->id)->firstOrFail();
        $this->assertSame(SupportTicket::STATUS_AWAITING_TECHNICAL, $ticket->status);

        $this->actingAs($admin)->post(route('admin.support-tickets.reply', $ticket), [
            'message' => 'Estamos a analisar.',
        ])->assertRedirect();
        $this->assertSame(SupportTicket::STATUS_AWAITING_CUSTOMER, $ticket->fresh()->status);
        $this->assertSame($admin->id, $ticket->fresh()->assigned_to);
        Notification::assertSentTo($customer, SupportTicketReplied::class, function ($notification) use ($ticket, $customer) {
            $mail = $notification->toMail($customer);
            $this->assertSame(route('admin.support-tickets.show', $ticket), $mail->actionUrl);
            $this->assertStringContainsString($ticket->number, $mail->subject);
            $this->assertStringContainsString('Ver e responder ao ticket', $mail->render());
            return true;
        });
        Notification::assertCount(1);

        config(['support.email_notifications' => false]);
        $this->actingAs($admin)->post(route('admin.support-tickets.reply', $ticket), [
            'message' => 'Resposta na sandbox, sem email.',
        ])->assertRedirect();
        Notification::assertCount(1);
        config(['support.email_notifications' => true]);

        $this->actingAs($customer)->post(route('admin.support-tickets.reply', $ticket), [
            'message' => 'Obrigado, envio mais informação.',
        ])->assertRedirect();
        $this->assertSame(SupportTicket::STATUS_AWAITING_TECHNICAL, $ticket->fresh()->status);
        Notification::assertCount(1);

        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->actingAs($admin)->post(route('admin.support-tickets.reply', $ticket), [
            'message' => 'Esta resposta persiste mesmo se o email falhar.',
        ])->assertRedirect()->assertSessionHas('error_message');
        $this->assertTrue($ticket->messages()->where('message', 'Esta resposta persiste mesmo se o email falhar.')->exists());

        $this->actingAs($customer)->patch(route('admin.support-tickets.close', $ticket))->assertRedirect();
        $this->assertSame(SupportTicket::STATUS_CLOSED, $ticket->fresh()->status);
        $this->assertSame($customer->id, $ticket->fresh()->closed_by);
        $this->actingAs($admin)->post(route('admin.support-tickets.reply', $ticket), [
            'message' => 'Nao enviar num ticket encerrado.',
        ])->assertStatus(422);
    }

    public function test_customer_cannot_see_another_company_ticket(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'owner']);
        $other = User::create(['name' => 'Other', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'other']);
        $ownerCompany = Company::create(['name' => 'Owner Co', 'vat' => uniqid('vat-'), 'address' => 'X', 'zip' => '0', 'location' => 'X', 'email' => uniqid().'@x.test', 'user_id' => $owner->id]);
        Company::create(['name' => 'Other Co', 'vat' => uniqid('vat-'), 'address' => 'X', 'zip' => '0', 'location' => 'X', 'email' => uniqid().'@x.test', 'user_id' => $other->id]);
        $ticket = SupportTicket::create(['company_id' => $ownerCompany->id, 'opened_by' => $owner->id, 'subject' => 'Private', 'status' => SupportTicket::STATUS_AWAITING_TECHNICAL]);

        $this->actingAs($other)->get(route('admin.support-tickets.show', $ticket))->assertForbidden();
    }
    public function test_staff_can_open_and_follow_their_own_request(): void
    {
        Notification::fake();
        config(['support.email_notifications' => true]);
        $staff = User::create(['name' => 'Staff Requester', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'test']);
        $responder = User::create(['name' => 'Responder', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'test']);
        $role = Role::firstOrCreate(['title' => 'Admin']);
        $staff->roles()->attach($role);
        $responder->roles()->attach($role);
        $company = Company::create(['name' => 'Staff Company', 'vat' => uniqid('vat-'), 'address' => 'X', 'zip' => '0', 'location' => 'X', 'email' => uniqid().'@example.test']);
        $this->actingAs($staff)->get(route('admin.support-tickets.index'))->assertOk()->assertSee('Abrir ticket');
        $this->get(route('admin.support-tickets.create'))->assertOk()->assertSee('Staff Company');
        $body = ['subject' => 'Pedido da equipa', 'message' => 'Preciso de ajuda.'];
        $this->postJson(route('admin.support-tickets.store'), $body)->assertUnprocessable();
        $this->postJson(route('admin.support-tickets.store'), $body + ['company_id' => 99999999])->assertUnprocessable();
        $this->post(route('admin.support-tickets.store'), $body + ['company_id' => $company->id])->assertRedirect();
        $ticket = SupportTicket::where('opened_by', $staff->id)->firstOrFail();
        $this->assertEquals($company->id, $ticket->company_id);
        $this->assertEquals($staff->id, $ticket->messages->first()->sender_id);
        $this->assertSame(SupportTicket::STATUS_AWAITING_TECHNICAL, $ticket->status);
        $this->assertNull($ticket->assigned_to);
        $this->actingAs($responder)->post(route('admin.support-tickets.reply', $ticket), ['message' => 'Resposta técnica.'])->assertRedirect();
        Notification::assertSentTo($staff, SupportTicketReplied::class);
        $this->assertSame(SupportTicket::STATUS_AWAITING_CUSTOMER, $ticket->fresh()->status);
        $this->actingAs($staff)->post(route('admin.support-tickets.reply', $ticket), ['message' => 'Mais informação.'])->assertRedirect();
        $this->assertSame(SupportTicket::STATUS_AWAITING_TECHNICAL, $ticket->fresh()->status);
        $this->assertEquals($responder->id, $ticket->fresh()->assigned_to);
        Notification::assertCount(1);
    }

    public function test_customer_cannot_choose_another_company_when_opening_ticket(): void
    {
        $customer = User::create(['name' => 'Customer', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'test']);
        $company = Company::create(['name' => 'Own Company', 'vat' => uniqid('vat-'), 'address' => 'X', 'zip' => '0', 'location' => 'X', 'email' => uniqid().'@example.test', 'user_id' => $customer->id]);
        $this->actingAs($customer)->post(route('admin.support-tickets.store'), [
            'subject' => 'Pedido', 'message' => 'Ajuda', 'company_id' => 99999999,
        ])->assertRedirect();
        $this->assertEquals($company->id, SupportTicket::where('opened_by', $customer->id)->firstOrFail()->company_id);
    }

    public function test_driver_can_open_and_only_see_own_company_tickets(): void
    {
        $owner = User::create(['name' => 'Company Owner', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'owner']);
        $company = Company::create(['name' => 'Driver Company', 'vat' => uniqid('vat-'), 'address' => 'X', 'zip' => '0', 'location' => 'X', 'email' => uniqid().'@example.test', 'user_id' => $owner->id]);
        $driverRole = Role::firstOrCreate(['title' => 'Driver']);

        $first = User::create(['name' => 'First Driver', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'first']);
        $second = User::create(['name' => 'Second Driver', 'email' => uniqid().'@example.test', 'password' => 'secret', 'verified' => 1, 'verification_token' => 'second']);
        $first->roles()->attach($driverRole);
        $second->roles()->attach($driverRole);
        Driver::create(['user_id' => $first->id, 'company_id' => $company->id, 'code' => uniqid('driver-'), 'name' => $first->name]);
        Driver::create(['user_id' => $second->id, 'company_id' => $company->id, 'code' => uniqid('driver-'), 'name' => $second->name]);

        $this->actingAs($first)->post(route('admin.support-tickets.store'), [
            'subject' => 'Pedido do primeiro motorista',
            'message' => 'Preciso de ajuda.',
            'company_id' => 99999999,
        ])->assertRedirect();
        $firstTicket = SupportTicket::where('opened_by', $first->id)->firstOrFail();
        $this->assertSame($company->id, $firstTicket->company_id);

        $mobileRoute = route('api.mobile.driver.supportTickets.store');
        $this->actingAs($owner, 'sanctum')->postJson($mobileRoute, [
            'subject' => 'Sem perfil de motorista',
            'message' => 'Preciso de ajuda.',
        ])->assertForbidden();

        $response = $this->actingAs($first, 'sanctum')->postJson($mobileRoute, [
            'subject' => 'Retificação de lançamento',
            'message' => 'Peço que confirmem o lançamento da última semana.',
            'company_id' => 99999999,
        ])->assertCreated();
        $mobileTicket = SupportTicket::where('subject', 'Retificação de lançamento')->firstOrFail();
        $response->assertJsonPath('number', $mobileTicket->number);
        $this->assertSame($company->id, $mobileTicket->company_id);
        $this->assertSame($first->id, $mobileTicket->opened_by);
        $this->assertSame(SupportTicket::STATUS_AWAITING_TECHNICAL, $mobileTicket->status);

        $secondTicket = SupportTicket::create([
            'company_id' => $company->id,
            'opened_by' => $second->id,
            'subject' => 'Pedido privado do segundo motorista',
            'status' => SupportTicket::STATUS_AWAITING_TECHNICAL,
        ]);

        $this->actingAs($first)->get(route('admin.support-tickets.index'))
            ->assertOk()
            ->assertSee($firstTicket->subject)
            ->assertDontSee($secondTicket->subject);
        $this->get(route('admin.support-tickets.show', $secondTicket))->assertForbidden();

        $this->actingAs($owner)->get(route('admin.support-tickets.index'))
            ->assertOk()
            ->assertSee($firstTicket->subject)
            ->assertSee($mobileTicket->subject)
            ->assertSee($secondTicket->subject);
    }

}
