<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case PendingDis = 'pending_dis';
    case PendingKpf = 'pending_kpf';
    case PendingDirector = 'pending_director';
    case AwaitingPurchaseOrder = 'awaiting_purchase_order';
    case ReadyForDispensing = 'ready_for_dispensing';
    case Rejected = 'rejected';
    case Dispensed = 'dispensed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::PendingDis => 'Menunggu saringan DIS',
            self::PendingKpf => 'Menunggu keputusan KPF',
            self::PendingDirector => 'Menunggu keputusan Pengarah',
            self::AwaitingPurchaseOrder => 'Menunggu pesanan belian UFL',
            self::ReadyForDispensing => 'Sedia untuk didispens',
            self::Rejected => 'Tidak diluluskan',
            self::Dispensed => 'Telah didispens',
        };
    }

    public function publicStep(): int
    {
        return match ($this) {
            self::Draft => 0,
            self::PendingDis => 1,
            self::PendingKpf, self::PendingDirector => 2,
            self::AwaitingPurchaseOrder => 3,
            self::ReadyForDispensing, self::Dispensed => 4,
            self::Rejected => -1,
        };
    }
}
