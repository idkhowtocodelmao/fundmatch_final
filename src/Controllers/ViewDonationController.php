<?php
/**
 * CONTROLLER: ViewDonationController  |  Story: #32
 * BCE Layer : Control
 */
class ViewDonationController
{
    public function viewDonation(string $doneeId, string $id): DoneeDonation
    {
        return Donee::viewDonation($doneeId, $id);
    }
}
