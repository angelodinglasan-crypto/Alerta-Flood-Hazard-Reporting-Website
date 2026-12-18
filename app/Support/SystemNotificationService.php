<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\SystemActivityNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\RfcComplianceException;

class SystemNotificationService
{
    public function send(User $recipient, SystemActivityNotification $notification): void
    {
        try {
            $recipient->notify($notification);
        } catch (TransportExceptionInterface|RfcComplianceException $exception) {
            Log::error('Unable to deliver a system notification email.', [
                'notification_event' => $notification->event,
                'recipient_id' => $recipient->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    public function sendTo(Builder $recipients, SystemActivityNotification $notification): void
    {
        $recipients->chunkById(100, function ($users) use ($notification): void {
            foreach ($users as $user) {
                $this->send($user, $notification);
            }
        });
    }

    public function notifyAdvisory(int $advisoryId, ?int $excludeUserId = null): void
    {
        $advisory = DB::table('advisories')
            ->where('id', $advisoryId)
            ->where('status', 'sent')
            ->whereNull('archived_at')
            ->first();

        if ($advisory === null) {
            return;
        }

        $recipients = User::query()->where('status', 'active');

        if ($advisory->audience_type === 'barangay') {
            $recipients->where('barangay', $advisory->audience_barangay);
        } elseif ($advisory->audience_type === 'sitio') {
            $recipients
                ->where('barangay', $advisory->audience_barangay)
                ->where('sitio', $advisory->audience_sitio);
        } elseif ($advisory->audience_type === null && $advisory->incident_report_id !== null) {
            $reporterId = DB::table('incident_reports')
                ->where('id', $advisory->incident_report_id)
                ->value('reporter_id');
            if ($reporterId === null) {
                return;
            }
            $recipients->where('users.id', $reporterId);
        } elseif ($advisory->audience_type !== 'everyone') {
            return;
        }

        if ($excludeUserId !== null) {
            $recipients->where('users.id', '!=', $excludeUserId);
        }

        $this->sendTo($recipients, new SystemActivityNotification(
            event: 'advisory_published',
            titleEn: $advisory->title_en,
            titleFil: $advisory->title_fil,
            bodyEn: $advisory->body_en,
            bodyFil: $advisory->body_fil,
            url: route('advisories.index'),
            referenceType: 'advisory',
            referenceId: $advisoryId,
        ));
    }
}
