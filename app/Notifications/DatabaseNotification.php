<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DatabaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Le titre de la notification
     *
     * @var string
     */
    public $titre;

    /**
     * Le message de la notification
     *
     * @var string
     */
    public $message;

    /**
     * Le type de notification (info, success, warning, error)
     *
     * @var string
     */
    public $type;

    /**
     * L'URL de l'action associée
     *
     * @var string|null
     */
    public $url;

    /**
     * Les données supplémentaires
     *
     * @var array
     */
    public $data;

    /**
     * Create a new notification instance.
     *
     * @param string $titre
     * @param string $message
     * @param string $type
     * @param string|null $url
     * @param array $data
     * @return void
     */
    public function __construct($titre, $message, $type = 'info', $url = null, $data = [])
    {
        $this->titre = $titre;
        $this->message = $message;
        $this->type = $type;
        $this->url = $url;
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $mail = (new MailMessage)
            ->subject($this->titre)
            ->line($this->message);

        if ($this->url) {
            $mail->action('Voir', url($this->url));
        }

        return $mail;
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'titre' => $this->titre,
            'message' => $this->message,
            'type' => $this->type,
            'url' => $this->url,
            'data' => $this->data,
            'time' => now()->toDateTimeString(),
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toBroadcast($notifiable)
    {
        return [
            'id' => $this->id,
            'type' => get_class($this),
            'data' => $this->toArray($notifiable),
            'read_at' => null,
            'created_at' => now()->toDateTimeString(),
        ];
    }
}
