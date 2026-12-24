<?php

namespace App\Notifications;

use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProposalStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public Proposal $proposal, public string $message) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toArray(object $notifiable): array
    {
        return [
            'proposal_id' => $this->proposal->id,
            'reference_number' => $this->proposal->reference_number,
            'message' => $this->message,
            'url' => route('proposals.show', $this->proposal, false),
        ];
    }
}
