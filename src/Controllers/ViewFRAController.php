<?php
/**
 * CONTROLLER: ViewFRAController  |  Story: #14
 * BCE Layer : Control
 */
class ViewFRAController
{
    public function viewFRA(string $frId, string $id): Fundraiser
    {
        return Fundraiser::assertOwned($frId, $id);
    }
}
