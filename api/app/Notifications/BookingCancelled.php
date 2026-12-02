<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email gửi khách khi đơn bị hủy (do khách tự hủy hoặc chủ sân hủy). */
class BookingCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing('court.venue');
        $byOwner = $b->cancelled_by === 'owner';

        $mail = (new MailMessage)
            ->subject("Đơn {$b->code} đã bị hủy")
            ->greeting("Chào {$notifiable->name},")
            ->line($byOwner
                ? "Chủ sân {$b->court->venue->name} đã hủy đơn {$b->code}."
                : "Bạn đã hủy đơn {$b->code} tại {$b->court->venue->name}.")
            ->line($b->starts_at->format('H:i').' – '.$b->ends_at->format('H:i').', ngày '.$b->starts_at->format('d/m/Y'));

        if ($byOwner && $b->cancel_reason) {
            $mail->line("Lý do: {$b->cancel_reason}");
        }

        return $mail
            ->line($b->refund_amount > 0
                ? 'Tiền cọc hoàn lại: '.number_format($b->refund_amount, 0, ',', '.').'đ.'
                : 'Đơn này không có tiền cọc được hoàn.')
            ->action('Tìm giờ khác', url('/#/venue/'.$b->court->venue_id));
    }
}
