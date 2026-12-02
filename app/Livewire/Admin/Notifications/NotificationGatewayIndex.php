<?php

namespace App\Livewire\Admin\Notifications;

use App\Models\NotificationLog;
use App\Services\Notifications\MultiChannelNotificationService;
use App\Services\Notifications\NotificationConfig;
use App\Support\UnitContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Gateway Notifikasi')]
class NotificationGatewayIndex extends Component
{
    use WithPagination;

    public string $activeTab = 'settings'; // settings | logs

    // Konfigurasi Gateway (Super Admin)
    public bool $notif_wa_enabled = true;
    public string $notif_wa_driver = 'log';
    public string $notif_wa_api_token = '';
    public string $notif_wa_endpoint = '';
    public string $notif_wa_sender = '';
    public bool $notif_email_enabled = true;

    // Toggle Event Otomatis
    public bool $notif_event_payment_approved = true;
    public bool $notif_event_payment_rejected = true;
    public bool $notif_event_payment_cash = true;
    public bool $notif_event_invoice_reminder = true;
    public bool $notif_event_ppdb_accepted = true;

    // Form Uji Coba
    public string $testChannel = 'whatsapp';
    public string $testTarget = '';

    // Filter Log
    public string $filterChannel = '';
    public string $filterStatus = '';
    public string $search = '';

    public function mount(NotificationConfig $config): void
    {
        $settings = $config->all();

        $this->notif_wa_enabled = $settings['notif_wa_enabled'];
        $this->notif_wa_driver = $settings['notif_wa_driver'];
        $this->notif_wa_api_token = $settings['notif_wa_api_token'];
        $this->notif_wa_endpoint = $settings['notif_wa_endpoint'];
        $this->notif_wa_sender = $settings['notif_wa_sender'];
        $this->notif_email_enabled = $settings['notif_email_enabled'];
        $this->notif_event_payment_approved = $settings['notif_event_payment_approved'];
        $this->notif_event_payment_rejected = $settings['notif_event_payment_rejected'];
        $this->notif_event_payment_cash = $settings['notif_event_payment_cash'];
        $this->notif_event_invoice_reminder = $settings['notif_event_invoice_reminder'];
        $this->notif_event_ppdb_accepted = $settings['notif_event_ppdb_accepted'];
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['settings', 'logs'], true) ? $tab : 'settings';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterChannel(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function saveSettings(NotificationConfig $config): void
    {
        abort_unless(auth()->user()?->isAnyAdmin(), 403, 'Akses ditolak.');

        $this->validate([
            'notif_wa_driver' => ['required', 'in:log,fonnte,wablas'],
            'notif_wa_api_token' => ['nullable', 'string', 'max:255'],
            'notif_wa_endpoint' => ['nullable', 'url', 'max:255'],
            'notif_wa_sender' => ['nullable', 'string', 'max:30'],
        ], [
            'notif_wa_driver.in' => 'Provider WhatsApp harus salah satu dari: Log (Simulasi), Fonnte, atau Wablas.',
            'notif_wa_endpoint.url' => 'Endpoint custom harus berupa URL yang valid (contoh: https://solo.wablas.com/api/send-message).',
        ]);

        $config->save([
            'notif_wa_enabled' => $this->notif_wa_enabled,
            'notif_wa_driver' => $this->notif_wa_driver,
            'notif_wa_api_token' => trim($this->notif_wa_api_token),
            'notif_wa_endpoint' => trim($this->notif_wa_endpoint),
            'notif_wa_sender' => trim($this->notif_wa_sender),
            'notif_email_enabled' => $this->notif_email_enabled,
            'notif_event_payment_approved' => $this->notif_event_payment_approved,
            'notif_event_payment_rejected' => $this->notif_event_payment_rejected,
            'notif_event_payment_cash' => $this->notif_event_payment_cash,
            'notif_event_invoice_reminder' => $this->notif_event_invoice_reminder,
            'notif_event_ppdb_accepted' => $this->notif_event_ppdb_accepted,
        ]);

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Konfigurasi Gateway Notifikasi & Event berhasil disimpan.',
        ]);
    }

    public function sendTest(MultiChannelNotificationService $service): void
    {
        abort_unless(auth()->user()?->isAnyAdmin(), 403, 'Akses ditolak.');

        $rules = [
            'testChannel' => ['required', 'in:whatsapp,email'],
            'testTarget' => $this->testChannel === 'email'
                ? ['required', 'email', 'max:150']
                : ['required', 'string', 'min:9', 'max:25'],
        ];

        $this->validate($rules, [
            'testTarget.required' => 'Nomor WhatsApp atau alamat Email tujuan wajib diisi.',
            'testTarget.email' => 'Masukkan alamat email yang valid.',
            'testTarget.min' => 'Nomor WhatsApp minimal 9 digit (contoh: 081234567890).',
        ]);

        $log = $service->sendTestNotification(
            channel: $this->testChannel,
            target: $this->testTarget,
            recipientName: auth()->user()?->name,
            unitId: UnitContext::activeUnitId(),
        );

        if ($log->status === NotificationLog::STATUS_SENT) {
            $this->dispatch('notify', [
                'type' => 'success',
                'message' => "Pesan uji coba ({$log->channel} / {$log->provider}) berhasil dikirim ke {$log->recipient_target}.",
            ]);
        } else {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Pengiriman uji coba gagal: ' . ($log->response_payload ?: 'Periksa kredensial gateway.'),
            ]);
        }
    }

    public function render()
    {
        $baseQuery = NotificationLog::forCurrentUser();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'sent' => (clone $baseQuery)->where('status', NotificationLog::STATUS_SENT)->count(),
            'queued' => (clone $baseQuery)->where('status', NotificationLog::STATUS_QUEUED)->count(),
            'failed' => (clone $baseQuery)->where('status', NotificationLog::STATUS_FAILED)->count(),
        ];

        $logs = (clone $baseQuery)
            ->with('unit')
            ->when($this->filterChannel !== '', fn ($q) => $q->where('channel', $this->filterChannel))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('recipient_name', 'like', $term)
                        ->orWhere('recipient_target', 'like', $term)
                        ->orWhere('message', 'like', $term);
                });
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.notifications.notification-gateway-index', [
            'stats' => $stats,
            'logs' => $logs,
            'mailDriver' => (string) config('mail.default', 'log'),
            'mailFrom' => (string) config('mail.from.address', 'hello@example.com'),
        ]);
    }
}
