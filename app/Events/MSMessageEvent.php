<?php

namespace App\Events;

use App\Mqtt\MSMessage;
use Carbon\Carbon;
use Illuminate\Foundation\Events\Dispatchable;

class MSMessageEvent
{
    use Dispatchable;

    public $message;
    public $valeur;
    public $node_address;
    public $sensor_adress;
    public $commande;
    public $ack;
    public $type;
    public $date;
    public $id;

    public function __construct(MSMessage $message, $id = 0)
    {
        $this->message = $message;
        $this->valeur = $message->getMessage();
        $this->node_address = $message->getNodeId();
        $this->sensor_adress = $message->getChildId();
        $this->commande = $message->getCommand();
        $this->ack = $message->getAck();
        $this->type = $message->getType();
        $this->date = Carbon::now()->format('d/m/Y H:i:s');
        $this->id = $id;
    }
}
