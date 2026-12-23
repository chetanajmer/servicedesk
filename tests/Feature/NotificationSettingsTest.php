<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validSettings(array $overrides = []): array
    {
        return [
            'alerts_popup' => '1',
            'alerts_sound' => '1',
            'alerts_desktop' => '0',
            'alerts_sound_type' => 'bell',
            'alerts_volume' => 40,
            'alerts_repeat' => 3,
            'alerts_poll_seconds' => 10,
            'alerts_ring_new_ticket' => '1',
            'alerts_ring_assigned' => '1',
            'alerts_ring_status' => '0',
            'alerts_ring_reply' => '0',
            'mail_enabled' => '1',
            'mail_event_new_ticket' => '1',
            'mail_event_assigned' => '1',
            'mail_event_status' => '0',
            'mail_event_reply' => '1',
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'helpdesk@example.com',
            'mail_password' => 'secret-app-password',
            'mail_from_address' => 'helpdesk@example.com',
            'mail_from_name' => 'Company Helpdesk',
            ...$overrides,
        ];
    }

    public function test_only_admins_can_manage_settings(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))->assertOk()->assertSee('SMTP server');
    }

    public function test_admin_saves_settings_and_smtp_password_is_encrypted_and_kept(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.update'), $this->validSettings())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('bell', Setting::value('alerts.sound_type'));
        $this->assertSame(40, Setting::value('alerts.volume'));
        $this->assertFalse(Setting::value('alerts.desktop'));
        $this->assertSame('secret-app-password', Setting::value('mail.password'));
        $this->assertNotSame('secret-app-password', DB::table('settings')->where('key', 'mail.password')->value('value'));

        $config = Setting::alertConfig();
        $this->assertSame(['new_ticket', 'assigned'], $config['ringEvents']);
        $this->assertSame(10, $config['pollSeconds']);

        // Saving again with an empty password keeps the stored one.
        $this->actingAs($admin)->put(route('admin.settings.update'), $this->validSettings(['mail_password' => '']));
        $this->assertSame('secret-app-password', Setting::value('mail.password'));

        Setting::applyMailConfig();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame('Company Helpdesk', config('mail.from.name'));
    }

    public function test_smtp_host_is_required_when_using_smtp(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), $this->validSettings(['mail_host' => '']))
            ->assertSessionHasErrors('mail_host');
    }

    public function test_poll_returns_only_new_notifications_with_their_event(): void
    {
        $department = Department::factory()->create();
        $head = User::factory()->headOf($department)->create();
        $employee = User::factory()->create();
        $ticket = Ticket::factory()->for($department)->for($employee, 'requester')->create();

        $this->travel(-5)->minutes();
        $ticket->notifyUsers([$head], 'Old', 'Old notification', 'reply');
        $this->travelBack();
        $since = now()->subSeconds(2)->toIso8601String();

        $ticket->notifyUsers([$head], 'New ticket in IT', 'Please assign', 'new_ticket');

        $response = $this->actingAs($head)->getJson(route('notifications.poll', ['after' => $since]))->assertOk();

        $response->assertJsonPath('unread', 2)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.event', 'new_ticket')
            ->assertJsonPath('items.0.title', 'New ticket in IT')
            ->assertJsonPath('items.0.ticket_number', $ticket->ticket_number);
    }

    public function test_email_follows_the_per_event_setting(): void
    {
        $this->withoutDefer();
        Notification::fake();

        Setting::store(['mail.enabled' => true, 'mail.event.status' => false, 'mail.event.new_ticket' => true]);

        $user = User::factory()->create();
        $ticket = Ticket::factory()->create();

        $ticket->notifyUsers([$user], 'Status', 'Changed', 'status');
        Notification::assertSentTo($user, TicketNotification::class, fn ($n, array $channels) => $channels === ['database']);
        Notification::assertNotSentTo($user, TicketNotification::class, fn ($n, array $channels) => in_array('mail', $channels, true));

        $ticket->notifyUsers([$user], 'New', 'New ticket', 'new_ticket');
        Notification::assertSentTo($user, TicketNotification::class, fn ($n, array $channels) => $channels === ['mail'] && $n->event === 'new_ticket');
    }

    public function test_master_switch_disables_all_email(): void
    {
        $this->withoutDefer();
        Notification::fake();
        Setting::store(['mail.enabled' => false]);

        $user = User::factory()->create();
        Ticket::factory()->create()->notifyUsers([$user], 'New', 'New ticket', 'new_ticket');

        Notification::assertNotSentTo($user, TicketNotification::class, fn ($n, array $channels) => in_array('mail', $channels, true));
    }
}
