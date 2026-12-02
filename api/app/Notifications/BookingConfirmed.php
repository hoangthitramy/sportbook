<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email gửi khách khi đơn đã đặt cọc xong. Chạy qua queue, sau khi transaction commit. */
class BookingConfirmed extends Notification implements ShouldQueue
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

        return (new MailMessage)
            ->subject("Xác nhận đặt sân {$b->code}")
            ->greeting("Chào {$notifiable->name},")
            ->line("Đơn {$b->code} đã được xác nhận.")
            ->line("{$b->court->venue->name} · {$b->court->name}")
            ->line($b->starts_at->format('H:i').' – '.$b->ends_at->format('H:i').', ngày '.$b->starts_at->format('d/m/Y'))
            ->line('Đã đặt cọc '.number_format($b->deposit_amount, 0, ',', '.').'đ. Trả tại sân '.number_format($b->total_price - $b->deposit_amount, 0, ',', '.').'đ.')
            ->action('Xem vé đặt sân', url('/#/booking/'.$b->id))
            ->line('Hủy trước '.config('booking.free_cancel_hours').' giờ để được hoàn toàn bộ tiền cọc.');
    }
}
